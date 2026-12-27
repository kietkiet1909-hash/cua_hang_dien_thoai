<?php
declare(strict_types=1);

namespace App\Core;

final class Config
{
    private static array $files = [];

    /** Ví dụ: Config::get('app.url'), Config::get('security.rate_limits.login_ip'). */
    public static function get(string $key, mixed $default = null): mixed
    {
        $parts = explode('.', $key);
        $file = array_shift($parts);
        $value = self::$files[$file] ??= require BASE_PATH . "/config/{$file}.php";
        foreach ($parts as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }
}
