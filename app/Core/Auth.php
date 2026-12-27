<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    /** Đọc lại tài khoản ở mỗi request: khóa, đổi vai trò, đổi mật khẩu có hiệu lực ngay. */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        $id = Session::get('user_id');
        if (!is_int($id)) {
            return null;
        }
        $user = Database::one(
            'SELECT id, name, email, phone, address, role, status, locale, session_version FROM users WHERE id = ?',
            [$id],
        );
        if (!$user || $user['status'] !== 'active' || $user['session_version'] !== Session::get('session_version')) {
            Session::reset();
            return null;
        }
        return self::$user = $user;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function can(string $permission): bool
    {
        $user = self::user();
        return $user !== null && self::roleCan($user['role'], $permission);
    }

    public static function roleCan(string $role, string $permission): bool
    {
        return in_array($permission, Config::get("permissions.{$role}", []), true);
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        Session::set('session_version', (int) $user['session_version']);
        self::refresh();
    }

    public static function logout(): void
    {
        Session::reset();
        self::refresh();
    }

    public static function refresh(): void
    {
        self::$loaded = false;
        self::$user = null;
    }
}
