<?php
declare(strict_types=1);

namespace App;

/**
 * Minimal exact-match router. Every route is addressed by ?r=name,
 * which works on shared hosting without URL rewriting.
 */
class Router
{
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, callable $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function dispatch(string $method, string $path): void
    {
        $path = trim($path, '/');
        $handler = $this->routes[$method][$path] ?? null;

        if ($handler === null) {
            abort(404, 'That page does not exist. It may have moved, or the link is out of date.');
        }

        call_user_func($handler);
    }
}
