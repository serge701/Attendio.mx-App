<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database as DB;
use App\Services\DeviceSync;

/** Inventario global de relojes: los que se conectaron sin dueño y los asignados a cada empresa. */
class AdminDeviceController extends Controller
{
    public function index(array $p): void
    {
        Auth::requireSuper();
        $filter = (string) input('f');
        $where = match ($filter) {
            'unassigned' => 'd.company_id IS NULL',
            'offline'    => 'd.company_id IS NOT NULL AND (d.last_seen_at IS NULL OR d.last_seen_at < NOW() - INTERVAL 1 HOUR)',
            default      => '1=1',
        };
        $this->render('admin/devices/index', [
            'title'     => 'Relojes checadores',
            'pretitle'  => 'Inventario global',
            'filter'    => $filter,
            'rows'      => DB::all(
                "SELECT d.*, c.name company_name, c.status company_status,
                        (SELECT COUNT(*) FROM punches p WHERE p.device_id = d.id AND p.created_at >= CURDATE()) today
                 FROM devices d LEFT JOIN companies c ON c.id = d.company_id
                 WHERE $where ORDER BY d.company_id IS NULL DESC, d.last_seen_at DESC"
            ),
            'companies' => DB::all("SELECT id, name FROM companies WHERE status IN ('trial','active','suspended') ORDER BY name"),
            'server'    => adms_server(),
        ]);
    }

    /** Pre-registrar un SN y asociarlo (antes de que el técnico lo conecte). */
    public function store(array $p): void
    {
        Auth::requireSuper();
        Csrf::verify();
        $sn  = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string) input('sn')) ?? '');
        $cid = (int) input('company_id');
        if ($sn === '' || !$cid) { flash('error', 'Indica el número de serie y la empresa.'); redirect('admin/devices'); }
        $d = DB::one('SELECT * FROM devices WHERE sn = ?', [$sn]);
        if ($d && $d['company_id']) { flash('error', "El reloj {$sn} ya está asignado."); redirect('admin/devices'); }
        if (!$this->withinPlan($cid)) redirect('admin/devices');

        if ($d) {
            DB::run('UPDATE devices SET company_id = ?, alias = ?, assigned_at = NOW() WHERE id = ?', [$cid, input('alias') ?: $d['alias'], $d['id']]);
            $id = (int) $d['id'];
        } else {
            $id = DB::insert('devices', ['sn' => $sn, 'company_id' => $cid, 'alias' => input('alias') ?: null, 'assigned_at' => date('Y-m-d H:i:s')]);
        }
        $n = DeviceSync::pushAll($id, $cid);
        log_activity('device.assign', "Reloj {$sn} asignado", $cid);
        flash('success', "Reloj <strong>{$sn}</strong> asignado." . ($n ? " {$n} empleados en cola para enviarse al reloj." : ''));
        redirect('admin/devices');
    }

    public function show(array $p): void
    {
        Auth::requireSuper();
        $d = $this->find((int) $p['id']);
        $this->render('admin/devices/show', [
            'title'    => $d['alias'] ?: $d['sn'],
            'pretitle' => 'Diagnóstico del reloj ' . $d['sn'],
            'd'        => $d,
            'traffic'  => DB::all('SELECT * FROM device_traffic WHERE sn = ? ORDER BY id DESC LIMIT 60', [$d['sn']]),
            'commands' => DB::all('SELECT * FROM device_commands WHERE device_id = ? ORDER BY id DESC LIMIT 25', [$d['id']]),
            'companies' => DB::all("SELECT id, name FROM companies WHERE status IN ('trial','active','suspended') ORDER BY name"),
            'server'   => adms_server(),
        ]);
    }

    public function assign(array $p): void
    {
        Auth::requireSuper();
        Csrf::verify();
        $d   = $this->find((int) $p['id']);
        $cid = (int) input('company_id');
        if (!$cid || !DB::value('SELECT 1 FROM companies WHERE id = ?', [$cid])) { flash('error', 'Elige una empresa.'); back('admin/devices'); }
        if (!$this->withinPlan($cid)) back('admin/devices');
        $branch = (int) input('branch_id') ?: DB::value('SELECT id FROM branches WHERE company_id = ? ORDER BY id LIMIT 1', [$cid]);
        DB::run('UPDATE devices SET company_id = ?, branch_id = ?, alias = COALESCE(NULLIF(?, \'\'), alias), assigned_at = NOW() WHERE id = ?',
            [$cid, $branch ?: null, (string) input('alias'), $d['id']]);
        $n = DeviceSync::pushAll((int) $d['id'], $cid);
        log_activity('device.assign', "Reloj {$d['sn']} asignado", $cid);
        flash('success', "Reloj <strong>{$d['sn']}</strong> asociado. Las checadas que tenía guardadas se recibirán en su próxima conexión." . ($n ? " {$n} empleados en cola." : ''));
        back('admin/devices');
    }

    public function unassign(array $p): void
    {
        Auth::requireSuper();
        Csrf::verify();
        $d = $this->find((int) $p['id']);
        DB::run("UPDATE devices SET company_id = NULL, branch_id = NULL, assigned_at = NULL WHERE id = ?", [$d['id']]);
        DB::run("DELETE FROM device_commands WHERE device_id = ? AND status = 'pending'", [$d['id']]);
        DB::run('DELETE FROM device_users WHERE device_id = ?', [$d['id']]);
        log_activity('device.unassign', "Reloj {$d['sn']} desasociado", $d['company_id'] ? (int) $d['company_id'] : null);
        flash('success', "El reloj {$d['sn']} quedó sin asignar. Sus checadas anteriores se conservan en la empresa.");
        back('admin/devices');
    }

    public function destroy(array $p): void
    {
        Auth::requireSuper();
        Csrf::verify();
        $d = $this->find((int) $p['id']);
        if ($d['company_id']) { flash('error', 'Primero desasocia el reloj de la empresa.'); back('admin/devices'); }
        DB::run('DELETE FROM devices WHERE id = ?', [$d['id']]);
        flash('success', "Reloj {$d['sn']} eliminado del inventario (si vuelve a conectarse aparecerá otra vez).");
        redirect('admin/devices');
    }

    private function withinPlan(int $cid): bool
    {
        $r = DB::one('SELECT p.max_devices, (SELECT COUNT(*) FROM devices WHERE company_id = c.id) n FROM companies c LEFT JOIN plans p ON p.id = c.plan_id WHERE c.id = ?', [$cid]);
        if ($r && $r['max_devices'] !== null && (int) $r['n'] >= (int) $r['max_devices']) {
            flash('error', "La empresa ya usa {$r['n']} de {$r['max_devices']} relojes de su plan. Cambia el plan para agregar otro.");
            return false;
        }
        return true;
    }

    private function find(int $id): array
    {
        $d = DB::one('SELECT d.*, c.name company_name, c.status company_status FROM devices d LEFT JOIN companies c ON c.id = d.company_id WHERE d.id = ?', [$id]);
        if (!$d) { http_response_code(404); view('errors/404'); exit; }
        return $d;
    }
}
