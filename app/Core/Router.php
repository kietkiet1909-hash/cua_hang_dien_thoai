<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\HttpException;

final class Router
{
    /** @var list<array{method:string,pattern:string,regex:string,action:array,middleware:list<string>}> */
    private array $routes = [];
    /** @var list<string> */
    private array $groupMiddleware = [];
    private string $groupPrefix = '';

    public function get(string $path, array $action, string ...$middleware): void
    {
        $this->add('GET', $path, $action, $middleware);
    }

    public function post(string $path, array $action, string ...$middleware): void
    {
        $this->add('POST', $path, $action, $middleware);
    }

    public function put(string $path, array $action, string ...$middleware): void
    {
        $this->add('PUT', $path, $action, $middleware);
    }

    public function delete(string $path, array $action, string ...$middleware): void
    {
        $this->add('DELETE', $path, $action, $middleware);
    }

    public function group(string $prefix, array $middleware, callable $define): void
    {
        [$oldPrefix, $oldMiddleware] = [$this->groupPrefix, $this->groupMiddleware];
        $this->groupPrefix .= $prefix;
        $this->groupMiddleware = [...$oldMiddleware, ...$middleware];
        $define($this);
        [$this->groupPrefix, $this->groupMiddleware] = [$oldPrefix, $oldMiddleware];
    }

    private function add(string $method, string $path, array $action, array $middleware): void
    {
        $pattern = rtrim($this->groupPrefix . $path, '/') ?: '/';
        // {id} chỉ nhận số nguyên dương; tham số khác nhận chữ, số, gạch ngang.
        $regex = preg_replace_callback(
            '/\{(\w+)\}/',
            static fn($m) => $m[1] === 'id' ? '(?<id>[1-9]\d{0,8})' : "(?<{$m[1]}>[A-Za-z0-9-]+)",
            str_replace('.', '\.', $pattern),
        );
        $this->routes[] = [
            'method' => $method,
            'pattern' => $pattern,
            'regex' => "#^{$regex}$#D",
            'action' => $action,
            'middleware' => [...$this->groupMiddleware, ...$middleware],
        ];
    }

    public function routes(): array
    {
        return $this->routes;
    }

    /** @return array{0:array,1:array<string,string|int>} */
    public function match(string $method, string $path): array
    {
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed[$route['method']] = true;
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            if (isset($params['id'])) {
                $params['id'] = (int) $params['id'];
            }
            return [$route, $params];
        }
        throw $allowed
            ? new HttpException(405, ['Allow' => implode(', ', array_keys($allowed))])
            : new HttpException(404);
    }
}
