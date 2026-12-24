<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database as DB;

class CompanyController extends Controller
{
    public const TIMEZONES = [
        'America/Mexico_City' => 'Centro (CDMX, Guadalajara, Monterrey)',
        'America/Matamoros'   => 'Noreste frontera (Matamoros, Reynosa)',
        'America/Monterrey'   => 'Monterrey',
        'America/Cancun'      => 'Sureste (Quintana Roo)',
        'America/Chihuahua'   => 'Chihuahua',
        'America/Ciudad_Juarez' => 'Ciudad Juárez',
        'America/Ojinaga'     => 'Ojinaga',
        'America/Mazatlan'    => 'Pacífico (Sinaloa, Nayarit, BCS)',
        'America/Hermosillo'  => 'Sonora',
        'America/Tijuana'     => 'Noroeste (Baja California)',
        'America/Bogota'      => 'Colombia',
        'America/Lima'        => 'Perú',
        'America/Guatemala'   => 'Guatemala / Centroamérica',
        'America/Santiago'    => 'Chile',
        'America/Argentina/Buenos_Aires' => 'Argentina',
        'America/New_York'    => 'EE. UU. Este',
        'America/Chicago'     => 'EE. UU. Centro',
        'America/Los_Angeles' => 'EE. UU. Pacífico',
        'Europe/Madrid'       => 'España',
    ];

    public function index(array $p): void
    {
        Auth::requireSuper();
        $q      = (string) input('q');
        $status = (string) input('status');
        $where  = ['1=1'];
        $par    = [];
        if ($q !== '') { $where[] = '(c.name LIKE :q OR c.legal_name LIKE :q2 OR c.email LIKE :q3 OR c.tax_id LIKE :q4)'; $par += ['q' => "%$q%", 'q2' => "%$q%", 'q3' => "%$q%", 'q4' => "%$q%"]; }
        if ($status !== '') { $where[] = 'c.status = :s'; $par['s'] = $status; }

        $this->render('admin/companies/index', [
            'title'    => 'Empresas',
            'pretitle' => 'Clientes',
            'q'        => $q,
            'status'   => $status,
            'rows'     => DB::all(
                'SELECT c.*, p.name plan_name, p.price_monthly, p.max_employees,
                        (SELECT COUNT(*) FROM employees e WHERE e.company_id = c.id AND e.active = 1) employees,
                        (SELECT COUNT(*) FROM devices d WHERE d.company_id = c.id) devices,
                        (SELECT MAX(d.last_seen_at) FROM devices d WHERE d.company_id = c.id) last_seen,
                        (SELECT MAX(pu.created_at) FROM punches pu WHERE pu.company_id = c.id) last_punch
                 FROM companies c LEFT JOIN plans p ON p.id = c.plan_id
                 WHERE ' . implode(' AND ', $where) . ' ORDER BY c.name', $par
            ),
        ]);
    }

    public function create(array $p): void
    {
        Auth::requireSuper();
        $this->render('admin/companies/form', [
            'title'    => 'Nueva empresa',
            'pretitle' => 'Alta de cliente',
            'company'  => null,
            'plans'    => DB::all('SELECT * FROM plans WHERE active = 1 ORDER BY price_monthly'),
            'timezones' => self::TIMEZONES,
            'unassigned' => DB::all('SELECT sn, last_seen_at, ip FROM devices WHERE company_id IS NULL ORDER BY last_seen_at DESC'),
        ]);
    }

