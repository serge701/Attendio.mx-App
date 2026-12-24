<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Sesión y permisos.
 *  - superadmin: administra la plataforma (empresas, relojes, planes, cobranza).
 *    Puede "entrar" al panel de una empresa para dar soporte (impersonación).
 *  - owner / admin: administran su empresa.  viewer: solo consulta.
 */
final class Auth
{
    private static ?array $user = null;
    private static ?array $company = null;

    public const ROLES = [
        'owner'  => 'Propietario',
        'admin'  => 'Administrador',
        'viewer' => 'Solo consulta',
    ];

    public static function startSession(): void
    {
        session_name(Config::get('session.name', 'attendio_session'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => Config::basePath() . '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        session_start();
        $life = (int) Config::get('session.lifetime', 36000);
        if (isset($_SESSION['_last']) && time() - $_SESSION['_last'] > $life) {
            session_unset();
        }
        $_SESSION['_last'] = time();
    }

    public static function attempt(string $login, string $password): ?string
    {
        $u = Database::one('SELECT * FROM users WHERE (username = :l OR email = :l2) LIMIT 1', ['l' => $login, 'l2' => $login]);
        if (!$u || !password_verify($password, $u['password_hash'])) return 'Usuario o contraseña incorrectos.';
        if (!(int) $u['active']) return 'Tu usuario está desactivado. Contacta al administrador.';
        if ($u['company_id']) {
            $c = Database::one('SELECT status FROM companies WHERE id = ?', [$u['company_id']]);
            if (!$c || in_array($c['status'], ['suspended', 'cancelled'], true)) {
                return 'La cuenta de tu empresa está suspendida. Comunícate con soporte de Attendio.';
            }
        }
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $u['id'];
        unset($_SESSION['as_company']);
        Database::run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$u['id']]);
        self::$user = null;
        log_activity('login', 'Inicio de sesión');
        return null;
    }

    public static function logout(): void
    {
        session_unset();
        session_destroy();
    }

    public static function user(): ?array
    {
        if (self::$user === null && !empty($_SESSION['uid'])) {
            self::$user = Database::one('SELECT * FROM users WHERE id = ? AND active = 1', [$_SESSION['uid']]);
            if (!self::$user) unset($_SESSION['uid']);
        }
        return self::$user;
    }

    public static function check(): bool { return self::user() !== null; }
    public static function id(): ?int { return self::user()['id'] ?? null; }
    public static function isSuper(): bool { return (self::user()['role'] ?? '') === 'superadmin'; }
    public static function impersonating(): bool { return self::isSuper() && !empty($_SESSION['as_company']); }

    /** Empresa en contexto: la del usuario, o la que el superadmin está viendo. */
    public static function companyId(): ?int
    {
        $u = self::user();
        if (!$u) return null;
        if ($u['role'] === 'superadmin') return !empty($_SESSION['as_company']) ? (int) $_SESSION['as_company'] : null;
        return $u['company_id'] ? (int) $u['company_id'] : null;
    }

    public static function company(): ?array
    {
        $id = self::companyId();
        if (!$id) return null;
        if (self::$company === null || (int) self::$company['id'] !== $id) {
            self::$company = Database::one(
                'SELECT c.*, p.name AS plan_name, p.max_employees, p.max_devices, p.price_monthly
                 FROM companies c LEFT JOIN plans p ON p.id = c.plan_id WHERE c.id = ?', [$id]
            );
        }
        return self::$company;
    }

    /** Rol efectivo dentro de la empresa (el superadmin impersonando actúa como owner). */
    public static function role(): string
    {
        return self::isSuper() ? 'owner' : (self::user()['role'] ?? '');
    }

    public static function can(string $ability): bool
    {
        return match ($ability) {
            'manage' => in_array(self::role(), ['owner', 'admin'], true),
            'users'  => self::role() === 'owner',
            default  => self::check(),
        };
    }

    public static function impersonate(int $companyId): void { $_SESSION['as_company'] = $companyId; self::$company = null; }
    public static function stopImpersonating(): void { unset($_SESSION['as_company']); self::$company = null; }

    // ── Guardas ──────────────────────────────────────────────────────

    public static function requireLogin(): void
    {
        if (!self::check()) {
            if (self::wantsJson()) { http_response_code(401); echo json_encode(['error' => 'auth']); exit; }
            $_SESSION['_intended'] = $_SERVER['REQUEST_URI'] ?? null;
            redirect('login');
        }
    }

    public static function requireSuper(): void
    {
        self::requireLogin();
        if (!self::isSuper()) self::forbidden();
    }

    /** Pantallas de empresa. $ability: 'view' | 'manage' | 'users'. */
    public static function requireCompany(string $ability = 'view'): array
    {
        self::requireLogin();
        $c = self::company();
        if (!$c) {
            if (self::isSuper()) redirect('admin');
            self::forbidden();
        }
        if (!self::isSuper() && in_array($c['status'], ['suspended', 'cancelled'], true)) {
            self::logout();
            redirect('login');
        }
        if (!self::can($ability)) self::forbidden();
        return $c;
    }

    private static function wantsJson(): bool
    {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    private static function forbidden(): never
    {
        http_response_code(403);
        view('errors/403', [], 'app');
        exit;
    }
}
