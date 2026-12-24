<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database as DB;
use App\Services\Adms;
use App\Services\DeviceSync;

/** Relojes de la empresa: estado, sincronización y órdenes remotas. */
class DeviceController extends Controller
{
    public function index(array $p): void
    {
        $company = Auth::requireCompany();
        $cid = (int) $company['id'];
        $this->render('app/devices/index', [
            'title'    => 'Relojes checadores',
            'pretitle' => 'Dispositivos ZKTeco',
            'company'  => $company,
            'devices'  => DB::all(
                "SELECT d.*, b.name branch_name,
                        (SELECT COUNT(*) FROM punches p WHERE p.device_id = d.id AND p.punched_at >= CURDATE()) today,
                        (SELECT MAX(p.punched_at) FROM punches p WHERE p.device_id = d.id) last_punch,
                        (SELECT COUNT(*) FROM device_commands c WHERE c.device_id = d.id AND c.status IN ('pending','sent')) queued
                 FROM devices d LEFT JOIN branches b ON b.id = d.branch_id WHERE d.company_id = ? ORDER BY d.id", [$cid]
            ),
            'server'   => adms_server(),
        ]);
    }

    public function show(array $p): void
    {
        $company = Auth::requireCompany();
        $d = $this->find((int) $p['id'], (int) $company['id']);
        $this->render('app/devices/show', [
            'title'    => $d['alias'] ?: 'Reloj ' . $d['sn'],
            'pretitle' => 'Reloj checador · ' . $d['sn'],
            'd'        => $d,
            'branches' => DB::all('SELECT id, name FROM branches WHERE company_id = ? ORDER BY name', [$company['id']]),
            'commands' => DB::all('SELECT * FROM device_commands WHERE device_id = ? ORDER BY id DESC LIMIT 30', [$d['id']]),
            'users'    => DB::all(
                "SELECT du.*, e.id employee_id, TRIM(CONCAT(e.first_name, ' ', COALESCE(e.last_name, ''))) employee_name, e.active
                 FROM device_users du LEFT JOIN employees e ON e.company_id = ? AND e.pin = du.pin
                 WHERE du.device_id = ? ORDER BY CAST(du.pin AS UNSIGNED), du.pin", [$company['id'], $d['id']]
            ),
            'recent'   => DB::all(
                "SELECT p.*, TRIM(CONCAT(e.first_name, ' ', COALESCE(e.last_name, ''))) employee_name FROM punches p
                 LEFT JOIN employees e ON e.id = p.employee_id WHERE p.device_id = ? ORDER BY p.punched_at DESC LIMIT 15", [$d['id']]
            ),
            'server'   => adms_server(),
        ]);
    }

    public function update(array $p): void
    {
        $company = Auth::requireCompany('manage');
        Csrf::verify();
        $d = $this->find((int) $p['id'], (int) $company['id']);
        $branch = (int) input('branch_id');
        if ($branch && !DB::value('SELECT 1 FROM branches WHERE id = ? AND company_id = ?', [$branch, $company['id']])) $branch = 0;
        DB::run('UPDATE devices SET alias = ?, branch_id = ? WHERE id = ?', [mb_substr((string) input('alias'), 0, 80) ?: null, $branch ?: null, $d['id']]);
        flash('success', 'Reloj actualizado.');
        redirect('devices/' . $d['id']);
    }

    public function command(array $p): void
    {
        $company = Auth::requireCompany('manage');
        Csrf::verify();
        $d   = $this->find((int) $p['id'], (int) $company['id']);
        $by  = Auth::user()['name'];
        $id  = (int) $d['id'];
        switch ((string) input('action')) {
            case 'sync_all':
                $n = DeviceSync::pushAll($id, (int) $company['id']);
                flash('success', "{$n} empleados en cola. El reloj los recibe en su próxima conexión (segundos si está en línea).");
                break;
            case 'query_logs':
                $from = $this->date('from', date('Y-m-d', strtotime('-7 days')));
                $to   = $this->date('to', date('Y-m-d'));
                if ($from > $to) [$from, $to] = [$to, $from];
                Adms::queue($id, "DATA QUERY ATTLOG StartTime={$from} 00:00:00\tEndTime={$to} 23:59:59", "Pedir checadas del {$from} al {$to}", $by);
                flash('success', 'Solicitud enviada. Las checadas que falten aparecerán en unos momentos (las repetidas se ignoran).');
                break;
            case 'query_users':
                Adms::queue($id, 'DATA QUERY USERINFO', 'Leer usuarios del reloj', $by);
                flash('success', 'Se pidió la lista de usuarios al reloj.');
                break;
            case 'info':
                Adms::queue($id, 'INFO', 'Actualizar información del reloj', $by);
                flash('success', 'Se pidió la información del reloj.');
                break;
            case 'reboot':
                Adms::queue($id, 'REBOOT', 'Reiniciar reloj', $by);
                flash('warning', 'El reloj se reiniciará en su próxima conexión.');
                break;
            default:
                flash('error', 'Orden no reconocida.');
        }
        log_activity('device.command', 'Orden ' . input('action') . ' al reloj ' . $d['sn']);
        redirect('devices/' . $id);
    }

    private function find(int $id, int $cid): array
    {
        $d = DB::one('SELECT d.*, b.name branch_name FROM devices d LEFT JOIN branches b ON b.id = d.branch_id WHERE d.id = ? AND d.company_id = ?', [$id, $cid]);
        if (!$d) { http_response_code(404); view('errors/404'); exit; }
        return $d;
    }
}
