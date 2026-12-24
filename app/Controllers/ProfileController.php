<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database as DB;

class ProfileController extends Controller
{
    public function index(array $p): void
    {
        Auth::requireLogin();
        $this->render('app/profile/index', ['title' => 'Mi perfil', 'pretitle' => 'Cuenta', 'u' => Auth::user()]);
    }

    public function update(array $p): void
    {
        Auth::requireLogin();
        Csrf::verify();
        $u = Auth::user();
        $data = ['name' => mb_substr((string) input('name'), 0, 120) ?: $u['name'], 'email' => filter_var(input('email'), FILTER_VALIDATE_EMAIL) ?: null];
        $new = (string) ($_POST['new_password'] ?? '');
        if ($new !== '') {
            if (!password_verify((string) ($_POST['current_password'] ?? ''), $u['password_hash'])) { flash('error', 'La contraseña actual no es correcta.'); redirect('profile'); }
            if (strlen($new) < 8) { flash('error', 'La nueva contraseña debe tener al menos 8 caracteres.'); redirect('profile'); }
            if ($new !== ($_POST['confirm_password'] ?? '')) { flash('error', 'La confirmación no coincide.'); redirect('profile'); }
            $data['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
        }
        DB::update('users', $data, 'id = :id', ['id' => $u['id']]);
        flash('success', $new !== '' ? 'Perfil y contraseña actualizados.' : 'Perfil actualizado.');
        redirect('profile');
    }
}
