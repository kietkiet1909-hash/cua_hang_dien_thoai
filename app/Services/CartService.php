<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Exceptions\BusinessException;

/** Giỏ của khách vãng lai nằm trong phiên; của tài khoản nằm trong bảng cart_items. */
final class CartService
{
    private const MAX_LINES = 30;

    /** @return array<int,int> variant_id => số lượng */
    public static function quantities(): array
    {
        $userId = Auth::id();
        if ($userId === null) {
            return Session::get('cart', []);
        }
        return array_column(
            Database::all('SELECT variant_id, quantity FROM cart_items WHERE user_id = ? ORDER BY created_at, variant_id', [$userId]),
            'quantity',
            'variant_id',
        );
    }

    public static function count(): int
    {
        return array_sum(self::quantities());
    }

    /** @return array{lines:list<array>,total:int,count:int,ok:bool} ok = mọi dòng đều đặt được */
    public static function details(): array
    {
        $quantities = self::quantities();
        $lines = [];
        $total = $count = 0;
        $ok = $quantities !== [];
        foreach (self::variants(array_keys($quantities)) as $variant) {
            $quantity = $quantities[$variant['id']];
            $problem = match (true) {
                !$variant['available'] => 'unavailable',
                $variant['stock'] === 0 => 'out',
                $quantity > $variant['stock'] => 'exceeds',
                default => null,
            };
            $ok = $ok && $problem === null;
            $lines[] = $variant + [
                'quantity' => $quantity,
                'line_total' => $variant['price'] * $quantity,
                'problem' => $problem,
            ];
            $total += $variant['price'] * $quantity;
            $count += $quantity;
        }
        return ['lines' => $lines, 'total' => $total, 'count' => $count, 'ok' => $ok];
    }

    public static function add(int $variantId, int $quantity): void
    {
        if ($quantity < 1) {
            throw new BusinessException('messages.quantity_invalid', status: 422);
        }
        $current = self::quantities();
        if (!isset($current[$variantId]) && count($current) >= self::MAX_LINES) {
            throw new BusinessException('messages.cart_full', ['n' => self::MAX_LINES]);
        }
        self::set($variantId, ($current[$variantId] ?? 0) + min($quantity, 100_000));
    }

    /** Đặt số lượng tuyệt đối, không cho vượt tồn. */
    public static function set(int $variantId, int $quantity): void
    {
        $variant = self::variants([$variantId])[0] ?? null;
        if (!$variant || !$variant['available']) {
            throw new BusinessException('messages.variant_unavailable');
        }
        if ($quantity < 1) {
            throw new BusinessException('messages.quantity_invalid', status: 422);
        }
        if ($variant['stock'] === 0) {
            throw new BusinessException('messages.out_of_stock', ['name' => $variant['name']]);
        }
        if ($quantity > $variant['stock']) {
            throw new BusinessException('messages.stock_limit', ['name' => $variant['name'], 'n' => $variant['stock']]);
        }
        self::write($variantId, $quantity);
    }

    public static function remove(int $variantId): void
    {
        $userId = Auth::id();
        if ($userId !== null) {
            Database::run('DELETE FROM cart_items WHERE user_id = ? AND variant_id = ?', [$userId, $variantId]);
            return;
        }
        $cart = Session::get('cart', []);
        unset($cart[$variantId]);
        Session::set('cart', $cart);
    }

    /** Gộp giỏ vãng lai vào tài khoản ngay sau khi đăng nhập; số lượng không vượt tồn. */
    public static function mergeGuest(array $guest): void
    {
        $current = self::quantities();
        foreach (self::variants(array_keys($guest)) as $variant) {
            $id = $variant['id'];
            $quantity = min($variant['stock'], ($current[$id] ?? 0) + $guest[$id]);
            if ($variant['available'] && $quantity > 0) {
                self::write($id, $quantity);
            }
        }
    }

    private static function write(int $variantId, int $quantity): void
    {
        $userId = Auth::id();
        if ($userId !== null) {
            Database::run(
                'INSERT INTO cart_items (user_id, variant_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)',
                [$userId, $variantId, $quantity],
            );
            return;
        }
        Session::set('cart', [$variantId => $quantity] + Session::get('cart', []));
    }

    private static function variants(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $rows = Database::all(
            "SELECT v.id, v.product_id, v.color_id, v.storage_gb, v.price, v.stock, p.name, p.slug,
                    (v.status = 'active' AND p.status = 'active') AS available,
                    (SELECT path FROM product_images m WHERE m.product_id = p.id
                     ORDER BY (m.color_id <=> v.color_id) DESC, m.sort_order, m.id LIMIT 1) AS image
             FROM product_variants v JOIN products p ON p.id = v.product_id
             WHERE v.id IN (" . Database::marks($ids) . ') ORDER BY p.name, v.id',
            $ids,
        );
        return array_map(static fn($row) => ['available' => (bool) $row['available']] + $row, $rows);
    }
}
