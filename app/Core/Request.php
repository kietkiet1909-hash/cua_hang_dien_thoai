<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    public readonly string $method;
    public readonly string $path;
    public readonly string $basePath;

    public function __construct()
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'POST' && is_string($_POST['_method'] ?? null)) {
            $override = strtoupper($_POST['_method']);
            if (in_array($override, ['PUT', 'DELETE'], true)) {
                $method = $override;
            }
        }
        $this->method = $method === 'HEAD' ? 'GET' : $method;

        $uri = rawurldecode(explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0]);
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        // Khi chạy trong htdocs/phonestore, .htaccess gốc thêm /public vào sau; URL công khai không có phần này.
        if (str_ends_with($base, '/public') && $uri !== $base && !str_starts_with($uri, $base . '/')) {
            $base = substr($base, 0, -7);
        }
        $this->basePath = $base;
        $path = str_starts_with($uri, $base) ? substr($uri, strlen($base)) : $uri;
        $this->path = '/' . trim(mb_scrub($path), '/');
    }

    private function raw(string $key): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? null;
    }

    /** Chuỗi đã bỏ byte UTF-8 hỏng, ký tự điều khiển và khoảng trắng thừa ở hai đầu. */
    public function str(string $key, string $default = ''): string
    {
        $value = $this->raw($key);
        return is_scalar($value) ? self::clean((string) $value) : $default;
    }

    /** Mật khẩu: giữ nguyên từng ký tự. */
    public function secret(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->raw($key);
        $int = is_scalar($value) ? filter_var(trim((string) $value), FILTER_VALIDATE_INT) : false;
        return $int === false ? $default : $int;
    }

    public function page(): int
    {
        return min(100_000, max(1, $this->int('page', 1)));
    }

    /** @return list<int> các số nguyên dương, không trùng */
    public function ints(string $key): array
    {
        $value = $this->raw($key);
        $out = [];
        foreach (array_slice(is_array($value) ? $value : [$value], 0, 50) as $item) {
            $int = is_scalar($item) ? filter_var($item, FILTER_VALIDATE_INT) : false;
            if ($int !== false && $int > 0) {
                $out[$int] = $int;
            }
        }
        return array_values($out);
    }

    /** @return array<string,string> */
    public function map(string $key): array
    {
        $value = $this->raw($key);
        $out = [];
        foreach (is_array($value) ? $value : [] as $k => $v) {
            if (is_scalar($v)) {
                $out[(string) $k] = self::clean((string) $v);
            }
        }
        return $out;
    }

    /** @return list<string> */
    public function strs(string $key): array
    {
        return array_slice(array_values(array_unique(array_filter($this->map($key), static fn($v) => $v !== ''))), 0, 50);
    }

    /** Lấy nhiều trường chuỗi một lần. */
    public function only(string ...$keys): array
    {
        $out = [];
        foreach ($keys as $key) {
            $out[$key] = $this->str($key);
        }
        return $out;
    }

    public function file(string $key): ?array
    {
        $file = $_FILES[$key] ?? null;
        return is_array($file) && is_int($file['error'] ?? null) ? $file : null;
    }

    public function header(string $name): string
    {
        return (string) ($_SERVER['HTTP_' . strtoupper(str_replace('-', '_', $name))] ?? '');
    }

    public function wantsJson(): bool
    {
        return str_starts_with($this->path, '/api/') || str_contains($this->header('Accept'), 'application/json');
    }

    public function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function isHttps(): bool
    {
        return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    }

    /** Đường dẫn nội bộ của trang trước; Referer từ nơi khác bị bỏ qua. */
    public function previousPath(string $fallback = '/'): string
    {
        $ref = parse_url($this->header('Referer'));
        if (!is_array($ref) || !isset($ref['host'])) {
            return $fallback;
        }
        $host = $ref['host'] . (isset($ref['port']) ? ':' . $ref['port'] : '');
        $path = $ref['path'] ?? '/';
        if (strcasecmp($host, $this->header('Host')) !== 0 || !str_starts_with($path, $this->basePath . '/')) {
            return $fallback;
        }
        $local = '/' . ltrim(substr($path, strlen($this->basePath)), '/');
        return $local . (isset($ref['query']) ? '?' . $ref['query'] : '');
    }

    private static function clean(string $value): string
    {
        $value = str_replace("\r\n", "\n", mb_scrub($value));
        return trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value));
    }
}
