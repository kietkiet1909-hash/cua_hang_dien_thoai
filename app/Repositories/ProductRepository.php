<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Lang;

/** Truy vấn sản phẩm phía cửa hàng: chỉ thấy sản phẩm và phiên bản đang bán. */
final class ProductRepository
{
    public const SORTS = [
        'newest' => 'p.released_at DESC, p.id DESC',
        'price_asc' => 'v.price_from ASC, p.id DESC',
        'price_desc' => 'v.price_from DESC, p.id DESC',
    ];

    /**
     * @param array{q?:string,brands?:list<string>,rams?:list<int>,storages?:list<int>,price_min?:int,price_max?:int,in_stock?:bool} $f
     * @return array{items:list<array>,total:int}
     */
    public static function search(array $f, string $sort, int $page, int $perPage): array
    {
        // Giá, dung lượng và tồn kho phải cùng đúng trên một phiên bản, nên lọc trong bảng con.
        $variant = ["status = 'active'"];
        $vp = [];
        if (!empty($f['storages'])) {
            $variant[] = 'storage_gb IN (' . Database::marks($f['storages']) . ')';
            array_push($vp, ...$f['storages']);
        }
        if (!empty($f['price_min'])) {
            $variant[] = 'price >= ?';
            $vp[] = $f['price_min'];
        }
        if (!empty($f['price_max'])) {
            $variant[] = 'price <= ?';
            $vp[] = $f['price_max'];
        }
        if (!empty($f['in_stock'])) {
            $variant[] = 'stock > 0';
        }

        $where = ["p.status = 'active'"];
        $pp = [];
        foreach (self::terms($f['q'] ?? '') as $term) {
            $where[] = "(p.name LIKE ? ESCAPE '!' OR b.name LIKE ? ESCAPE '!')";
            array_push($pp, Database::like($term), Database::like($term));
        }
        if (!empty($f['brands'])) {
            $where[] = 'b.slug IN (' . Database::marks($f['brands']) . ')';
            array_push($pp, ...$f['brands']);
        }
        if (!empty($f['rams'])) {
            $where[] = 'p.ram_gb IN (' . Database::marks($f['rams']) . ')';
            array_push($pp, ...$f['rams']);
        }

        $from = 'FROM products p
            JOIN brands b ON b.id = p.brand_id
            JOIN (SELECT product_id, MIN(price) AS price_from, SUM(stock) AS stock_total
                  FROM product_variants WHERE ' . implode(' AND ', $variant) . '
                  GROUP BY product_id) v ON v.product_id = p.id
            WHERE ' . implode(' AND ', $where);
        $params = [...$vp, ...$pp];

        $total = (int) Database::value("SELECT COUNT(*) {$from}", $params);
        $items = $total === 0 ? [] : Database::all(
            'SELECT p.id, p.name, p.slug, p.ram_gb, p.screen_inches, b.name AS brand, v.price_from, v.stock_total '
            . "{$from} ORDER BY " . (self::SORTS[$sort] ?? self::SORTS['newest']) . ' LIMIT ? OFFSET ?',
            [...$params, $perPage, ($page - 1) * $perPage],
        );
        return ['items' => self::decorate($items), 'total' => $total];
    }

