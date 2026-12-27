<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class OrderRepository
{
    public const STATUSES = ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];
    public const SORTS = [
        'newest' => 'o.id DESC',
        'oldest' => 'o.id ASC',
        'total_desc' => 'o.total DESC, o.id DESC',
        'total_asc' => 'o.total ASC, o.id DESC',
    ];

    public static function forUser(int $userId, int $page, int $perPage): array
    {
        return [
            'total' => (int) Database::value('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$userId]),
            'items' => self::withSummary(Database::all(
                'SELECT id, code, status, total, created_at FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT ? OFFSET ?',
                [$userId, $perPage, ($page - 1) * $perPage],
            )),
        ];
    }

    /** Luôn lọc theo chủ đơn: mã đơn của người khác cho kết quả rỗng (chống IDOR). */
    public static function findForUser(string $code, int $userId): ?array
    {
        return self::withDetails(Database::one('SELECT * FROM orders WHERE code = ? AND user_id = ?', [$code, $userId]));
    }

    public static function findForStaff(string $code): ?array
    {
        return self::withDetails(Database::one(
            'SELECT o.*, u.name AS customer_name, u.email AS customer_email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.code = ?',
            [$code],
        ));
    }

    private static function withDetails(?array $order): ?array
    {
        if (!$order) {
            return null;
        }
        $order['items'] = Database::all(
            'SELECT i.*, p.slug, p.status AS product_status,
                    (SELECT path FROM product_images m WHERE m.product_id = i.product_id
                     ORDER BY (m.color_id <=> i.color_id) DESC, m.sort_order, m.id LIMIT 1) AS image
             FROM order_items i JOIN products p ON p.id = i.product_id WHERE i.order_id = ? ORDER BY i.id',
            [$order['id']],
        );
        $order['history'] = Database::all(
            'SELECT h.from_status, h.to_status, h.note, h.created_at, h.user_id, u.name AS user_name
             FROM order_status_history h JOIN users u ON u.id = h.user_id WHERE h.order_id = ? ORDER BY h.id',
            [$order['id']],
        );
        return $order;
    }

    /** Thêm tên máy đầu tiên và tổng số lượng cho danh sách đơn. */
    private static function withSummary(array $orders): array
    {
        if ($orders === []) {
            return [];
        }
        $ids = array_column($orders, 'id');
        $summary = array_column(Database::all(
            'SELECT order_id, SUM(quantity) AS quantity, MIN(product_name) AS first_name, COUNT(*) AS line_count
             FROM order_items WHERE order_id IN (' . Database::marks($ids) . ') GROUP BY order_id',
            $ids,
        ), null, 'order_id');
        foreach ($orders as &$order) {
            $order += $summary[$order['id']];
        }
        return $orders;
    }

    public static function search(array $f, string $sort, int $page, int $perPage): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($f['q'] !== '') {
            $where[] = "(o.code LIKE ? ESCAPE '!' OR o.recipient_name LIKE ? ESCAPE '!' OR o.recipient_phone LIKE ? ESCAPE '!')";
            $like = Database::like($f['q']);
            array_push($params, $like, $like, $like);
        }
        if ($f['status'] !== '') {
            $where[] = 'o.status = ?';
            $params[] = $f['status'];
        }
        if ($f['from'] !== '') {
            $where[] = 'o.created_at >= ?';
            $params[] = $f['from'];
        }
        if ($f['to'] !== '') {
            $where[] = 'o.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $f['to'];
        }
        $sql = 'FROM orders o WHERE ' . implode(' AND ', $where);
        return [
            'total' => (int) Database::value("SELECT COUNT(*) {$sql}", $params),
            'items' => self::withSummary(Database::all(
                "SELECT o.id, o.code, o.status, o.total, o.recipient_name, o.recipient_phone, o.created_at {$sql} ORDER BY "
                . (self::SORTS[$sort] ?? self::SORTS['newest']) . ' LIMIT ? OFFSET ?',
                [...$params, $perPage, ($page - 1) * $perPage],
            )),
        ];
    }

    /** @return array<string,int> đủ cả 5 trạng thái, thiếu thì bằng 0 */
    public static function countByStatus(?int $userId = null): array
    {
        $rows = $userId === null
            ? Database::all('SELECT status, COUNT(*) AS n FROM orders GROUP BY status')
            : Database::all('SELECT status, COUNT(*) AS n FROM orders WHERE user_id = ? GROUP BY status', [$userId]);
        return array_merge(array_fill_keys(self::STATUSES, 0), array_column($rows, 'n', 'status'));
    }
}
