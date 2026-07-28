<?php

declare(strict_types=1);

namespace FormsPublic\Core;

final class Router
{
    private array $routes = [];

    public function __construct(private readonly string $basePath)
    {
    }

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function dispatch(string $method, string $requestUri): bool
    {
        $path = rawurldecode((string) parse_url($requestUri, PHP_URL_PATH));
        if ($this->basePath !== '/' && str_starts_with($path, $this->basePath)) {
            $path = substr($path, strlen($this->basePath)) ?: '/';
        }

        $path = '/'.trim($path, '/');
        if ($path === '//') {
            $path = '/';
        }

        foreach ($this->routes[$method] ?? [] as $route) {
            if (preg_match($route['pattern'], $path, $matches) !== 1) {
                continue;
            }

            $parameters = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            ($route['handler'])(...array_values($parameters));

            return true;
        }

        return false;
    }

    private function add(string $method, string $path, callable $handler): void
    {
        $pattern = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static fn (array $match): string => '(?P<'.$match[1].'>[^/]+)',
            $path,
        );

        $this->routes[$method][] = [
            'pattern' => '#^'.($pattern === '/' ? '/' : rtrim($pattern, '/')).'/?$#',
            'handler' => $handler,
        ];
    }
}
