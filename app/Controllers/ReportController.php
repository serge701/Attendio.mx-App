<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Services\Attendance;

class ReportController extends Controller
{
    private const RANGES = [
        'this_week' => 'Esta semana', 'last_week' => 'Semana pasada', 'fortnight' => 'Esta quincena',
        'this_month' => 'Este mes', 'last_month' => 'Mes pasado', 'custom' => 'Personalizado',
    ];

    /** Resumen por empleado del periodo (base para nómina). */
    public function index(array $p): void
    {
        [$company, $from, $to, $range, $f] = $this->params();
        $att = Attendance::compute($company, $from, $to, $f);
        $weekly = $this->weeklyExcess($att);

        if (in_array(input('export'), ['csv', 'json'], true)) {
            $this->exportSummary($company, $att, $weekly, $from, $to, (string) input('export'));
            return;
        }
        $this->render('app/reports/index', $this->viewData($company, $from, $to, $range, $f) + [
            'title'    => 'Reporte de asistencia',
            'pretitle' => 'Resumen por empleado',
            'att'      => $att,
            'weekly'   => $weekly,
            'tab'      => 'summary',
        ]);
    }

    /** Tarjeta de tiempos: empleado × día; y el registro de jornada (STPS) en CSV/JSON/PDF. */
    public function timesheet(array $p): void
    {
        [$company, $from, $to, $range, $f] = $this->params();
        $att = Attendance::compute($company, $from, $to, $f);
        if (in_array(input('export'), ['csv', 'json'], true)) {
            $this->exportJournal($company, $att, $from, $to, (string) input('export'));
            return;
        }
        $this->render('app/reports/timesheet', $this->viewData($company, $from, $to, $range, $f) + [
            'title'    => 'Tarjeta de tiempos',
            'pretitle' => 'Registro de jornada por día',
            'att'      => $att,
            'tab'      => 'timesheet',
            'print'    => (bool) input('print'),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────

    private function params(): array
    {
        $company = Auth::requireCompany();
        $today = company_now($company)->format('Y-m-d');
        $range = (string) input('range', 'this_week');
        if (!isset(self::RANGES[$range])) $range = 'this_week';
        $t = strtotime($today);
        [$from, $to] = match ($range) {
            'this_week'  => [date('Y-m-d', strtotime('monday this week', $t)), $today],
            'last_week'  => [date('Y-m-d', strtotime('monday last week', $t)), date('Y-m-d', strtotime('sunday last week', $t))],
            'fortnight'  => (int) date('j', $t) <= 15 ? [date('Y-m-01', $t), $today] : [date('Y-m-16', $t), $today],
            'this_month' => [date('Y-m-01', $t), $today],
            'last_month' => [date('Y-m-01', strtotime('first day of last month', $t)), date('Y-m-t', strtotime('first day of last month', $t))],
            default      => [$this->date('from', date('Y-m-01', $t)), $this->date('to', $today)],
        };
        if ($from > $to) [$from, $to] = [$to, $from];
        if ((strtotime($to) - strtotime($from)) / 86400 > 92) $from = date('Y-m-d', strtotime($to . ' -92 days'));
        $f = ['branch_id' => (int) input('branch'), 'department_id' => (int) input('department'), 'employee_id' => (int) input('employee'),
              'include_inactive' => (bool) input('inactive')];
        return [$company, $from, $to, $range, $f];
    }

    private function viewData(array $company, string $from, string $to, string $range, array $f): array
    {
        $cid = (int) $company['id'];
        return [
            'company' => $company, 'from' => $from, 'to' => $to, 'range' => $range, 'ranges' => self::RANGES, 'f' => $f,
            'branches'    => DB::all('SELECT id, name FROM branches WHERE company_id = ? ORDER BY name', [$cid]),
            'departments' => DB::all('SELECT id, name FROM departments WHERE company_id = ? ORDER BY name', [$cid]),
            'employees'   => DB::all("SELECT id, pin, TRIM(CONCAT(first_name, ' ', COALESCE(last_name, ''))) name FROM employees WHERE company_id = ? ORDER BY active DESC, first_name", [$cid]),
            'maxWeekly'   => (int) Config::get('labor.max_weekly_hours', 46),
        ];
    }

    /** Semanas ISO donde las horas ordinarias superan el máximo legal. [emp_id => [semana => minutos]] */
    private function weeklyExcess(array $att): array
    {
        $limit = (int) Config::get('labor.max_weekly_hours', 46) * 60;
        $out = [];
        foreach ($att['days'] as $eid => $days) {
            $weeks = [];
            foreach ($days as $date => $d) $weeks[date('o-\SW', strtotime($date))] = ($weeks[date('o-\SW', strtotime($date))] ?? 0) + $d['worked'];
            foreach ($weeks as $w => $min) if ($min > $limit) $out[$eid][$w] = $min;
        }
        return $out;
    }

    private function employer(array $c): array
    {
        return ['nombre' => $c['legal_name'] ?: $c['name'], 'rfc' => $c['tax_id'], 'registro_patronal' => $c['employer_registration']];
    }

    private function exportSummary(array $company, array $att, array $weekly, string $from, string $to, string $fmt): void
    {
        $rows = [];
        foreach ($att['employees'] as $eid => $e) {
            $s = $att['summary'][$eid];
            $rows[] = [
                'numero' => $e['pin'], 'nombre' => trim($e['first_name'] . ' ' . $e['last_name']), 'curp' => $e['curp'], 'puesto' => $e['position'],
                'sucursal' => $e['branch_name'], 'dias_trabajados' => $s['days'], 'horas_trabajadas' => minutos_hm($s['worked']),
                'horas_ordinarias' => minutos_hm($s['ordinary']), 'horas_extra' => minutos_hm($s['overtime']),
                'retardos' => $s['late'], 'minutos_retardo' => $s['late_min'], 'faltas' => $s['absent'], 'incompletos' => $s['incomplete'],
                'incidencias' => $s['incident'], 'semanas_sobre_limite' => count($weekly[$eid] ?? []),
            ];
        }
        $this->output("resumen_asistencia_{$from}_{$to}", $fmt, $rows, ['patron' => $this->employer($company), 'periodo' => ['desde' => $from, 'hasta' => $to]]);
    }

    /** Registro electrónico de la jornada: una fila por trabajador y día (Disposiciones 3ª y 4ª). */
    private function exportJournal(array $company, array $att, string $from, string $to, string $fmt): void
    {
        $rows = [];
        foreach ($att['employees'] as $eid => $e) {
            foreach ($att['days'][$eid] as $date => $d) {
                if ($d['status'] === 'future') continue;
                $rows[] = [
                    'fecha' => $date, 'numero' => $e['pin'], 'nombre' => trim($e['first_name'] . ' ' . $e['last_name']), 'curp' => $e['curp'],
                    'puesto' => $e['position'], 'modalidad' => ['onsite' => 'Presencial', 'remote' => 'Teletrabajo', 'hybrid' => 'Híbrida'][$e['work_mode']] ?? '',
                    'entrada' => $d['first'] ? date('H:i:s', strtotime($d['first'])) : '',
                    'salida' => $d['last'] ? date('H:i:s', strtotime($d['last'])) : '',
                    'checadas' => implode(' ', array_map(static fn($x) => date('H:i', strtotime($x['punched_at'])) . ($x['source'] === 'manual' ? '(M)' : ''), $d['punches'])),
                    'horas_ordinarias' => minutos_hm($d['ordinary']), 'horas_extra' => minutos_hm($d['overtime']),
                    'retardo_min' => $d['late'],
                    'incidencia' => $d['incident'] ? (Attendance::INCIDENTS[$d['incident']['type']] ?? '') : ($d['status'] === 'absent' ? 'Falta' : ($d['status'] === 'incomplete' ? 'Registro incompleto' : '')),
                    'descanso' => $d['status'] === 'rest' ? 'Sí' : 'No',
                ];
            }
        }
        $this->output("registro_jornada_{$from}_{$to}", $fmt, $rows, ['patron' => $this->employer($company), 'periodo' => ['desde' => $from, 'hasta' => $to],
            'fundamento' => 'LFT art. 132 fr. XXXIV; Disposiciones STPS sobre registro electrónico de la jornada']);
    }

    private function output(string $name, string $fmt, array $rows, array $meta): void
    {
        if ($fmt === 'json') {
            header('Content-Type: application/json; charset=utf-8');
            header("Content-Disposition: attachment; filename=\"{$name}.json\"");
            echo json_encode($meta + ['generado' => date('c'), 'registros' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            return;
        }
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"{$name}.csv\"");
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Patrón', $meta['patron']['nombre'], 'RFC', $meta['patron']['rfc'] ?? '', 'Registro patronal', $meta['patron']['registro_patronal'] ?? '']);
        fputcsv($out, ['Periodo', $meta['periodo']['desde'], $meta['periodo']['hasta']]);
        fputcsv($out, []);
        if ($rows) {
            fputcsv($out, array_map(static fn($k) => ucfirst(str_replace('_', ' ', $k)), array_keys($rows[0])));
            foreach ($rows as $r) fputcsv($out, array_values($r));
        }
        fclose($out);
    }
}
