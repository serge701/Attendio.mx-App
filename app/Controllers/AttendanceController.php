<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database as DB;
use App\Services\Attendance;

/**
 * Asistencia del día, bitácora de checadas e incidencias.
 * Las checadas nunca se borran: se agregan manuales o se marcan como ignoradas,
 * siempre con motivo, y queda el historial en punch_audit (STPS, Disp. 9ª).
 */
class AttendanceController extends Controller
{
    public function index(array $p): void
    {
        $company = Auth::requireCompany();
        $cid  = (int) $company['id'];
        $today = company_now($company)->format('Y-m-d');
        $date = $this->date('date', $today);
        $f = ['branch_id' => (int) input('branch'), 'department_id' => (int) input('department')];
        $att = Attendance::compute($company, $date, $date, $f);

        $counts = array_fill_keys(array_keys(Attendance::STATUS), 0);
        foreach ($att['days'] as $d) $counts[$d[$date]['status']]++;
        $status = (string) input('status');

        $this->render('app/attendance/index', [
            'title'    => 'Asistencia del día',
            'pretitle' => fecha_larga($date),
            'date'     => $date,
            'today'    => $today,
            'att'      => $att,
            'counts'   => $counts,
            'status'   => $status,
            'f'        => $f,
            'branches'    => DB::all('SELECT id, name FROM branches WHERE company_id = ? ORDER BY name', [$cid]),
            'departments' => DB::all('SELECT id, name FROM departments WHERE company_id = ? ORDER BY name', [$cid]),
            'employees'   => DB::all("SELECT id, pin, TRIM(CONCAT(first_name, ' ', COALESCE(last_name, ''))) name FROM employees WHERE company_id = ? AND active = 1 ORDER BY first_name", [$cid]),
        ]);
    }

    public function punches(array $p): void
    {
        $company = Auth::requireCompany();
        $cid  = (int) $company['id'];
        $today = company_now($company)->format('Y-m-d');
        $from = $this->date('from', date('Y-m-d', strtotime($today . ' -6 days')));
        $to   = $this->date('to', $today);
        $emp  = (int) input('employee');
        $dev  = (int) input('device');
        $src  = (string) input('source');

        $where = ['p.company_id = :c', 'p.punched_at BETWEEN :a AND :b'];
        $par   = ['c' => $cid, 'a' => $from . ' 00:00:00', 'b' => $to . ' 23:59:59'];
        if ($emp) { $where[] = 'p.employee_id = :e'; $par['e'] = $emp; }
        if ($dev) { $where[] = 'p.device_id = :d'; $par['d'] = $dev; }
        if ($src === 'manual') $where[] = "p.source = 'manual'";
        if ($src === 'ignored') $where[] = 'p.is_ignored = 1';
        if ($src === 'unknown') $where[] = 'p.employee_id IS NULL';

        $rows = DB::all(
            "SELECT p.*, TRIM(CONCAT(e.first_name, ' ', COALESCE(e.last_name, ''))) employee_name,
                    COALESCE(d.alias, d.sn) device_name, u.name created_by_name,
                    (SELECT a.reason FROM punch_audit a WHERE a.punch_id = p.id ORDER BY a.id DESC LIMIT 1) last_reason
             FROM punches p LEFT JOIN employees e ON e.id = p.employee_id LEFT JOIN devices d ON d.id = p.device_id
             LEFT JOIN users u ON u.id = p.created_by
             WHERE " . implode(' AND ', $where) . ' ORDER BY p.punched_at DESC, p.id DESC LIMIT 1000', $par
        );

        if (in_array(input('export'), ['csv', 'json'], true)) {
            $this->exportPunches($company, $rows, (string) input('export'), $from, $to);
            return;
        }

        $this->render('app/attendance/punches', [
            'title'    => 'Checadas',
            'pretitle' => 'Registro original de entradas y salidas',
            'rows'     => $rows,
            'from'     => $from, 'to' => $to, 'emp' => $emp, 'dev' => $dev, 'src' => $src,
            'employees' => DB::all("SELECT id, pin, TRIM(CONCAT(first_name, ' ', COALESCE(last_name, ''))) name FROM employees WHERE company_id = ? ORDER BY active DESC, first_name", [$cid]),
            'devices'   => DB::all('SELECT id, COALESCE(alias, sn) name FROM devices WHERE company_id = ?', [$cid]),
            'today'     => $today,
        ]);
    }

