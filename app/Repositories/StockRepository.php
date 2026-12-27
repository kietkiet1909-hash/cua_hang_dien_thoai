<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Config;
use App\Core\Database;

final class StockRepository
{
    private const SELECT = 'SELECT v.id, v.sku, v.color_id, v.storage_gb, v.price, v.stock, v.status,
        p.id AS product_id, p.name AS product_name, p.status AS product_status, b.name AS brand';
    private const FROM = ' FROM product_variants v JOIN products p ON p.id = v.product_id JOIN brands b ON b.id = p.brand_id ';

    public static function search(string $q, string $level, int $page, int $perPage): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $where[] = "(p.name LIKE ? ESCAPE '!' OR v.sku LIKE ? ESCAPE '!' OR b.name LIKE ? ESCAPE '!')";
            $like = Database::like($q);
            array_push($params, $like, $like, $like);
        }
        if ($level === 'low') {
            $where[] = "v.stock <= ? AND v.status = 'active' AND p.status = 'active'";
            $params[] = Config::get('app.low_stock_threshold');
        } elseif ($level === 'out') {
            $where[] = 'v.stock = 0';
        }
        $sql = self::FROM . 'WHERE ' . implode(' AND ', $where);
        return [
            'total' => (int) Database::value("SELECT COUNT(*) {$sql}", $params),
            'items' => Database::all(self::SELECT . $sql . ' ORDER BY v.stock, p.name, v.id LIMIT ? OFFSET ?', [...$params, $perPage, ($page - 1) * $perPage]),
        ];
    }

    /** Sắp hết hàng = phiên bản đang bán có tồn không quá ngưỡng cấu hình. */
    public static function low(int $limit): array
    {
        return self::search('', 'low', 1, $limit);
    }

    public static function find(int $id): ?array
    {
        return Database::one(self::SELECT . self::FROM . 'WHERE v.id = ?', [$id]);
    }

    public static function movements(int $variantId, int $page, int $perPage): array
    {
        return [
            'total' => (int) Database::value('SELECT COUNT(*) FROM stock_movements WHERE variant_id = ?', [$variantId]),
            'items' => Database::all(
                'SELECT m.delta, m.stock_after, m.reason, m.note, m.created_at, o.code AS order_code, u.name AS user_name
                 FROM stock_movements m LEFT JOIN orders o ON o.id = m.order_id LEFT JOIN users u ON u.id = m.user_id
                 WHERE m.variant_id = ? ORDER BY m.id DESC LIMIT ? OFFSET ?',
                [$variantId, $perPage, ($page - 1) * $perPage],
            ),
        ];
    }
}
