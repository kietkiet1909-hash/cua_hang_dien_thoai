<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/** Dữ liệu sản phẩm cho trang quản trị: thấy cả sản phẩm và phiên bản đã ngừng bán. */
final class CatalogRepository
{
    public const SORTS = [
        'newest' => 'p.id DESC',
        'name' => 'p.name ASC',
        'stock_asc' => 'stock_total ASC, p.id DESC',
    ];

    public static function search(string $q, int $brandId, string $status, string $sort, int $page, int $perPage): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $where[] = "(p.name LIKE ? ESCAPE '!' OR p.slug LIKE ? ESCAPE '!')";
            array_push($params, Database::like($q), Database::like($q));
        }
        if ($brandId > 0) {
            $where[] = 'p.brand_id = ?';
            $params[] = $brandId;
        }
        if ($status !== '') {
            $where[] = 'p.status = ?';
            $params[] = $status;
        }
        $cond = implode(' AND ', $where);
        return [
            'total' => (int) Database::value("SELECT COUNT(*) FROM products p WHERE {$cond}", $params),
            'items' => Database::all(
                "SELECT p.id, p.name, p.slug, p.status, b.name AS brand,
                    (SELECT path FROM product_images m WHERE m.product_id = p.id ORDER BY m.sort_order, m.id LIMIT 1) AS image,
                    (SELECT COUNT(*) FROM product_variants v WHERE v.product_id = p.id) AS variant_count,
                    (SELECT COALESCE(SUM(v.stock), 0) FROM product_variants v WHERE v.product_id = p.id) AS stock_total,
                    (SELECT MIN(v.price) FROM product_variants v WHERE v.product_id = p.id) AS price_from
                 FROM products p JOIN brands b ON b.id = p.brand_id WHERE {$cond}
                 ORDER BY " . (self::SORTS[$sort] ?? self::SORTS['newest']) . ' LIMIT ? OFFSET ?',
                [...$params, $perPage, ($page - 1) * $perPage],
            ),
        ];
    }

    public static function find(int $id): ?array
    {
        $product = Database::one('SELECT * FROM products WHERE id = ?', [$id]);
        if (!$product) {
            return null;
        }
        $product['descriptions'] = array_column(
            Database::all('SELECT locale, description FROM product_translations WHERE product_id = ?', [$id]),
            'description',
            'locale',
        );
        $product['variants'] = Database::all('SELECT * FROM product_variants WHERE product_id = ? ORDER BY storage_gb, id', [$id]);
        $product['images'] = Database::all('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, id', [$id]);
        return $product;
    }

    /** @param array<string,string> $descriptions ngôn ngữ => mô tả (đã bỏ mục trống) */
    public static function save(?int $id, array $data, array $descriptions): int
    {
        return Database::transaction(static function () use ($id, $data, $descriptions): int {
            if ($id) {
                Database::update('products', $id, $data);
                Database::run('DELETE FROM product_translations WHERE product_id = ?', [$id]);
            } else {
                $id = Database::insert('products', $data);
            }
            foreach ($descriptions as $locale => $text) {
                Database::insert('product_translations', ['product_id' => $id, 'locale' => $locale, 'description' => $text]);
            }
            return $id;
        });
    }

    public static function brands(): array
    {
        return Database::all('SELECT b.id, b.name, b.slug, (SELECT COUNT(*) FROM products p WHERE p.brand_id = b.id) AS used FROM brands b ORDER BY b.name');
    }
}
