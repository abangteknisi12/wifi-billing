<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Router kecil dengan parameter `{nama}` pada path.
 */
final class Router
{
    /** @var array<string, array<int, array{pattern: string, regex: string, params: array<int, string>, handler: callable|array{0: class-string, 1: string}}>> */
    private array $routes = [];

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     */
    public function get(string $path, callable|array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     */
    public function post(string $path, callable|array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     */
    public function add(string $method, string $path, callable|array $handler): void
    {
        $method = strtoupper($method);
        $path = $this->normalize($path);
        $params = [];

        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $match) use (&$params): string {
            $params[] = $match[1];

            return '([^/]+)';
        }, $path);

        $this->routes[$method][] = [
            'pattern' => $path,
            'regex' => '#^' . $regex . '$#',
            'params' => $params,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $path): mixed
    {
        $method = strtoupper($method);
        $path = $this->normalize($path);
        $allowed = [];

        foreach ($this->routes as $routeMethod => $routes) {
            foreach ($routes as $route) {
                if (!preg_match($route['regex'], $path, $matches)) {
                    continue;
                }

                $allowed[$routeMethod] = true;

                if ($routeMethod !== $method && !($method === 'HEAD' && $routeMethod === 'GET')) {
                    continue;
                }

                array_shift($matches);
                $params = array_map('rawurldecode', $matches);

                return $this->invoke($route['handler'], $params);
            }
        }

        if ($allowed !== []) {
            throw new HttpException(405, 'Metode request tidak diizinkan.', [
                'Allow' => implode(', ', array_keys($allowed)),
            ]);
        }

        throw new HttpException(404);
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     * @param array<int, string> $params
     */
    private function invoke(callable|array $handler, array $params): mixed
    {
        if (is_array($handler) && is_string($handler[0] ?? null) && class_exists($handler[0])) {
            $controller = new $handler[0]();
            $method = $handler[1];

            return $controller->{$method}(...$params);
        }

        return $handler(...$params);
    }

    private function normalize(string $path): string
    {
        $path = '/' . trim($path, '/');

        return $path === '/' ? '/' : $path;
    }

    /**
     * @return array<int, string>
     */
    public function methods(): array
    {
        return array_keys($this->routes);
    }
}
