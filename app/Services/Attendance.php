<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Convierte checadas crudas en asistencia diaria. No guarda nada: se calcula al vuelo,
 * así cualquier corrección (checada manual, ignorar duplicada, cambiar horario) se refleja al instante.
 *
 * Por empleado y día:
 *   - Pares 1ª-2ª, 3ª-4ª… → horas trabajadas (salida a comer incluida).
 *   - Impar → "incompleto" (falta una checada, normalmente la salida).
 *   - Retardo: primera checada después de inicio + tolerancia.
 *   - Falta: día laboral de su horario, sin checadas.
 */
final class Attendance
{
    public const STATUS = [
        'present'    => ['A tiempo',   'green',     'ti-circle-check'],
        'late'       => ['Retardo',    'orange',    'ti-clock-exclamation'],
        'incomplete' => ['Incompleto', 'yellow',    'ti-alert-triangle'],
        'absent'     => ['Falta',      'red',       'ti-circle-x'],
        'rest'       => ['Descanso',   'secondary', 'ti-moon'],
        'pending'    => ['Sin llegar', 'azure',     'ti-hourglass'],
        'incident'   => ['Incidencia', 'purple',    'ti-calendar-event'],
        'future'     => ['',           'secondary', ''],
        'na'         => ['',           'secondary', ''],
    ];

    /**
     * @param array $f filtros: employee_id, branch_id, department_id, include_inactive
     * @return array{employees: array, days: array, summary: array, dates: string[]}
     */
    public const INCIDENTS = [
        'vacation' => 'Vacaciones', 'sick' => 'Incapacidad', 'paid_leave' => 'Permiso con goce',
        'unpaid_leave' => 'Permiso sin goce', 'holiday' => 'Día festivo', 'justified' => 'Falta justificada', 'remote' => 'Teletrabajo',
    ];