    /** @return list<string> */
    private static function terms(string $q): array
    {
        return array_slice(preg_split('/\s+/u', mb_substr($q, 0, 80), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 6);
    }

    /** Thêm ảnh đại diện, màu và điểm đánh giá bằng một truy vấn cho mỗi loại (tránh N+1). */
    private static function decorate(array $items): array
    {
        if ($items === []) {
            return [];
        }
        $ids = array_column($items, 'id');
        $marks = Database::marks($ids);
        $images = $colors = [];
        foreach (Database::all("SELECT product_id, path FROM product_images WHERE product_id IN ({$marks}) ORDER BY sort_order, id", $ids) as $row) {
            $images[$row['product_id']] ??= $row['path'];
        }
        foreach (Database::all("SELECT DISTINCT product_id, color_id FROM product_variants WHERE status = 'active' AND product_id IN ({$marks}) ORDER BY color_id", $ids) as $row) {
            $colors[$row['product_id']][] = ColorRepository::map()[$row['color_id']];
        }
        $ratings = self::ratings($ids);
        foreach ($items as &$item) {
            $item['image'] = $images[$item['id']] ?? null;
            $item['colors'] = $colors[$item['id']] ?? [];
            $item['stock_total'] = (int) $item['stock_total'];
            $item += $ratings[$item['id']] ?? ['rating' => null, 'rating_count' => 0];
        }
        return $items;
    }

    /** @return array<int,array{rating:float,rating_count:int}> */
    private static function ratings(array $ids): array
    {
        $out = [];
        foreach (Database::all(
            "SELECT product_id, AVG(rating) AS rating, COUNT(*) AS n FROM reviews
             WHERE status = 'visible' AND product_id IN (" . Database::marks($ids) . ') GROUP BY product_id',
            $ids,
        ) as $row) {
            $out[$row['product_id']] = ['rating' => round((float) $row['rating'], 1), 'rating_count' => $row['n']];
        }
        return $out;
    }

    /** Lấy thẻ sản phẩm theo danh sách ID, giữ đúng thứ tự ID truyền vào. */
    public static function cards(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $rows = Database::all(
            "SELECT p.id, p.name, p.slug, p.ram_gb, p.screen_inches, b.name AS brand,
                    MIN(v.price) AS price_from, SUM(v.stock) AS stock_total
             FROM products p JOIN brands b ON b.id = p.brand_id
             JOIN product_variants v ON v.product_id = p.id AND v.status = 'active'
             WHERE p.status = 'active' AND p.id IN (" . Database::marks($ids) . ')
             GROUP BY p.id, p.name, p.slug, p.ram_gb, p.screen_inches, b.name',
            $ids,
        );
        $byId = array_column(self::decorate($rows), null, 'id');
        return array_values(array_filter(array_map(static fn($id) => $byId[$id] ?? null, $ids)));
    }

    /** Bán chạy = nhiều máy nhất trong các đơn đã hoàn thành. */
    public static function bestSellers(int $limit): array
    {
        return self::cards(array_column(Database::all(
            "SELECT i.product_id FROM order_items i
             JOIN orders o ON o.id = i.order_id AND o.status = 'completed'
             JOIN products p ON p.id = i.product_id AND p.status = 'active'
             GROUP BY i.product_id ORDER BY SUM(i.quantity) DESC, i.product_id DESC LIMIT ?",
            [$limit],
        ), 'product_id'));
    }

    public static function suggest(string $q, int $limit = 6): array
    {
        return self::terms($q) ? self::search(['q' => $q], 'newest', 1, $limit)['items'] : [];
    }

    public static function findActive(string $slug): ?array
    {
        $product = Database::one(
            "SELECT p.*, b.name AS brand, b.slug AS brand_slug FROM products p JOIN brands b ON b.id = p.brand_id
             WHERE p.slug = ? AND p.status = 'active'",
            [$slug],
        );
        if (!$product) {
            return null;
        }
        $id = $product['id'];
        $product['variants'] = self::variants([$id])[$id] ?? [];
        if ($product['variants'] === []) {
            return null;
        }
        $product['images'] = Database::all('SELECT id, color_id, path FROM product_images WHERE product_id = ? ORDER BY sort_order, id', [$id]);
        $product['description'] = (string) Database::value(
            "SELECT description FROM product_translations WHERE product_id = ? AND locale IN (?, 'vi') ORDER BY locale = ? DESC LIMIT 1",
            [$id, Lang::locale(), Lang::locale()],
        );
        return $product + (self::ratings([$id])[$id] ?? ['rating' => null, 'rating_count' => 0]);
    }

    /** @return array<int,list<array>> phiên bản đang bán, nhóm theo sản phẩm */
    private static function variants(array $productIds): array
    {
        $out = [];
        foreach (Database::all(
            "SELECT id, product_id, color_id, storage_gb, sku, price, stock FROM product_variants
             WHERE status = 'active' AND product_id IN (" . Database::marks($productIds) . ')
             ORDER BY storage_gb, color_id, id',
            $productIds,
        ) as $row) {
            $row['color'] = ColorRepository::map()[$row['color_id']];
            $out[$row['product_id']][] = $row;
        }
        return $out;
    }

    /** Dữ liệu đầy đủ cho bảng so sánh, đúng thứ tự khách đã chọn. */
    public static function compare(array $ids): array
    {
        $cards = self::cards($ids);
        if ($cards === []) {
            return [];
        }
        $found = array_column($cards, 'id');
        $specs = array_column(Database::all('SELECT * FROM products WHERE id IN (' . Database::marks($found) . ')', $found), null, 'id');
        $variants = self::variants($found);
        foreach ($cards as &$card) {
            $card += $specs[$card['id']];
            $card['variants'] = $variants[$card['id']];
        }
        return $cards;
    }

    /** Giá trị có thật để dựng bộ lọc. */
    public static function facets(): array
    {
        $active = "FROM products p JOIN brands b ON b.id = p.brand_id
                   JOIN product_variants v ON v.product_id = p.id AND v.status = 'active' WHERE p.status = 'active'";
        return [
            'brands' => Database::all("SELECT b.name, b.slug, COUNT(DISTINCT p.id) AS n {$active} GROUP BY b.id, b.name, b.slug ORDER BY b.name"),
            'rams' => array_column(Database::all("SELECT DISTINCT p.ram_gb {$active} ORDER BY p.ram_gb"), 'ram_gb'),
            'storages' => array_column(Database::all("SELECT DISTINCT v.storage_gb {$active} ORDER BY v.storage_gb"), 'storage_gb'),
        ];
    }

    public static function sitemap(): array
    {
        return Database::all(
            "SELECT p.slug, p.updated_at FROM products p WHERE p.status = 'active'
             AND EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id = p.id AND v.status = 'active') ORDER BY p.id",
        );
    }
}
