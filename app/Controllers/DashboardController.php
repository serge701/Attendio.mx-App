<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Services\Attendance;

class DashboardController extends Controller
{
    public function index(array $p): void
    {
        $company = Auth::requireCompany();
        $cid   = (int) $company['id'];
        $today = company_now($company)->format('Y-m-d');

        $day    = Attendance::compute($company, $today, $today);
        $counts = ['present' => 0, 'late' => 0, 'absent' => 0, 'pending' => 0, 'rest' => 0, 'incomplete' => 0, 'inside' => 0, 'na' => 0, 'future' => 0];
        $lateList = [];
        foreach ($day['days'] as $eid => $d) {
            $s = $d[$today]['status'];
            $counts[$s]++;
            if (!empty($d[$today]['open'])) $counts['inside']++;
            if ($s === 'late') $lateList[] = ['emp' => $day['employees'][$eid], 'min' => $d[$today]['late'], 'at' => $d[$today]['first']];
        }
        usort($lateList, static fn($a, $b) => $b['min'] <=> $a['min']);
        $arrived  = $counts['present'] + $counts['late'] + $counts['incomplete'];
        $expected = $arrived + $counts['absent'] + $counts['pending'];

        // Últimos 7 días: tasa de asistencia y puntualidad
        $from = date('Y-m-d', strtotime($today . ' -6 days'));
        $week = Attendance::compute($company, $from, $today);
        $chart = [];
        foreach ($week['dates'] as $date) {
            $c = ['on' => 0, 'late' => 0, 'absent' => 0];
            foreach ($week['days'] as $d) {
                $s = $d[$date]['status'];
                if ($s === 'present' || $s === 'incomplete') $c['on']++;
                elseif ($s === 'late') $c['late']++;
                elseif ($s === 'absent') $c['absent']++;
            }
            $chart[$date] = $c;
        }

        $this->render('app/dashboard', [
            'title'    => 'Tablero',
            'pretitle' => fecha_larga($today),
            'company'  => $company,
            'today'    => $today,
            'counts'   => $counts,
            'arrived'  => $arrived,
            'expected' => $expected,
            'lateList' => array_slice($lateList, 0, 6),
            'chart'    => $chart,
            'feed'     => $this->feed($cid, 0, 12),
            'devices'  => DB::all('SELECT d.*, b.name branch_name FROM devices d LEFT JOIN branches b ON b.id = d.branch_id WHERE d.company_id = ? ORDER BY d.id', [$cid]),
            'employeeCount' => count($day['employees']),
            'unknown'  => (int) DB::value('SELECT COUNT(DISTINCT pin) FROM punches WHERE company_id = ? AND employee_id IS NULL', [$cid]),
            'absentList' => array_values(array_filter(array_map(
                static fn($eid) => $day['days'][$eid][$today]['status'] === 'absent' ? $day['employees'][$eid] : null,
                array_keys($day['days'])
            ))),
        ]);
    }

    /** GET /api/live?after=ID — nuevas checadas para el tablero (cada 15 s). */
    public function live(array $p): void
    {
        $company = Auth::requireCompany();
        $after = max(0, (int) input('after', 0));
        $rows = $this->feed((int) $company['id'], $after, 15);
        json_out(['punches' => array_map(static fn($r) => [
            'id'     => (int) $r['id'],
            'name'   => $r['employee_name'] ?: 'PIN ' . $r['pin'],
            'ini'    => iniciales($r['employee_name'] ?: '?'),
            'color'  => avatar_color($r['employee_name'] ?: $r['pin']),
            'time'   => hora($r['punched_at']),
            'date'   => substr($r['punched_at'], 0, 10),
            'device' => $r['device_name'] ?? 'Manual',
            'icon'   => verify_icon($r['verify_type'] !== null ? (int) $r['verify_type'] : null),
            'verify' => verify_label($r['verify_type'] !== null ? (int) $r['verify_type'] : null),
            'known'  => $r['employee_id'] !== null,
        ], $rows)]);
    }

    private function feed(int $cid, int $after, int $limit): array
    {
        return DB::all(
            "SELECT p.*, TRIM(CONCAT(e.first_name, ' ', COALESCE(e.last_name, ''))) employee_name, e.position,
                    COALESCE(d.alias, d.sn) device_name
             FROM punches p
             LEFT JOIN employees e ON e.id = p.employee_id
             LEFT JOIN devices d ON d.id = p.device_id
             WHERE p.company_id = ? AND p.id > ? AND p.is_ignored = 0
             ORDER BY " . ($after ? "p.id DESC" : "p.punched_at DESC, p.id DESC") . " LIMIT " . max(1, $limit), [$cid, $after]
        );
    }
}
