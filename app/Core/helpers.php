<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Database;

function url(string $path = ''): string
{
    return Config::basePath() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = BASE_DIR . '/assets/' . $path;
    return url('assets/' . $path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function redirect(string $path = ''): never
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

function back(string $fallback = ''): never
{
    $ref  = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === explode(':', $host)[0]) {
        header('Location: ' . $ref);
        exit;
    }
    redirect($fallback);
}

function e(mixed $v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_field(): string { return Csrf::field(); }

/** Renderiza app/Views/{name}.php dentro de layouts/{layout}.php ('' = sin layout). */
function view(string $name, array $data = [], string $layout = 'app'): void
{
    $file = BASE_DIR . '/app/Views/' . $name . '.php';
    if (!is_file($file)) { http_response_code(500); echo 'Vista no encontrada: ' . e($name); return; }
    extract($data, EXTR_SKIP);
    ob_start();
    require $file;
    $content = ob_get_clean();
    if ($layout === '') { echo $content; return; }
    require BASE_DIR . '/app/Views/layouts/' . $layout . '.php';
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function flash(string $type, ?string $msg = null): ?string
{
    if ($msg !== null) { $_SESSION['_flash'][$type] = $msg; return null; }
    $m = $_SESSION['_flash'][$type] ?? null;
    unset($_SESSION['_flash'][$type]);
    return $m;
}

function input(string $key, mixed $default = ''): mixed
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function old(string $key, mixed $default = ''): string
{
    return e($_SESSION['_old'][$key] ?? $default);
}

function keep_old(): void { $_SESSION['_old'] = $_POST; }
function clear_old(): void { unset($_SESSION['_old']); }

function log_activity(string $action, string $detail = '', ?int $companyId = null): void
{
    try {
        $u = Auth::user();
        Database::insert('activity_log', [
            'company_id' => $companyId ?? Auth::companyId(),
            'user_id'    => $u['id'] ?? null,
            'user_name'  => $u['name'] ?? null,
            'action'     => mb_substr($action, 0, 60),
            'detail'     => mb_substr($detail, 0, 255),
        ]);
    } catch (\Throwable) {
        // la bitácora nunca debe tumbar una operación
    }
}

// ── Fechas y formatos ─────────────────────────────────────────────────

const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
const DIAS  = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];
const DIAS_LARGOS = [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 7 => 'domingo'];

/** "Hoy" en la zona horaria de la empresa. */
function company_now(?array $company = null): DateTimeImmutable
{
    $tz = $company['timezone'] ?? (Auth::company()['timezone'] ?? Config::get('app.timezone'));
    try { return new DateTimeImmutable('now', new DateTimeZone($tz)); }
    catch (\Throwable) { return new DateTimeImmutable('now'); }
}

function fecha_larga(string $ymd): string
{
    $t = strtotime($ymd);
    return DIAS_LARGOS[(int) date('N', $t)] . ' ' . (int) date('j', $t) . ' de ' . MESES[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

function fecha_corta(?string $dt): string
{
    if (!$dt) return '—';
    $t = strtotime($dt);
    return (int) date('j', $t) . ' ' . mb_substr(MESES[(int) date('n', $t) - 1], 0, 3) . ' ' . date('Y', $t);
}

function hora(?string $dt): string
{
    return $dt ? date('H:i', strtotime($dt)) : '—';
}

/** 125 → "2:05" */
function minutos_hm(?int $min, bool $blankZero = false): string
{
    if ($min === null || ($blankZero && $min === 0)) return $blankZero ? '' : '0:00';
    $neg = $min < 0;
    $min = abs($min);
    return ($neg ? '-' : '') . intdiv($min, 60) . ':' . str_pad((string) ($min % 60), 2, '0', STR_PAD_LEFT);
}

function hace(?string $dt): string
{
    if (!$dt) return 'nunca';
    $s = time() - strtotime($dt);
    if ($s < 60)    return 'hace ' . max(1, $s) . ' s';
    if ($s < 3600)  return 'hace ' . intdiv($s, 60) . ' min';
    if ($s < 86400) return 'hace ' . intdiv($s, 3600) . ' h';
    return 'hace ' . intdiv($s, 86400) . ' d';
}

function dinero(float|string|null $n): string
{
    return '$' . number_format((float) $n, 2);
}

function iniciales(string $nombre): string
{
    $p = preg_split('/\s+/', trim($nombre)) ?: [];
    $i = mb_substr($p[0] ?? '', 0, 1) . mb_substr($p[1] ?? '', 0, 1);
    return mb_strtoupper($i !== '' ? $i : '?');
}

/** Color de avatar estable a partir del texto. */
function avatar_color(string $s): string
{
    $c = ['blue', 'azure', 'indigo', 'purple', 'pink', 'red', 'orange', 'yellow', 'lime', 'green', 'teal', 'cyan'];
    return $c[crc32($s) % count($c)];
}

function company_status_badge(string $s): string
{
    [$cls, $txt] = match ($s) {
        'active'    => ['bg-green-lt', 'Activa'],
        'trial'     => ['bg-azure-lt', 'Prueba'],
        'suspended' => ['bg-orange-lt', 'Suspendida'],
        'cancelled' => ['bg-secondary-lt', 'Cancelada'],
        default     => ['bg-secondary-lt', $s],
    };
    return '<span class="badge ' . $cls . '">' . $txt . '</span>';
}

function device_online(?string $lastSeen): bool
{
    return $lastSeen && (time() - strtotime($lastSeen)) <= (int) Config::get('adms.online_seconds', 180);
}

function device_status_badge(array $d): string
{
    if (!$d['last_seen_at']) return '<span class="badge bg-secondary-lt">Nunca conectado</span>';
    return device_online($d['last_seen_at'])
        ? '<span class="badge bg-green-lt"><span class="status-dot status-dot-animated bg-green me-1"></span>En línea</span>'
        : '<span class="badge bg-red-lt">Fuera de línea · ' . e(hace($d['last_seen_at'])) . '</span>';
}

function verify_label(?int $v): string
{
    return match ($v) {
        0, 3 => 'Contraseña', 1 => 'Huella', 2, 4 => 'Tarjeta', 15 => 'Rostro', 25 => 'Palma',
        5, 6, 7 => 'Combinada', null => '—', default => 'Otro',
    };
}

function verify_icon(?int $v): string
{
    return match ($v) {
        0, 3 => 'ti-password', 1 => 'ti-fingerprint', 2, 4 => 'ti-id-badge-2', 15 => 'ti-face-id', 25 => 'ti-hand-stop',
        null => 'ti-pencil', default => 'ti-shield-check',
    };
}

/** Dirección del servidor que se captura en el reloj. */
function adms_server(): array
{
    $host = (string) Config::get('app.adms_host', '');
    if ($host === '') $host = preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?? 'localhost';
    return ['host' => $host, 'port' => (int) Config::get('app.adms_port', 80)];
}

function nav_active(string|array $prefixes): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = Config::basePath();
    if ($base !== '' && stripos($path, $base) === 0) $path = substr($path, strlen($base));
    $path = '/' . trim($path, '/');
    foreach ((array) $prefixes as $p) {
        if ($p === '/' ? $path === '/' : str_starts_with($path, $p)) return ' active';
    }
    return '';
}

function selected(mixed $a, mixed $b): string { return (string) $a === (string) $b ? ' selected' : ''; }
