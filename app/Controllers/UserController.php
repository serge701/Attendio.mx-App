<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\Admin\CompanyController;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database as DB;

/** Usuarios que entran al panel de la empresa (no confundir con empleados que checan). */
class UserController extends Controller
{
    public function index(array $p): void
    {
        $company = Auth::requireCompany('users');
        $this->render('app/users/index', [
            'title'    => 'Usuarios',
            'pretitle' => 'Acceso al panel',
            'users'    => DB::all('SELECT * FROM users WHERE company_id = ? ORDER BY active DESC, FIELD(role, "owner", "admin", "viewer"), name', [$company['id']]),
        ]);
    }

    public function store(array $p): void
    {
        $company = Auth::requireCompany('users');
        Csrf::verify();
        $username = strtolower((string) input('username'));
        $role = (string) input('role');
        if (input('name') === '' || !preg_match('/^[a-z0-9._@-]{3,60}$/', $username) || !isset(Auth::ROLES[$role])) {
            flash('error', 'Revisa nombre, usuario (3-60 caracteres, sin espacios) y rol.'); redirect('users');
        }
        if (DB::value('SELECT 1 FROM users WHERE username = ?', [$username])) { flash('error', "El usuario «{$username}» ya existe."); redirect('users'); }
        $pwd = (string) ($_POST['password'] ?? '');
        if ($pwd === '') $pwd = CompanyController::randomPassword();
        elseif (strlen($pwd) < 8) { flash('error', 'La contraseña debe tener al menos 8 caracteres.'); redirect('users'); }
        DB::insert('users', ['company_id' => $company['id'], 'name' => mb_substr((string) input('name'), 0, 120), 'username' => $username,
            'email' => filter_var(input('email'), FILTER_VALIDATE_EMAIL) ?: null, 'password_hash' => password_hash($pwd, PASSWORD_DEFAULT), 'role' => $role]);
        log_activity('user.create', "Usuario {$username} creado");
        flash('success', "Usuario creado. Acceso: <code>" . e($username) . "</code> · contraseña <code>" . e($pwd) . "</code>");
        redirect('users');
    }

    public function update(array $p): void
    {
        $company = Auth::requireCompany('users');
        Csrf::verify();
        $u = $this->find((int) $p['id'], (int) $company['id']);
        $role = (string) input('role');
        $data = ['name' => mb_substr((string) input('name'), 0, 120) ?: $u['name'], 'email' => filter_var(input('email'), FILTER_VALIDATE_EMAIL) ?: null];
        if (isset(Auth::ROLES[$role]) && $u['id'] !== Auth::id()) $data['role'] = $role;
        $msg = 'Usuario actualizado.';
        if (input('reset')) {
            $pwd = CompanyController::randomPassword();
            $data['password_hash'] = password_hash($pwd, PASSWORD_DEFAULT);
            $msg .= " Nueva contraseña: <code>{$pwd}</code>";
        }
        DB::update('users', $data, 'id = :id', ['id' => $u['id']]);
        flash('success', $msg);
        redirect('users');
    }

    public function toggle(array $p): void
    {
        $company = Auth::requireCompany('users');
        Csrf::verify();
        $u = $this->find((int) $p['id'], (int) $company['id']);
        if ((int) $u['id'] === Auth::id()) { flash('error', 'No puedes desactivar tu propio usuario.'); redirect('users'); }
        DB::run('UPDATE users SET active = 1 - active WHERE id = ?', [$u['id']]);
        flash('success', $u['active'] ? 'Usuario desactivado.' : 'Usuario reactivado.');
        redirect('users');
    }

    private function find(int $id, int $cid): array
    {
        $u = DB::one('SELECT * FROM users WHERE id = ? AND company_id = ?', [$id, $cid]);
        if (!$u) { http_response_code(404); view('errors/404'); exit; }
        return $u;
    }
}
