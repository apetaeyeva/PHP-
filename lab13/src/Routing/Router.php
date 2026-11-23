<?php

declare(strict_types=1);

namespace App\Routing;

use App\Http\Response;
use Closure;

final class Router
{
    /** @var list<Route> */
    private array $routes = [];

    public function add(string $method, string $pattern, Closure $handler): void
    {
        $this->routes[] = new Route(strtoupper($method), $pattern, $handler);
    }

    public function get(string $pattern, Closure $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, Closure $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function dispatch(string $method, string $path): Response
    {
        $allowed = [];

        foreach ($this->routes as $route) {
            $parameters = $route->parameters($method, $path);

            if ($parameters !== null) {
                return ($route->handler)(...$parameters);
            }

            if ($route->matchPath($path) !== null) {
                $allowed[] = $route->method;
            }
        }

        // Путь известен, но метод запрещён -> 405 + Allow.
        if ($allowed !== []) {
            return Response::html(
                'Метод не разрешён',
                405,
                ['Allow' => implode(', ', array_unique($allowed))],
            );
        }

        return Response::html('Страница не найдена', 404);
    }
}
