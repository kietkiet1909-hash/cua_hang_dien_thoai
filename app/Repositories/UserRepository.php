<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class UserRepository
{
    public static function findByEmail(string $email): ?array
    {
        return Database::one('SELECT * FROM users WHERE email = ?', [mb_strtolower($email)]);
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    /** Đổi mật khẩu, khóa hoặc đổi vai trò đều làm các phiên đang mở mất hiệu lực. */
    public static function invalidateSessions(int $id): void
    {
        Database::run('UPDATE users SET session_version = session_version + 1 WHERE id = ?', [$id]);
    }

    public static function search(string $q, string $role, string $status, int $page, int $perPage): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $where[] = "(name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!' OR phone LIKE ? ESCAPE '!')";
            $like = Database::like($q);
            array_push($params, $like, $like, $like);
        }
        foreach (['role' => $role, 'status' => $status] as $column => $value) {
            if ($value !== '') {
                $where[] = "{$column} = ?";
                $params[] = $value;
            }
        }
        $sql = 'FROM users WHERE ' . implode(' AND ', $where);
        return [
            'total' => (int) Database::value("SELECT COUNT(*) {$sql}", $params),
            'items' => Database::all(
                "SELECT id, name, email, phone, role, status, last_login_at, created_at {$sql} ORDER BY id DESC LIMIT ? OFFSET ?",
                [...$params, $perPage, ($page - 1) * $perPage],
            ),
        ];
    }
}
