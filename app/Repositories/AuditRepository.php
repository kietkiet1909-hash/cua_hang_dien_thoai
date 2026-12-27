<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\App;
use App\Core\Auth;
use App\Core\Database;

final class AuditRepository
{
    public static function log(string $action, string $entity, int|string|null $entityId, string $details = '', ?int $userId = null): void
    {
        $web = PHP_SAPI !== 'cli';
        Database::insert('audit_logs', [
            'user_id' => $userId ?? ($web ? Auth::id() : null),
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId === null ? null : (string) $entityId,
            'details' => $details === '' ? null : mb_substr($details, 0, 500),
            'ip' => $web ? App::request()->ip() : null,
        ]);
    }

    public static function search(string $q, int $page, int $perPage): array
    {
        $where = '1 = 1';
        $params = [];
        if ($q !== '') {
            $where = "(a.action LIKE ? ESCAPE '!' OR a.details LIKE ? ESCAPE '!' OR u.name LIKE ? ESCAPE '!')";
            $params = array_fill(0, 3, Database::like($q));
        }
        $sql = "FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE {$where}";
        return [
            'total' => (int) Database::value("SELECT COUNT(*) {$sql}", $params),
            'items' => Database::all(
                "SELECT a.action, a.entity, a.entity_id, a.details, a.ip, a.created_at, u.name AS user_name {$sql} ORDER BY a.id DESC LIMIT ? OFFSET ?",
                [...$params, $perPage, ($page - 1) * $perPage],
            ),
        ];
    }
}
