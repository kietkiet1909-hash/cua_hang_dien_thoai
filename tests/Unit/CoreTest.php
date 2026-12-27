<?php
declare(strict_types=1);
require __DIR__ . '/../lib.php';

use App\Core\Auth;
use App\Core\Env;
use App\Core\Lang;
use App\Core\Router;
use App\Core\Validator;
use App\Exceptions\HttpException;
use App\Exceptions\ValidationException;
use App\Services\ImageService;

$accepts = static function (string $rules, mixed $value, mixed $expected = null): void {
    same($expected ?? $value, Validator::validate(['price' => $value], ['price' => $rules])['price'], "{$rules} nhận " . show($value));
};
$rejects = static function (string $rules, mixed $value): void {
    $e = throws(ValidationException::class, static fn() => Validator::validate(['price' => $value], ['price' => $rules]));
    check(isset($e->errors['price']) && !str_contains($e->errors['price'], 'validation.'), "thông báo lỗi của {$rules}");
};

test('Validator: số điện thoại Việt Nam được chuẩn hóa', function () use ($accepts, $rejects) {
    foreach (['0912345678', '+84912345678', '84912345678', '0912 345 678', '091-234-5678', '(091) 2345678'] as $phone) {
        $accepts('phone', $phone, '0912345678');
    }
    foreach (['091234567', '09123456789', '0112345678', '0212345678', 'abc', '+1 202 555 0100', "0912345678\n1"] as $phone) {
        $rejects('phone', $phone);
    }
});

test('Validator: số, ngày, mã màu, slug, SKU, email', function () use ($accepts, $rejects) {
    $accepts('int|between:1,5', '5', 5);
    foreach (['0', '6', '1.5', '1e1', 'x', '99999999999999999999'] as $v) {
        $rejects('int|between:1,5', $v);
    }
    $accepts('decimal', '6.7');
    foreach (['6.78', '-1', '123', '6,7'] as $v) {
        $rejects('decimal', $v);
    }
    $accepts('date', '2024-02-29');
    foreach (['2025-02-29', '2025-13-01', '29/02/2024', '1999-01-01'] as $v) {
        $rejects('date', $v);
    }
    $accepts('hex', '#AABB0C', '#aabb0c');
    $rejects('hex', 'red');
    $accepts('slug', 'iphone-16-pro');
    foreach (['iPhone', '-a', 'a--b', "a\n", 'a/b'] as $v) {
        $rejects('slug', $v);
    }
    $accepts('sku', 'ip16-128', 'IP16-128');
    $rejects('sku', 'a b');
    $accepts('email', 'Ten@Example.COM', 'ten@example.com');
    $rejects('email', "a@b.com\r\nBcc: x@y.com");
});

test('Validator: required, độ dài theo ký tự, giới hạn 72 byte của bcrypt', function () use ($accepts, $rejects) {
    $rejects('required', '');
    $accepts('max:3', 'điệ');
    $rejects('max:3', 'điện');
    $accepts('bytes:72', str_repeat('a', 72));
    $rejects('bytes:72', str_repeat('ệ', 25));
    $data = Validator::validate(['price' => '', 'sku' => 'x'], ['price' => 'int']);
    same(['price' => ''], $data, 'trường không khai báo bị bỏ');
});

test('Giá, số và ngày hiển thị theo từng ngôn ngữ, giá luôn là VND', function () {
    $expected = [
        'vi' => ["12.490.000\u{A0}₫", '6,7', '05/03/2025'],
        'en' => ['₫12,490,000', '6.7', 'Mar 5, 2025'],
        'ja' => ['₫12,490,000', '6.7', '2025年3月5日'],
        'zh-CN' => ['₫12,490,000', '6.7', '2025年3月5日'],
        'ru' => ["12\u{A0}490\u{A0}000\u{A0}₫", '6,7', '05.03.2025'],
    ];
    foreach ($expected as $locale => $texts) {
        Lang::set($locale);
        same($texts, [money(12_490_000), num(6.7), fmt_date('2025-03-05 10:00:00')], $locale);
    }
    Lang::set('khong-co');
    same('vi', Lang::locale(), 'ngôn ngữ lạ quay về tiếng Việt');
    same(['64 GB', '1 TB', '2 TB'], array_map('storage_text', [64, 1024, 2048]));
});