    /** Checada manual (registro alternativo cuando el reloj falla). */
    public function storePunch(array $p): void
    {
        $company = Auth::requireCompany('manage');
        Csrf::verify();
        $cid = (int) $company['id'];
        $emp = DB::one('SELECT * FROM employees WHERE id = ? AND company_id = ?', [(int) input('employee_id'), $cid]);
        $date = $this->date('date', '');
        $time = (string) input('time');
        $reason = trim((string) input('reason'));
        if (!$emp || $date === '' || !preg_match('/^\d{2}:\d{2}$/', $time) || mb_strlen($reason) < 5) {
            flash('error', 'Indica empleado, fecha, hora y un motivo (mínimo 5 caracteres).');
            back('attendance');
        }
        $at = "$date $time:00";
        if ($at > company_now($company)->format('Y-m-d H:i:s')) { flash('error', 'No se puede registrar una checada en el futuro.'); back('attendance'); }
        if (DB::value('SELECT 1 FROM punches WHERE company_id = ? AND pin = ? AND punched_at = ?', [$cid, $emp['pin'], $at])) {
            flash('warning', 'Ya existe una checada de ese empleado a esa hora.'); back('attendance');
        }
        $id = DB::insert('punches', [
            'company_id' => $cid, 'employee_id' => $emp['id'], 'pin' => $emp['pin'], 'punched_at' => $at,
            'source' => 'manual', 'note' => mb_substr($reason, 0, 160), 'created_by' => Auth::id(),
        ]);
        $this->audit($cid, $id, 'manual_add', $reason);
        log_activity('punch.manual', "Checada manual {$emp['pin']} {$at}: {$reason}");
        flash('success', 'Checada manual registrada (queda marcada como manual con su motivo).');
        back('attendance');
    }

    /** Ignorar / restaurar una checada (nunca se borra). */
    public function togglePunch(array $p): void
    {
        $company = Auth::requireCompany('manage');
        Csrf::verify();
        $cid = (int) $company['id'];
        $pu = DB::one('SELECT * FROM punches WHERE id = ? AND company_id = ?', [(int) $p['id'], $cid]);
        $reason = trim((string) input('reason'));
        if (!$pu) back('attendance/punches');
        if (mb_strlen($reason) < 5) { flash('error', 'Escribe el motivo del cambio (mínimo 5 caracteres).'); back('attendance/punches'); }
        $ignore = !(int) $pu['is_ignored'];
        DB::run('UPDATE punches SET is_ignored = ? WHERE id = ?', [$ignore ? 1 : 0, $pu['id']]);
        $this->audit($cid, (int) $pu['id'], $ignore ? 'ignore' : 'restore', $reason);
        log_activity('punch.' . ($ignore ? 'ignore' : 'restore'), "Checada {$pu['pin']} {$pu['punched_at']}: {$reason}");
        flash('success', $ignore ? 'Checada descartada del cálculo. El registro original se conserva.' : 'Checada restaurada.');
        back('attendance/punches');
    }

    // ── Incidencias ──────────────────────────────────────────────────

    public function incidents(array $p): void
    {
        $company = Auth::requireCompany();
        $cid = (int) $company['id'];
        $this->render('app/attendance/incidents', [
            'title'    => 'Incidencias',
            'pretitle' => 'Vacaciones, incapacidades, permisos y festivos',
            'rows'     => DB::all(
                "SELECT i.*, e.pin, TRIM(CONCAT(e.first_name, ' ', COALESCE(e.last_name, ''))) employee_name
                 FROM incidents i JOIN employees e ON e.id = i.employee_id WHERE i.company_id = ?
                 ORDER BY i.date_from DESC LIMIT 300", [$cid]
            ),
            'employees' => DB::all("SELECT id, pin, TRIM(CONCAT(first_name, ' ', COALESCE(last_name, ''))) name FROM employees WHERE company_id = ? AND active = 1 ORDER BY first_name", [$cid]),
        ]);
    }