    public static function compute(array $company, string $from, string $to, array $f = []): array
    {
        $cid   = (int) $company['id'];
        $now   = company_now($company);
        $today = $now->format('Y-m-d');
        $nowHm = $now->format('H:i:s');

        $where = ['e.company_id = :c'];
        $p     = ['c' => $cid];
        if (!empty($f['employee_id']))   { $where[] = 'e.id = :eid';            $p['eid'] = (int) $f['employee_id']; }
        if (!empty($f['branch_id']))     { $where[] = 'e.branch_id = :bid';     $p['bid'] = (int) $f['branch_id']; }
        if (!empty($f['department_id'])) { $where[] = 'e.department_id = :did'; $p['did'] = (int) $f['department_id']; }
        if (empty($f['include_inactive'])) $where[] = 'e.active = 1';

        $employees = Database::all(
            'SELECT e.*, b.name AS branch_name, d.name AS department_name, s.name AS shift_name
             FROM employees e
             LEFT JOIN branches b ON b.id = e.branch_id
             LEFT JOIN departments d ON d.id = e.department_id
             LEFT JOIN shifts s ON s.id = e.shift_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY e.first_name, e.last_name', $p
        );
        $employees = array_column($employees, null, 'id');

        $shifts  = array_column(Database::all('SELECT * FROM shifts WHERE company_id = ?', [$cid]), null, 'id');
        $default = null;
        foreach ($shifts as $s) if ((int) $s['is_default']) { $default = $s; break; }

        // Checadas del rango agrupadas por empleado y día
        $punches = [];
        if ($employees) {
            $ids = implode(',', array_map('intval', array_keys($employees)));
            $rows = Database::all(
                "SELECT id, employee_id, punched_at, verify_type, source, device_id FROM punches
                 WHERE company_id = ? AND is_ignored = 0 AND employee_id IN ($ids)
                   AND punched_at BETWEEN ? AND ? ORDER BY punched_at",
                [$cid, $from . ' 00:00:00', $to . ' 23:59:59']
            );
            foreach ($rows as $r) $punches[(int) $r['employee_id']][substr($r['punched_at'], 0, 10)][] = $r;
        }

        // Incidencias del rango (vacaciones, incapacidad, permisos…)
        $incidents = [];
        foreach (Database::all('SELECT * FROM incidents WHERE company_id = ? AND date_to >= ? AND date_from <= ?', [$cid, $from, $to]) as $in) {
            for ($t = max(strtotime($in['date_from']), strtotime($from)); $t <= min(strtotime($in['date_to']), strtotime($to)); $t += 86400) {
                $incidents[(int) $in['employee_id']][date('Y-m-d', $t)] = $in;
            }
        }

        $dates = [];
        for ($t = strtotime($from); $t <= strtotime($to); $t += 86400) $dates[] = date('Y-m-d', $t);

        $days = [];
        $summary = [];
        foreach ($employees as $eid => $emp) {
            $shift = ($emp['shift_id'] && isset($shifts[$emp['shift_id']])) ? $shifts[$emp['shift_id']] : $default;
            $workDays = $shift ? array_map('intval', explode(',', $shift['work_days'])) : [];
            $sum = ['incident' => 0, 'ordinary' => 0, 'worked' => 0, 'days' => 0, 'late' => 0, 'late_min' => 0, 'absent' => 0, 'incomplete' => 0, 'overtime' => 0, 'expected' => 0];

            foreach ($dates as $date) {
                $list = $punches[$eid][$date] ?? [];
                $dow  = (int) date('N', strtotime($date));
                $isWork = $shift && in_array($dow, $workDays, true);
                $day = [
                    'punches' => $list, 'first' => null, 'last' => null, 'worked' => 0,
                    'late' => 0, 'early' => 0, 'overtime' => 0, 'status' => 'na', 'workday' => $isWork, 'shift' => $shift,
                ];
                $beforeHire = $date < ($emp['hire_date'] ?: substr((string) $emp['created_at'], 0, 10));
                $day['incident'] = $incidents[$eid][$date] ?? null;

                if ($list) {
                    $times = array_map(static fn($r) => strtotime($r['punched_at']), $list);
                    $day['first'] = $list[0]['punched_at'];
                    $day['last']  = count($list) > 1 ? end($list)['punched_at'] : null;
                    for ($i = 0; $i + 1 < count($times); $i += 2) $day['worked'] += intdiv($times[$i + 1] - $times[$i], 60);
                    $odd = count($times) % 2 === 1;

                    if ($shift) {
                        $start = strtotime($date . ' ' . $shift['start_time']);
                        $end   = strtotime($date . ' ' . $shift['end_time']);
                        if ($end <= $start) $end += 86400;   // turno nocturno
                        $sched = intdiv($end - $start, 60);
                        if ($isWork && $times[0] > $start + (int) $shift['tolerance_minutes'] * 60) {
                            $day['late'] = intdiv($times[0] - $start, 60);
                        }
                        if ($isWork && !$odd && end($times) < $end) $day['early'] = intdiv($end - end($times), 60);
                        $day['overtime'] = $isWork ? max(0, $day['worked'] - $sched) : $day['worked'];
                    }
                    $isTodayOpen = $odd && $date === $today;   // aún trabajando
                    $day['status'] = ($odd && !$isTodayOpen) ? 'incomplete' : ($day['late'] > 0 ? 'late' : 'present');
                    if ($isTodayOpen) $day['open'] = true;

                    $sum['days']++;
                    $sum['worked'] += $day['worked'];
                    $sum['overtime'] += $day['overtime'];
                    if ($day['late'] > 0) { $sum['late']++; $sum['late_min'] += $day['late']; }
                    if ($day['status'] === 'incomplete') $sum['incomplete']++;
                } elseif ($day['incident'] && !$beforeHire) {
                    $day['status'] = 'incident';
                    $sum['incident']++;
                } elseif ($date > $today || $beforeHire) {
                    $day['status'] = 'future';
                } elseif (!$shift) {
                    $day['status'] = 'na';
                } elseif (!$isWork) {
                    $day['status'] = 'rest';
                } elseif ($date === $today && $nowHm < $shift['end_time']) {
                    $day['status'] = 'pending';
                } else {
                    $day['status'] = 'absent';
                    $sum['absent']++;
                }
                $day['ordinary'] = max(0, $day['worked'] - $day['overtime']);
                $sum['ordinary'] += $day['ordinary'];
                if ($isWork && !$beforeHire && $date <= $today) $sum['expected']++;
                $days[$eid][$date] = $day;
            }
            $summary[$eid] = $sum;
        }

        return ['employees' => $employees, 'days' => $days, 'summary' => $summary, 'dates' => $dates];
    }

    public static function badge(string $status, ?string $incidentType = null): string
    {
        [$label, $color, $icon] = self::STATUS[$status] ?? ['', 'secondary', ''];
        if ($status === 'incident' && $incidentType) $label = self::INCIDENTS[$incidentType] ?? $label;
        if ($label === '') return '<span class="text-secondary">—</span>';
        return '<span class="badge bg-' . $color . '-lt"><i class="ti ' . $icon . ' me-1"></i>' . $label . '</span>';
    }
}
