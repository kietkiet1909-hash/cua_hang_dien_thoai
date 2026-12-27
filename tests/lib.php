<?php
declare(strict_types=1);

// Công cụ kiểm thử nhỏ, không cần thư viện ngoài. Mỗi file test nạp file này rồi gọi test(...).
// Database luôn có tên phonestore_test_<tên file> và bị xóa khi chạy xong; dữ liệu thật không bị đụng tới.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$suite = strtolower(basename($_SERVER['SCRIPT_FILENAME'], 'Test.php'));
putenv("DB_DATABASE=phonestore_test_{$suite}");
putenv('APP_ENV=local');
putenv('APP_URL=http://shop.test/phonestore');
putenv('MAIL_DRIVER=' . ($mailDriver ?? 'file'));
putenv('LOW_STOCK_THRESHOLD=5');

require dirname(__DIR__) . '/bin/console.php';

use App\Core\Config;
use App\Core\Database;
use App\Services\AuthService;
use App\Services\StockService;

final class CheckFailed extends Exception
{
}

final class TestRun
{
    public static int $passed = 0;
    public static int $failed = 0;
    /** @var list<callable> */
    public static array $cleanup = [];
}

function test(string $name, callable $body): void
{
    $start = microtime(true);
    try {
        $body();
        TestRun::$passed++;
        printf("  ok    %s (%d ms)\n", $name, (microtime(true) - $start) * 1000);
    } catch (Throwable $e) {
        TestRun::$failed++;
        $frames = array_filter($e->getTrace(), static fn($f) => str_ends_with($f['file'] ?? '', 'Test.php'));
        $at = $e instanceof CheckFailed ? basename(reset($frames)['file']) . ':' . reset($frames)['line'] : basename($e->getFile()) . ':' . $e->getLine();
        printf("  FAIL  %s\n        %s: %s (%s)\n", $name, $e::class, $e->getMessage(), $at);
    }
}

function show(mixed $value): string
{
    $text = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) ?: get_debug_type($value);
    return mb_strimwidth($text, 0, 400, '…');
}

function same(mixed $expected, mixed $actual, string $what = 'giá trị'): void
{
    if ($expected !== $actual) {
        throw new CheckFailed("{$what}: cần " . show($expected) . ', nhận ' . show($actual));
    }
}

function check(bool $ok, string $what): void
{
    if (!$ok) {
        throw new CheckFailed($what);
    }
}

function throws(string $class, callable $action): Throwable
{
    try {
        $action();
    } catch (Throwable $e) {
        check($e instanceof $class, "cần {$class}, nhận " . $e::class . ': ' . $e->getMessage());
        return $e;
    }
    throw new CheckFailed("cần {$class} nhưng không có lỗi nào");
}

/** Tạo database test từ chính các file SQL được bàn giao. */
function create_database(): void
{
    $name = Config::get('database.database');
    check(str_starts_with($name, 'phonestore_test_'), 'tên database test');
    try {
        $server = Database::connect(null);
    } catch (PDOException $e) {
        fail('Không kết nối được MySQL: ' . $e->getMessage());
    }
    $server->exec("DROP DATABASE IF EXISTS `{$name}`");
    $server->exec("CREATE DATABASE `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    run_sql_file(Database::pdo(), BASE_PATH . '/database/schema.sql');
    run_sql_file(Database::pdo(), BASE_PATH . '/database/seeds/catalog.sql');
    TestRun::$cleanup[] = static fn() => $server->exec("DROP DATABASE IF EXISTS `{$name}`");
}

const TEST_PASSWORD = 'Mat-khau-test-1';

/** @return array{id:int,email:string,name:string} */
function make_user(string $role = 'customer', array $extra = []): array
{
    static $hash = null;
    $hash ??= AuthService::hash(TEST_PASSWORD);
    $user = $extra + ['name' => 'Người Dùng Thử', 'email' => bin2hex(random_bytes(6)) . '@example.test', 'role' => $role, 'password_hash' => $hash];
    return ['id' => Database::insert('users', $user)] + $user;
}

/** Sản phẩm thử với một phiên bản cho mỗi [tồn, giá]. @return array{id:int,slug:string,variants:list<int>} */
function make_product(array $variants, array $extra = []): array
{
    $slug = 'may-thu-' . bin2hex(random_bytes(4));
    $product = $extra + [
        'brand_id' => 1, 'name' => "Máy {$slug}", 'slug' => $slug, 'status' => 'active', 'released_at' => '2025-01-15',
        'screen_inches' => '6.1', 'screen_type' => 'OLED', 'chip' => 'Chip thử', 'ram_gb' => 8, 'battery_mah' => 4000,
        'rear_camera' => '50 MP', 'front_camera' => '12 MP', 'os' => 'Android', 'weight_g' => 180,
    ];
    $id = Database::insert('products', $product);
    Database::insert('product_translations', ['product_id' => $id, 'locale' => 'vi', 'description' => 'Mô tả thử']);
    $ids = [];
    foreach ($variants as $i => [$stock, $price]) {
        $ids[] = $variant = Database::insert('product_variants', [
            'product_id' => $id, 'color_id' => $i % 10 + 1, 'storage_gb' => 128, 'sku' => strtoupper($slug) . "-{$i}", 'price' => $price, 'stock' => 0,
        ]);
        if ($stock > 0) {
            StockService::apply($variant, 0, $stock, 'initial', null, null);
        }
    }
    return ['id' => $id, 'slug' => $product['slug'], 'variants' => $ids];
}

function stock_of(int $variantId): int
{
    return Database::value('SELECT stock FROM product_variants WHERE id = ?', [$variantId]);
}

/** Bất biến của cả hệ thống: tồn kho = tổng biến động, và tổng tiền đơn = tổng các dòng. */
function check_ledger(): void
{
    same([], Database::all('SELECT v.id, v.stock, COALESCE(SUM(m.delta), 0) AS ledger FROM product_variants v
        LEFT JOIN stock_movements m ON m.variant_id = v.id GROUP BY v.id, v.stock HAVING v.stock <> ledger'), 'tồn kho lệch sổ');
    same([], Database::all('SELECT o.code FROM orders o JOIN order_items i ON i.order_id = o.id
        GROUP BY o.id, o.code, o.total HAVING o.total <> SUM(i.unit_price * i.quantity)'), 'tổng tiền lệch');
}

register_shutdown_function(static function (): void {
    foreach (array_reverse(TestRun::$cleanup) as $task) {
        try {
            $task();
        } catch (Throwable $e) {
            echo '  (dọn dẹp) ' . $e->getMessage() . "\n";
        }
    }
    printf("  -- %d đạt, %d lỗi\n", TestRun::$passed, TestRun::$failed);
    exit(TestRun::$failed > 0 || TestRun::$passed === 0 ? 1 : 0);
});
