<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;

class AuthController extends Controller
{
    public function home(array $p): void
    {
        if (!Auth::check()) redirect('login');
        redirect(Auth::isSuper() && !Auth::impersonating() ? 'admin' : 'dashboard');
    }

    public function showLogin(array $p): void
    {
        if (Auth::check()) $this->home($p);
        $this->render('auth/login', ['title' => 'Iniciar sesión'], 'auth');
    }

    public function login(array $p): void
    {
        Csrf::verify();
        $login = (string) input('login');
        $error = Auth::attempt($login, (string) ($_POST['password'] ?? ''));
        if ($error) {
            flash('error', $error);
            $_SESSION['_old'] = ['login' => $login];
            redirect('login');
        }
        clear_old();
        $to = $_SESSION['_intended'] ?? null;
        unset($_SESSION['_intended']);
        if ($to && str_starts_with($to, \App\Core\Config::basePath() . '/') && !str_contains($to, '/login')) {
            header('Location: ' . $to);
            exit;
        }
        $this->home($p);
    }

    public function logout(array $p): void
    {
        Csrf::verify();
        Auth::logout();
        redirect('login');
    }
}
