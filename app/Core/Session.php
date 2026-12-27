<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(Request $request): void
    {
        $idle = Config::get('security.session_idle_minutes') * 60;
        session_save_path(BASE_PATH . '/storage/sessions');
        ini_set('session.gc_maxlifetime', (string) $idle);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '200');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('phonestore_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => $request->basePath . '/',
            'secure' => $request->isHttps() || str_starts_with(Config::get('app.url'), 'https://'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        if (isset($_SESSION['_active_at']) && time() - $_SESSION['_active_at'] > $idle) {
            self::reset();
        }
        $_SESSION['_active_at'] = time();
        // Dữ liệu flash chỉ sống đến hết request kế tiếp.
        $_SESSION['_flash_now'] = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function pull(string $key, mixed $default = null): mixed
    {
        $value = self::get($key, $default);
        self::forget($key);
        return $value;
    }

    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }

    public static function flashed(string $key, mixed $default = null): mixed
    {
        return $_SESSION['_flash_now'][$key] ?? $default;
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
        self::forget('_csrf');
    }

    /** Xóa toàn bộ dữ liệu phiên và cấp ID mới, giữ lại ngôn ngữ đang chọn. */
    public static function reset(): void
    {
        $locale = $_SESSION['locale'] ?? null;
        $_SESSION = [];
        session_regenerate_id(true);
        if ($locale !== null) {
            $_SESSION['locale'] = $locale;
        }
    }

    public static function csrfToken(): string
    {
        return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));
    }
}
