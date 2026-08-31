<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Bare-bones exact-match router: method + path -> [Controller::class, 'action'].
 * Enough to demonstrate routing behind the gate without pulling in a dependency.
 */
final class Router
{
    /** @var array<string, array{0: class-string, 1: string}> */
    private array $routes = [];

    public function get(string $path, string $controller, string $action): void
    {
        $this->add('GET', $path, $controller, $action);
    }

    public function post(string $path, string $controller, string $action): void
    {
        $this->add('POST', $path, $controller, $action);
    }

    private function add(string $method, string $path, string $controller, string $action): void
    {
        $this->routes[$method . ' ' . $path] = [$controller, $action];
    }

    public function dispatch(Request $request): void
    {
        $route = $this->routes[$request->method . ' ' . $request->path] ?? null;

        if ($route === null) {
            http_response_code(404);
            (new View())->render('errors/404', ['path' => $request->path], layout: 'layout');

            return;
        }

        [$class, $action] = $route;
        (new $class())->{$action}($request);
    }
}
