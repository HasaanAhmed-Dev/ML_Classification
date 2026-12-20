<?php

declare(strict_types=1);

namespace App\Http;

/** Minimal router: "GET /flows/{id}" style patterns; {id} matches positive integers. */
final class Router
{
    /** @var list<array{method: string, regex: string, handler: callable(Request): Response}> */
    private array $routes = [];

    /** @param callable(Request): Response $handler */
    public function add(string $method, string $pattern, callable $handler): void
    {
        $regex = '#^' . preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[1-9][0-9]{0,17})', $pattern) . '$#';
        $this->routes[] = ['method' => strtoupper($method), 'regex' => $regex, 'handler' => $handler];
    }

    public function dispatch(Request $request): Response
    {
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $matches)) {
                continue;
            }
            if ($route['method'] !== $request->method) {
                $allowed[] = $route['method'];
                continue;
            }
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

            return ($route['handler'])($request->withRouteParams($params));
        }
        if ($allowed !== []) {
            $response = Response::error(405, 'Method not allowed');
            $response->headers['Allow'] = implode(', ', array_unique($allowed));

            return $response;
        }

        return Response::error(404, 'Not found');
    }
}
