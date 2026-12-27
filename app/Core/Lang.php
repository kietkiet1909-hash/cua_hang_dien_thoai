<?php
declare(strict_types=1);

namespace App\Core;

final class Lang
{
    private static string $locale = 'vi';
    private static array $files = [];

    public static function supported(string $locale): bool
    {
        return array_key_exists($locale, Config::get('app.locales'));
    }

    public static function set(string $locale): void
    {
        self::$locale = self::supported($locale) ? $locale : Config::get('app.default_locale');
    }

    public static function locale(): string
    {
        return self::$locale;
    }

    /** Khóa có dạng nhom.ten; nhóm là tên file trong lang/{locale}/. Thiếu thì dùng tiếng Việt. */
    public static function get(string $key, array $params = [], ?string $locale = null): string
    {
        [$group, $name] = explode('.', $key, 2) + [1 => ''];
        $text = self::group($group, $locale ?? self::$locale)[$name]
            ?? self::group($group, Config::get('app.default_locale'))[$name]
            ?? $key;
        if ($params === []) {
            return $text;
        }
        $map = [];
        foreach ($params as $k => $v) {
            $map[":{$k}"] = (string) $v;
        }
        return strtr($text, $map);
    }

    public static function group(string $group, string $locale): array
    {
        $file = BASE_PATH . "/lang/{$locale}/{$group}.php";
        return self::$files[$locale][$group] ??= is_file($file) ? require $file : [];
    }
}
