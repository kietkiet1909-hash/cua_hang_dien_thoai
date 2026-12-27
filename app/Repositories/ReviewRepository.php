<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class ReviewRepository
{
    public static function forProduct(int $productId, int $page, int $perPage): array
    {
        return Database::all(
            "SELECT r.id, r.rating, r.comment, r.created_at, u.name FROM reviews r JOIN users u ON u.id = r.user_id
             WHERE r.product_id = ? AND r.status = 'visible' ORDER BY r.id DESC LIMIT ? OFFSET ?",
            [$productId, $perPage, ($page - 1) * $perPage],
        );
    }

    public static function byUser(int $productId, int $userId): ?array
    {
        return Database::one('SELECT id, rating, comment, status FROM reviews WHERE product_id = ? AND user_id = ?', [$productId, $userId]);
    }

    /** Điều kiện đánh giá: có đơn đã hoàn thành chứa chính sản phẩm này. */
    public static function canReview(int $productId, int $userId): bool
    {
        return (bool) Database::value(
            "SELECT 1 FROM orders o JOIN order_items i ON i.order_id = o.id
             WHERE o.user_id = ? AND o.status = 'completed' AND i.product_id = ? LIMIT 1",
            [$userId, $productId],
        );
    }

    /** Sửa đánh giá không làm đánh giá đã bị ẩn hiện trở lại. */
    public static function save(int $productId, int $userId, int $rating, string $comment): void
    {
        Database::run(
            'INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)',
            [$productId, $userId, $rating, $comment],
        );
    }

    public static function search(string $q, string $status, int $rating, int $page, int $perPage): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $where[] = "(p.name LIKE ? ESCAPE '!' OR u.name LIKE ? ESCAPE '!' OR r.comment LIKE ? ESCAPE '!')";
            $like = Database::like($q);
            array_push($params, $like, $like, $like);
        }
        if ($status !== '') {
            $where[] = 'r.status = ?';
            $params[] = $status;
        }
        if ($rating >= 1 && $rating <= 5) {
            $where[] = 'r.rating = ?';
            $params[] = $rating;
        }
        $sql = 'FROM reviews r JOIN products p ON p.id = r.product_id JOIN users u ON u.id = r.user_id WHERE ' . implode(' AND ', $where);
        return [
            'total' => (int) Database::value("SELECT COUNT(*) {$sql}", $params),
            'items' => Database::all(
                "SELECT r.id, r.rating, r.comment, r.status, r.created_at, p.name AS product_name, p.slug, u.name AS user_name
                 {$sql} ORDER BY r.id DESC LIMIT ? OFFSET ?",
                [...$params, $perPage, ($page - 1) * $perPage],
            ),
        ];
    }
}
