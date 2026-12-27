<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Đọc .env. Biến môi trường thật (SetEnv của Apache, biến shell khi chạy CLI) được ưu tiên hơn file.
 * Không dùng putenv(): trên Apache Windows đa luồng, giá trị có thể lẫn sang ứng dụng khác.
 */
final class Env
{
    private static array $values = [];

    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if (strlen($value) >= 2 && $value[0] === '"' && $value[-1] === '"') {
                $value = substr($value, 1, -1);
            }
            self::$values[$key] = $value;
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        $real = PHP_SAPI === 'apache2handler' ? ($_SERVER[$key] ?? false) : getenv($key);
        if (is_string($real)) {
            return $real;
        }
        return self::$values[$key] ?? $default;
    }
}
