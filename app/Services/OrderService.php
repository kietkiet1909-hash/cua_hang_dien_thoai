<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Exceptions\BusinessException;
use App\Exceptions\HttpException;
use App\Repositories\AuditRepository;

final class OrderService
{
    /** Luồng trạng thái hợp lệ. Hủy luôn hoàn kho. */
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['shipping', 'cancelled'],
        'shipping' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    /**
     * Tạo đơn từ giỏ hàng của tài khoản. Tất cả nằm trong một transaction:
     * hoặc có đủ đơn + trừ kho + xóa giỏ, hoặc không có gì.
     *
     * @param array{recipient_name:string,recipient_phone:string,recipient_address:string,note:string} $recipient
     */
    public static function place(int $userId, array $recipient, string $key, int $expectedTotal): string
    {
        return Database::transaction(static function () use ($userId, $recipient, $key, $expectedTotal): string {
            // Khóa tài khoản để hai lần bấm "Đặt hàng" của cùng một người chạy lần lượt.
            Database::one('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
            $existing = Database::value('SELECT code FROM orders WHERE user_id = ? AND idempotency_key = ?', [$userId, $key]);
            if ($existing !== null) {
                return $existing;
            }

            $cart = array_column(Database::all('SELECT variant_id, quantity FROM cart_items WHERE user_id = ?', [$userId]), 'quantity', 'variant_id');
            if ($cart === []) {
                throw new BusinessException('messages.cart_empty', redirect: '/cart');
            }

            // Khóa phiên bản theo thứ tự ID để các đơn đồng thời không chờ vòng tròn.
            $ids = array_keys($cart);
            sort($ids);
            $variants = Database::all(
                'SELECT id, product_id, color_id, storage_gb, sku, price, stock, status FROM product_variants
                 WHERE id IN (' . Database::marks($ids) . ') ORDER BY id FOR UPDATE',
                $ids,
            );
            $productIds = array_values(array_unique(array_column($variants, 'product_id')));
            $products = array_column(Database::all(
                'SELECT id, name, status FROM products WHERE id IN (' . Database::marks($productIds) . ')',
                $productIds,
            ), null, 'id');

            $total = 0;
            foreach ($variants as $variant) {
                $product = $products[$variant['product_id']];
                if ($variant['status'] !== 'active' || $product['status'] !== 'active') {
                    throw new BusinessException('messages.item_unavailable', ['name' => $product['name']], redirect: '/cart');
                }
                if ($cart[$variant['id']] > $variant['stock']) {
                    throw new BusinessException(
                        $variant['stock'] === 0 ? 'messages.out_of_stock' : 'messages.stock_limit',
                        ['name' => $product['name'], 'n' => $variant['stock']],
                        redirect: '/cart',
                    );
                }
                $total += $variant['price'] * $cart[$variant['id']];
            }
            if ($total !== $expectedTotal) {
                throw new BusinessException('messages.price_changed', ['total' => money($total)], redirect: '/checkout');
            }

            $code = self::newCode();
            $orderId = Database::insert('orders', [
                'code' => $code,
                'user_id' => $userId,
                'recipient_name' => $recipient['recipient_name'],
                'recipient_phone' => $recipient['recipient_phone'],
                'recipient_address' => $recipient['recipient_address'],
                'note' => $recipient['note'] === '' ? null : $recipient['note'],
                'total' => $total,
                'idempotency_key' => $key,
            ]);
            foreach ($variants as $variant) {
                $quantity = $cart[$variant['id']];
                Database::insert('order_items', [
                    'order_id' => $orderId,
                    'product_id' => $variant['product_id'],
                    'variant_id' => $variant['id'],
                    'color_id' => $variant['color_id'],
                    'product_name' => $products[$variant['product_id']]['name'],
                    'sku' => $variant['sku'],
                    'storage_gb' => $variant['storage_gb'],
                    'unit_price' => $variant['price'],
                    'quantity' => $quantity,
                ]);
                StockService::apply($variant['id'], $variant['stock'], -$quantity, 'order', $orderId, $userId);
            }
            Database::insert('order_status_history', ['order_id' => $orderId, 'to_status' => 'pending', 'user_id' => $userId]);
            Database::run('DELETE FROM cart_items WHERE user_id = ?', [$userId]);
            return $code;
        });
    }

    /** Khách chỉ hủy được đơn của mình và khi đơn còn "Chờ xác nhận". */
    public static function cancelByCustomer(string $code, int $userId, string $reason): void
    {
        Database::transaction(static function () use ($code, $userId, $reason): void {
            $order = Database::one('SELECT id, status FROM orders WHERE code = ? AND user_id = ? FOR UPDATE', [$code, $userId]);
            if (!$order) {
                throw new HttpException(404);
            }
            if ($order['status'] !== 'pending') {
                throw new BusinessException('messages.cancel_not_allowed');
            }
            self::transition($order, 'cancelled', $userId, $reason);
        });
    }

    /** $from là trạng thái nhân viên đang nhìn thấy; nếu đơn đã đổi thì không ghi đè. */
    public static function changeStatus(string $code, string $from, string $to, int $userId, string $note): void
    {
        Database::transaction(static function () use ($code, $from, $to, $userId, $note): void {
            $order = Database::one('SELECT id, status FROM orders WHERE code = ? FOR UPDATE', [$code]);
            if (!$order) {
                throw new HttpException(404);
            }
            if ($order['status'] !== $from) {
                throw new BusinessException('messages.order_changed');
            }
            if (!in_array($to, self::TRANSITIONS[$order['status']], true)) {
                throw new BusinessException('messages.transition_invalid');
            }
            if ($to === 'cancelled' && $note === '') {
                throw new BusinessException('messages.cancel_reason_required', status: 422);
            }
            self::transition($order, $to, $userId, $note);
            AuditRepository::log('order.status', 'order', $code, "{$from} → {$to}", $userId);
        });
    }

    /** Phải được gọi khi dòng đơn hàng đang bị khóa. */
    private static function transition(array $order, string $to, int $userId, string $note): void
    {
        $data = ['status' => $to];
        if ($to === 'completed' || $to === 'cancelled') {
            $data["{$to}_at"] = date('Y-m-d H:i:s');
        }
        Database::update('orders', $order['id'], $data);
        Database::insert('order_status_history', [
            'order_id' => $order['id'],
            'from_status' => $order['status'],
            'to_status' => $to,
            'user_id' => $userId,
            'note' => $note === '' ? null : $note,
        ]);
        if ($to === 'cancelled') {
            foreach (Database::all('SELECT variant_id, quantity FROM order_items WHERE order_id = ? ORDER BY variant_id', [$order['id']]) as $item) {
                $stock = Database::value('SELECT stock FROM product_variants WHERE id = ? FOR UPDATE', [$item['variant_id']]);
                StockService::apply($item['variant_id'], $stock, $item['quantity'], 'cancel', $order['id'], $userId);
            }
        }
    }

    /** Mã đơn không đoán được: ngày + 6 ký tự ngẫu nhiên, bỏ các ký tự dễ nhầm. */
    private static function newCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $code = 'PS' . date('ymd');
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, 31)];
            }
        } while (Database::value('SELECT 1 FROM orders WHERE code = ?', [$code]));
        return $code;
    }
}
