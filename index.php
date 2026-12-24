<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Router;

define('BASE_DIR', __DIR__);

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) return;
    $file = BASE_DIR . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) require $file;
});

Config::boot();
require BASE_DIR . '/app/Core/helpers.php';

$debug = (bool) Config::get('app.debug');
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_DIR . '/storage/logs/php-error.log');

$router = new Router();
(require BASE_DIR . '/routes.php')($router);

// Los relojes (ADMS) no usan sesión ni cookies
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (stripos($path, '/iclock/') === false) {
    Auth::startSession();
}

try {
    $router->dispatch();
} catch (\Throwable $e) {
    error_log($e->getMessage() . "\n" . $e->getTraceAsString());
    http_response_code(500);
    if ($debug) {
        echo '<pre style="padding:1rem;background:#182433;color:#fff;font:13px monospace;white-space:pre-wrap">'
           . '<b>' . e(get_class($e)) . ':</b> ' . e($e->getMessage()) . "\n\n" . e($e->getTraceAsString()) . '</pre>';
    } else {
        echo 'Ocurrió un error. Intenta de nuevo.';
    }
}