    public function store(array $p): void
    {
        Auth::requireSuper();
        Csrf::verify();
        keep_old();

        $name     = (string) input('name');
        $username = strtolower((string) input('owner_username'));
        $password = (string) ($_POST['owner_password'] ?? '');
        $errors   = [];
        if ($name === '') $errors[] = 'El nombre comercial es obligatorio.';
        if (input('owner_name') === '') $errors[] = 'Indica el nombre del responsable.';
        if (!preg_match('/^[a-z0-9._@-]{3,60}$/', $username)) $errors[] = 'El usuario debe tener 3 a 60 caracteres (letras, números, punto, guion).';
        elseif (DB::value('SELECT 1 FROM users WHERE username = ?', [$username])) $errors[] = "El usuario «{$username}» ya existe.";
        if ($password === '') $password = self::randomPassword();
        elseif (strlen($password) < 8) $errors[] = 'La contraseña debe tener al menos 8 caracteres.';

        $sn = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string) input('device_sn')) ?? '');
        if ($sn !== '') {
            $dev = DB::one('SELECT * FROM devices WHERE sn = ?', [$sn]);
            if ($dev && $dev['company_id']) $errors[] = "El reloj {$sn} ya pertenece a otra empresa.";
        }
        if ($errors) { flash('error', implode('<br>', array_map('e', $errors))); redirect('admin/companies/new'); }

        $tz = (string) input('timezone');
        if (!isset(self::TIMEZONES[$tz])) $tz = 'America/Mexico_City';
        $status = in_array(input('status'), ['trial', 'active'], true) ? input('status') : 'trial';

        $db = DB::conn();
        $db->beginTransaction();
        try {
            $cid = DB::insert('companies', [
                'name'          => $name,
                'legal_name'    => input('legal_name') ?: null,
                'tax_id'        => strtoupper((string) input('tax_id')) ?: null,
                'employer_registration' => strtoupper((string) input('employer_registration')) ?: null,
                'contact_name'  => input('owner_name'),
                'email'         => input('email') ?: null,
                'phone'         => input('phone') ?: null,
                'address'       => input('address') ?: null,
                'timezone'      => $tz,
                'plan_id'       => (int) input('plan_id') ?: null,
                'status'        => $status,
                'trial_ends_at' => $status === 'trial' ? date('Y-m-d', strtotime('+' . max(1, (int) input('trial_days', 14)) . ' days')) : null,
                'billing_day'   => min(28, max(1, (int) input('billing_day', 1))),
                'notes'         => input('notes') ?: null,
            ]);
            DB::insert('users', [
                'company_id' => $cid, 'name' => input('owner_name'), 'username' => $username,
                'email' => input('owner_email') ?: (input('email') ?: null),
                'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => 'owner',
            ]);
            // Catálogos base para que funcione desde el primer día
            $branchId = DB::insert('branches', ['company_id' => $cid, 'name' => input('branch_name') ?: 'Matriz', 'address' => input('address') ?: null]);
            DB::insert('shifts', ['company_id' => $cid, 'name' => 'Horario general', 'start_time' => '08:00:00', 'end_time' => '17:00:00',
                                  'tolerance_minutes' => 10, 'work_days' => '1,2,3,4,5', 'is_default' => 1]);
            DB::insert('departments', ['company_id' => $cid, 'name' => 'General']);

            if ($sn !== '') {
                if (DB::value('SELECT 1 FROM devices WHERE sn = ?', [$sn])) {
                    DB::run('UPDATE devices SET company_id = ?, branch_id = ?, alias = COALESCE(alias, ?), assigned_at = NOW() WHERE sn = ?', [$cid, $branchId, 'Reloj principal', $sn]);
                } else {
                    DB::insert('devices', ['sn' => $sn, 'company_id' => $cid, 'branch_id' => $branchId, 'alias' => 'Reloj principal', 'assigned_at' => date('Y-m-d H:i:s')]);
                }
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
        clear_old();
        log_activity('company.create', "Alta de empresa {$name}", $cid);
        flash('success', "<strong>{$this->h($name)}</strong> quedó dada de alta. Acceso del cliente: usuario <code>{$this->h($username)}</code> · contraseña <code>{$this->h($password)}</code> <span class='text-secondary'>(guárdala, no se vuelve a mostrar)</span>");
        redirect('admin/companies/' . $cid);
    }

    public function show(array $p): void
    {
        Auth::requireSuper();
        $c = $this->find((int) $p['id']);
        $cid = (int) $c['id'];
        $this->render('admin/companies/show', [
            'title'    => $c['name'],
            'pretitle' => 'Empresa #' . $cid,
            'c'        => $c,
            'devices'  => DB::all('SELECT d.*, b.name branch_name FROM devices d LEFT JOIN branches b ON b.id = d.branch_id WHERE d.company_id = ? ORDER BY d.id', [$cid]),
            'users'    => DB::all('SELECT * FROM users WHERE company_id = ? ORDER BY role, name', [$cid]),
            'invoices' => DB::all('SELECT * FROM invoices WHERE company_id = ? ORDER BY period DESC LIMIT 12', [$cid]),
            'activity' => DB::all('SELECT * FROM activity_log WHERE company_id = ? ORDER BY id DESC LIMIT 12', [$cid]),
            'stats'    => DB::one(
                'SELECT (SELECT COUNT(*) FROM employees WHERE company_id = :c AND active = 1) employees,
                        (SELECT COUNT(*) FROM punches WHERE company_id = :c2 AND punched_at >= CURDATE()) today,
                        (SELECT COUNT(*) FROM punches WHERE company_id = :c3 AND punched_at >= CURDATE() - INTERVAL 30 DAY) month,
                        (SELECT COUNT(*) FROM branches WHERE company_id = :c4) branches', ['c' => $cid, 'c2' => $cid, 'c3' => $cid, 'c4' => $cid]
            ),
            'unassigned' => DB::all('SELECT sn, last_seen_at FROM devices WHERE company_id IS NULL ORDER BY last_seen_at DESC'),
            'branches'   => DB::all('SELECT id, name FROM branches WHERE company_id = ? ORDER BY name', [$cid]),
        ]);
    }

    public function edit(array $p): void
    {
        Auth::requireSuper();
        $this->render('admin/companies/form', [
            'title'     => 'Editar empresa',
            'pretitle'  => 'Empresas',
            'company'   => $this->find((int) $p['id']),
            'plans'     => DB::all('SELECT * FROM plans ORDER BY price_monthly'),
            'timezones' => self::TIMEZONES,
            'unassigned' => [],
        ]);
    }

    public function update(array $p): void
    {
        Auth::requireSuper();
        Csrf::verify();
        $c = $this->find((int) $p['id']);
        if (input('name') === '') { flash('error', 'El nombre es obligatorio.'); redirect('admin/companies/' . $c['id'] . '/edit'); }
        $tz = (string) input('timezone');
        DB::update('companies', [
            'name'          => input('name'),
            'legal_name'    => input('legal_name') ?: null,
            'tax_id'        => strtoupper((string) input('tax_id')) ?: null,
                'employer_registration' => strtoupper((string) input('employer_registration')) ?: null,
            'contact_name'  => input('contact_name') ?: null,
            'email'         => input('email') ?: null,
            'phone'         => input('phone') ?: null,
            'address'       => input('address') ?: null,
            'timezone'      => isset(self::TIMEZONES[$tz]) ? $tz : $c['timezone'],
            'plan_id'       => (int) input('plan_id') ?: null,
            'trial_ends_at' => input('trial_ends_at') ?: null,
            'billing_day'   => min(28, max(1, (int) input('billing_day', 1))),
            'notes'         => input('notes') ?: null,
        ], 'id = :id', ['id' => $c['id']]);
        log_activity('company.update', 'Datos de la empresa actualizados', (int) $c['id']);
        flash('success', 'Cambios guardados.');
        redirect('admin/companies/' . $c['id']);
    }

    public function status(array $p): void
    {
        Auth::requireSuper();
        Csrf::verify();
        $c = $this->find((int) $p['id']);
        $s = (string) input('status');
        if (!in_array($s, ['trial', 'active', 'suspended', 'cancelled'], true)) redirect('admin/companies/' . $c['id']);
        DB::run('UPDATE companies SET status = ? WHERE id = ?', [$s, $c['id']]);
        $txt = ['trial' => 'en prueba', 'active' => 'activa', 'suspended' => 'suspendida', 'cancelled' => 'cancelada'][$s];
        log_activity('company.status', "Estado cambiado a {$txt}", (int) $c['id']);
        flash($s === 'suspended' || $s === 'cancelled' ? 'warning' : 'success',
            "La empresa quedó <strong>{$txt}</strong>." . ($s === 'suspended' ? ' Sus usuarios no pueden entrar y sus relojes conservan las checadas hasta que se reactive.' : ''));
        redirect('admin/companies/' . $c['id']);
    }

    public function enter(array $p): void
    {
        Auth::requireSuper();
        Csrf::verify();
        $c = $this->find((int) $p['id']);
        Auth::impersonate((int) $c['id']);
        log_activity('support.enter', 'Soporte entró al panel', (int) $c['id']);
        redirect('dashboard');
    }

    public function exitCompany(array $p): void
    {
        Auth::requireSuper();
        Csrf::verify();
        $cid = Auth::companyId();
        Auth::stopImpersonating();
        redirect($cid ? 'admin/companies/' . $cid : 'admin');
    }

    public function resetPassword(array $p): void
    {
        Auth::requireSuper();
        Csrf::verify();
        $c = $this->find((int) $p['id']);
        $u = DB::one('SELECT * FROM users WHERE id = ? AND company_id = ?', [(int) input('user_id'), $c['id']]);
        if (!$u) redirect('admin/companies/' . $c['id']);
        $pwd = self::randomPassword();
        DB::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pwd, PASSWORD_DEFAULT), $u['id']]);
        log_activity('user.reset', "Contraseña restablecida para {$u['username']}", (int) $c['id']);
        flash('success', "Nueva contraseña de <code>{$this->h($u['username'])}</code>: <code>{$pwd}</code>");
        redirect('admin/companies/' . $c['id']);
    }

    // ─────────────────────────────────────────────────────────────────

    public static function randomPassword(): string
    {
        $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $s = '';
        for ($i = 0; $i < 10; $i++) $s .= $chars[random_int(0, strlen($chars) - 1)];
        return $s;
    }

    private function find(int $id): array
    {
        $c = DB::one('SELECT c.*, p.name plan_name, p.price_monthly, p.max_employees, p.max_devices FROM companies c LEFT JOIN plans p ON p.id = c.plan_id WHERE c.id = ?', [$id]);
        if (!$c) { http_response_code(404); view('errors/404'); exit; }
        return $c;
    }

    private function h(string $s): string { return e($s); }
}
