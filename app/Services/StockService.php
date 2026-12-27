<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Exceptions\BusinessException;
use App\Exceptions\HttpException;
use App\Repositories\AuditRepository;

final class StockService
{
    /**
     * Nhập thêm (delta > 0) hoặc giảm (delta < 0). Dùng số chênh lệch thay vì số tuyệt đối
     * để không ghi đè lượng vừa bán trong lúc nhân viên đang nhập.
     */
    public static function adjust(int $variantId, int $delta, string $note, int $userId): int
    {
        return Database::transaction(static function () use ($variantId, $delta, $note, $userId): int {
            $variant = Database::one('SELECT id, sku, stock FROM product_variants WHERE id = ? FOR UPDATE', [$variantId]);
            if (!$variant) {
                throw new HttpException(404);
            }
            if ($delta === 0) {
                throw new BusinessException('messages.delta_zero', status: 422);
            }
            if ($variant['stock'] + $delta < 0) {
                throw new BusinessException('messages.stock_negative', ['n' => $variant['stock']]);
            }
            self::apply($variantId, $variant['stock'], $delta, 'adjust', null, $userId, $note);
            AuditRepository::log('stock.adjust', 'variant', $variantId, sprintf('%s: %+d (%s)', $variant['sku'], $delta, $note), $userId);
            return $variant['stock'] + $delta;
        });
    }

    /** Ghi tồn mới và một dòng biến động. Người gọi phải đang khóa dòng phiên bản; $before là tồn vừa đọc. */
    public static function apply(int $variantId, int $before, int $delta, string $reason, ?int $orderId, ?int $userId, string $note = ''): void
    {
        $updated = Database::run(
            'UPDATE product_variants SET stock = stock + ? WHERE id = ? AND CAST(stock AS SIGNED) + ? >= 0',
            [$delta, $variantId, $delta],
        )->rowCount();
        if ($updated !== 1) {
            throw new \LogicException("Stock update rejected for variant {$variantId}");
        }
        Database::insert('stock_movements', [
            'variant_id' => $variantId,
            'delta' => $delta,
            'stock_after' => $before + $delta,
            'reason' => $reason,
            'order_id' => $orderId,
            'user_id' => $userId,
            'note' => $note === '' ? null : $note,
        ]);
    }
}
