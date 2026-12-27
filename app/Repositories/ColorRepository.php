<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Lang;

final class ColorRepository
{
    private static array $cache = [];

    /** Bảng màu rất nhỏ nên đọc một lần mỗi request. @return array<int,array{id:int,hex:string,name:string}> */
    public static function map(): array
    {
        return self::$cache[Lang::locale()] ??= array_column(Database::all(
            "SELECT c.id, c.hex, COALESCE(t.name, v.name, c.hex) AS name
             FROM colors c
             LEFT JOIN color_translations t ON t.color_id = c.id AND t.locale = ?
             LEFT JOIN color_translations v ON v.color_id = c.id AND v.locale = 'vi'
             ORDER BY name",
            [Lang::locale()],
        ), null, 'id');
    }

    public static function name(int $id): string
    {
        return self::map()[$id]['name'] ?? '';
    }

    /** Dùng cho trang quản trị: kèm tên ở mọi ngôn ngữ và số nơi đang dùng. */
    public static function allWithNames(): array
    {
        $colors = array_column(Database::all(
            'SELECT c.id, c.hex, (SELECT COUNT(*) FROM product_variants v WHERE v.color_id = c.id) AS used
             FROM colors c ORDER BY c.id',
        ), null, 'id');
        foreach (Database::all('SELECT color_id, locale, name FROM color_translations') as $row) {
            $colors[$row['color_id']]['names'][$row['locale']] = $row['name'];
        }
        return $colors;
    }

    /** @param array<string,string> $names ngôn ngữ => tên màu */
    public static function save(?int $id, string $hex, array $names): int
    {
        return Database::transaction(static function () use ($id, $hex, $names): int {
            if ($id) {
                Database::update('colors', $id, ['hex' => $hex]);
                Database::run('DELETE FROM color_translations WHERE color_id = ?', [$id]);
            } else {
                $id = Database::insert('colors', ['hex' => $hex]);
            }
            foreach ($names as $locale => $name) {
                Database::insert('color_translations', ['color_id' => $id, 'locale' => $locale, 'name' => $name]);
            }
            self::$cache = [];
            return $id;
        });
    }
}
