<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    public function get(string $path, string $controller, string $action = 'index'): void
    {
        $this->routes['GET'][$path] = [$controller, $action];
    }

    public function post(string $path, string $controller, string $action = 'index'): void
    {
        $this->routes['POST'][$path] = [$controller, $action];
    }

    public function any(string $path, string $controller, string $action = 'index'): void
    {
        $this->routes['GET'][$path]  = [$controller, $action];
        $this->routes['POST'][$path] = [$controller, $action];
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri    = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $path   = rtrim((string) $uri, '/') ?: '/';

        $route = $this->routes[$method][$path] ?? $this->routes['GET'][$path] ?? null;

        if ($route === null) {
            http_response_code(404);
            exit;
        }

        [$controllerClass, $action] = $route;
        (new $controllerClass())->$action();
    }
}