    public function storeIncident(array $p): void
    {
        $company = Auth::requireCompany('manage');
        Csrf::verify();
        $cid  = (int) $company['id'];
        $type = (string) input('type');
        $from = $this->date('date_from', '');
        $to   = $this->date('date_to', $from);
        $ids  = array_map('intval', (array) ($_POST['employee_ids'] ?? []));
        if (input('all')) $ids = array_map('intval', array_column(DB::all('SELECT id FROM employees WHERE company_id = ? AND active = 1', [$cid]), 'id'));
        if (!isset(Attendance::INCIDENTS[$type]) || $from === '' || !$ids) { flash('error', 'Indica tipo, fechas y al menos un empleado.'); back('attendance/incidents'); }
        if ($to < $from) [$from, $to] = [$to, $from];
        $n = 0;
        foreach ($ids as $eid) {
            if (!DB::value('SELECT 1 FROM employees WHERE id = ? AND company_id = ?', [$eid, $cid])) continue;
            DB::insert('incidents', ['company_id' => $cid, 'employee_id' => $eid, 'type' => $type, 'date_from' => $from, 'date_to' => $to,
                'note' => mb_substr((string) input('note'), 0, 255) ?: null, 'created_by' => Auth::user()['name']]);
            $n++;
        }
        log_activity('incident.create', Attendance::INCIDENTS[$type] . " {$from}–{$to} para {$n} empleado(s)");
        flash('success', "Incidencia registrada para {$n} empleado(s).");
        back('attendance/incidents');
    }

    public function destroyIncident(array $p): void
    {
        $company = Auth::requireCompany('manage');
        Csrf::verify();
        $in = DB::one('SELECT * FROM incidents WHERE id = ? AND company_id = ?', [(int) $p['id'], $company['id']]);
        if ($in) {
            DB::run('DELETE FROM incidents WHERE id = ?', [$in['id']]);
            log_activity('incident.delete', 'Incidencia eliminada: ' . (Attendance::INCIDENTS[$in['type']] ?? $in['type']) . " {$in['date_from']}–{$in['date_to']}");
            flash('success', 'Incidencia eliminada.');
        }
        back('attendance/incidents');
    }

    // ─────────────────────────────────────────────────────────────────

    private function audit(int $cid, int $punchId, string $action, string $reason): void
    {
        $u = Auth::user();
        DB::insert('punch_audit', ['company_id' => $cid, 'punch_id' => $punchId, 'action' => $action,
            'reason' => mb_substr($reason, 0, 255), 'user_id' => $u['id'] ?? null, 'user_name' => $u['name'] ?? null]);
    }

    private function exportPunches(array $company, array $rows, string $fmt, string $from, string $to): void
    {
        $data = array_map(static fn($r) => [
            'id'          => (int) $r['id'],
            'numero'      => $r['pin'],
            'empleado'    => $r['employee_name'] ?: null,
            'fecha_hora'  => $r['punched_at'],
            'origen'      => $r['source'] === 'manual' ? 'manual' : 'reloj',
            'reloj'       => $r['device_name'],
            'verificacion'=> verify_label($r['verify_type'] !== null ? (int) $r['verify_type'] : null),
            'descartada'  => (bool) $r['is_ignored'],
            'motivo'      => $r['last_reason'] ?? $r['note'],
            'recibida'    => $r['created_at'],
        ], $rows);
        $name = "checadas_{$from}_{$to}";
        if ($fmt === 'json') {
            header('Content-Type: application/json; charset=utf-8');
            header("Content-Disposition: attachment; filename=\"{$name}.json\"");
            echo json_encode(['patron' => ['nombre' => $company['legal_name'] ?: $company['name'], 'rfc' => $company['tax_id'], 'registro_patronal' => $company['employer_registration']],
                'periodo' => ['desde' => $from, 'hasta' => $to], 'generado' => date('c'), 'checadas' => $data], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            return;
        }
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"{$name}.csv\"");
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID', 'Número', 'Empleado', 'Fecha y hora', 'Origen', 'Reloj', 'Verificación', 'Descartada', 'Motivo', 'Recibida']);
        foreach ($data as $d) { $d['descartada'] = $d['descartada'] ? 'Sí' : 'No'; fputcsv($out, array_values($d)); }
        fclose($out);
    }
}