test('Escape HTML và tạo slug', function () {
    same('&lt;b title=&quot;x&quot;&gt;&#039;&amp;', e('<b title="x">\'&'));
    same('dien-thoai-den-duoi-10-trieu', slugify('Điện thoại  Đen, dưới 10 triệu!'));
    same('galaxy-s24-plus', slugify('Galaxy S24+'));
    same('', slugify('手机'));
});

test('Router: tham số, 404, 405', function () {
    $r = new Router();
    $r->group('/admin', ['can:x'], static function (Router $r): void {
        $r->get('/items/{id}', ['C', 'show'], 'auth');
        $r->put('/items/{id}', ['C', 'save']);
    });
    $r->get('/p/{slug}', ['C', 'page']);
    [$route, $params] = $r->match('GET', '/admin/items/12');
    same([['can:x', 'auth'], ['id' => 12]], [$route['middleware'], $params]);
    same(['slug' => 'a-b'], $r->match('GET', '/p/a-b')[1]);
    foreach (['/admin/items/0', '/admin/items/-1', '/admin/items/1x', '/admin/items/9999999999', '/p/a/b', '/p/a.b', '/P/a'] as $path) {
        same(404, throws(HttpException::class, static fn() => $r->match('GET', $path))->status, $path);
    }
    $e = throws(HttpException::class, static fn() => $r->match('POST', '/admin/items/12'));
    same([405, 'GET, PUT'], [$e->status, $e->headers['Allow']]);
});

test('Phân quyền: mỗi vai trò có đúng các quyền đã thiết kế', function () {
    $all = ['order.place', 'admin.access', 'orders.manage', 'stock.manage', 'products.manage', 'reviews.moderate', 'users.manage', 'reports.view', 'audit.view'];
    foreach (['customer' => 1, 'staff' => 4, 'admin' => 9, 'khach' => 0] as $role => $count) {
        same(array_slice($all, 0, $count), array_values(array_filter($all, static fn($p) => Auth::roleCan($role, $p))), $role);
    }
});

test('.env: chú thích, dấu ngoặc kép và dấu = trong giá trị', function () {
    $file = tempnam(sys_get_temp_dir(), 'env');
    file_put_contents($file, "# chú thích\nTEST_ENV_A = \"a b=c \"\nTEST_ENV_B=x#y\nkhong-hop-le\nTEST_ENV_C=\n");
    Env::load($file);
    unlink($file);
    same(['a b=c ', 'x#y', '', 'mặc định'], [Env::get('TEST_ENV_A'), Env::get('TEST_ENV_B'), Env::get('TEST_ENV_C', 'z'), Env::get('TEST_ENV_D', 'mặc định')]);
});

test('Xóa ảnh chỉ tác động lên file do trang quản trị tải lên', function () {
    $name = 'uploads/products/' . bin2hex(random_bytes(16)) . '.png';
    file_put_contents(BASE_PATH . '/public/' . $name, 'x');
    foreach (['assets/images/no-image.svg', 'uploads/products/../../index.php', '../.env.example', "{$name}\n", 'uploads/.htaccess'] as $path) {
        ImageService::delete($path);
    }
    foreach (['public/assets/images/no-image.svg', 'public/index.php', '.env.example', 'public/uploads/.htaccess', "public/{$name}"] as $path) {
        check(is_file(BASE_PATH . '/' . $path), "{$path} phải còn");
    }
    ImageService::delete($name);
    check(!is_file(BASE_PATH . '/public/' . $name), 'ảnh tải lên phải bị xóa');
});
