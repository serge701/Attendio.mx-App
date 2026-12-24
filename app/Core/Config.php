<?php
declare(strict_types=1);

namespace App\Core;

final class Config
{
    private static array $data = [];

    public static function boot(): void
    {
        $data  = require BASE_DIR . '/config/config.php';
        $local = BASE_DIR . '/config/config.local.php';
        if (is_file($local)) {
            $data = array_replace_recursive($data, require $local);
        }
        self::$data = $data;
        date_default_timezone_set($data['app']['timezone'] ?? 'UTC');
    }

    /** Config::get('app.name') */
    public static function get(string $key, mixed $default = null): mixed
    {
        $node = self::$data;
        foreach (explode('.', $key) as $part) {
            if (!is_array($node) || !array_key_exists($part, $node)) return $default;
            $node = $node[$part];
        }
        return $node;
    }

    /** Subcarpeta donde vive la app (p. ej. "/attendio"); "" si está en la raíz del dominio. */
    public static function basePath(): string
    {
        static $base = null;
        if ($base === null) {
            $dir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
            $base = rtrim($dir, '/');
        }
        return $base;
    }
}
