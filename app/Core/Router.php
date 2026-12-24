<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    public function get(string $pattern, array $handler): void  { $this->routes[] = ['GET', $pattern, $handler]; }
    public function post(string $pattern, array $handler): void { $this->routes[] = ['POST', $pattern, $handler]; }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri    = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base   = Config::basePath();
        if ($base !== '' && stripos($uri, $base) === 0) {
            $uri = substr($uri, strlen($base));
        }
        $uri = '/' . trim($uri, '/');

        foreach ($this->routes as [$m, $pattern, $handler]) {
            if ($m !== $method && !($m === 'GET' && $method === 'HEAD')) continue;
            $regex = '#^' . preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#i';
            if (preg_match($regex, $uri, $mt)) {
                $params = array_filter($mt, static fn($k) => !is_int($k), ARRAY_FILTER_USE_KEY);
                [$class, $action] = $handler;
                (new $class())->$action($params);
                return;
            }
        }
        http_response_code(404);
        view('errors/404', [], Auth::check() ? 'app' : 'auth');
    }
}
