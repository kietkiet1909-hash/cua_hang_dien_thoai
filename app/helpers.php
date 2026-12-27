<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Config;
use App\Core\Lang;
use App\Core\Session;
use App\Core\View;

/** Escape cho nội dung HTML và giá trị thuộc tính. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function t(string $key, array $params = []): string
{
    return Lang::get($key, $params);
}

/** URL nội bộ, tự thêm thư mục cài đặt (ví dụ /phonestore). */
function url(string $path = '/', array $query = []): string
{
    $url = App::request()->basePath . '/' . ltrim($path, '/');
    return $query ? $url . '?' . http_build_query($query) : $url;
}

/** URL đầy đủ theo APP_URL, dùng cho email, canonical, sitemap (không tin header Host). */
function abs_url(string $path = '/', array $query = []): string
{
    $url = Config::get('app.url') . '/' . ltrim($path, '/');
    return $query ? $url . '?' . http_build_query($query) : $url;
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . $path;
    return url('assets/' . $path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** Ảnh sản phẩm: đường dẫn lưu trong DB tính từ thư mục public/. */
function product_image(?string $path): string
{
    return url($path ?: 'assets/images/no-image.svg');
}

function num(int|float $value): string
{
    [$dec, $sep] = match (Lang::locale()) {
        'vi' => [',', '.'],
        'ru' => [',', "\u{00A0}"],
        default => ['.', ','],
    };
    return number_format($value, is_float($value) ? 1 : 0, $dec, $sep);
}

/** Giá luôn là VND, chỉ cách viết thay đổi theo ngôn ngữ. */
function money(int|string $amount): string
{
    $text = num((int) $amount);
    return in_array(Lang::locale(), ['vi', 'ru'], true) ? $text . "\u{00A0}₫" : '₫' . $text;
}

function storage_text(int $gb): string
{
    return $gb >= 1024 && $gb % 1024 === 0 ? ($gb / 1024) . ' TB' : $gb . ' GB';
}

function fmt_date(?string $value): string
{
    return $value ? (new DateTimeImmutable($value))->format(match (Lang::locale()) {
        'en' => 'M j, Y',
        'ja', 'zh-CN' => 'Y年n月j日',
        'ru' => 'd.m.Y',
        default => 'd/m/Y',
    }) : '';
}

function fmt_datetime(?string $value): string
{
    return $value ? fmt_date($value) . ' ' . (new DateTimeImmutable($value))->format('H:i') : '';
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Session::csrfToken()) . '">';
}

function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="' . e($method) . '">';
}

/** Giá trị người dùng vừa nhập ở lần gửi trước (khi form có lỗi). */
function old(string $key, mixed $default = ''): string
{
    $old = Session::flashed('old', []);
    $value = $old[$key] ?? $default;
    return is_scalar($value) ? (string) $value : '';
}

function old_map(string $key, array $default = []): array
{
    $value = Session::flashed('old', [])[$key] ?? null;
    return is_array($value) ? array_filter($value, 'is_scalar') : $default;
}

function field_error(string $key): ?string
{
    return Session::flashed('errors', [])[$key] ?? null;
}

/** Query string hiện tại với vài tham số được thay (null = bỏ). Mặc định quay về trang 1. */
function query_with(array $changes): string
{
    $query = array_filter(
        array_merge($_GET, ['page' => null], $changes),
        static fn($v) => $v !== null && $v !== '' && $v !== [],
    );
    return url(App::request()->path) . ($query ? '?' . http_build_query($query) : '');
}

function icon(string $name): string
{
    static $paths = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.8-3.8"/>',
        'cart' => '<path d="M3 4h2.2l2.3 11.2h10.6L20.5 8H6.2"/><circle cx="9" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c1-4 4-6 7.500-6s6.500 2 7.500 6"/>',
        'compare' => '<path d="M12 3v18M5 7h4M15 7h4M4 7l-1.500 7h6L7 7M17 7l-1.500 7h6L20 7"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'filter' => '<path d="M4 6h16M7 12h10M10 18h4"/>',
        'check' => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
        'star' => '<path d="m12 3.500 2.600 5.400 5.900.8-4.300 4.100 1 5.900-5.200-2.800-5.200 2.800 1-5.900-4.300-4.100 5.900-.8z"/>',
        'globe' => '<circle cx="12" cy="12" r="8.500"/><path d="M3.500 12h17M12 3.500c5 5 5 12 0 17M12 3.500c-5 5-5 12 0 17"/>',
        'warning' => '<path d="M12 4 2.800 19.500h18.400zM12 10v4.500M12 17v.1"/>',
        'phone' => '<rect x="6.500" y="2.500" width="11" height="19" rx="2.500"/><path d="M10.500 18.500h3"/>',
    ];
    return '<svg class="icon icon-' . $name . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
}

/** "Điện thoại Đen" → "dien-thoai-den". */
function slugify(string $text): string
{
    static $map = null;
    $map ??= (static function (): array {
        $out = [];
        foreach ([
            'a' => 'áàảãạăắằẳẵặâấầẩẫậ', 'e' => 'éèẻẽẹêếềểễệ', 'i' => 'íìỉĩị', 'o' => 'óòỏõọôốồổỗộơớờởỡợ',
            'u' => 'úùủũụưứừửữự', 'y' => 'ýỳỷỹỵ', 'd' => 'đ', '-plus' => '+',
        ] as $ascii => $chars) {
            foreach (mb_str_split($chars) as $char) {
                $out[$char] = (string) $ascii;
            }
        }
        return $out;
    })();
    return trim((string) preg_replace('/[^a-z0-9]+/', '-', strtr(mb_strtolower($text), $map)), '-');
}

/** Dựng một component trong resources/views/components. */
function component(string $name, array $data = []): string
{
    return View::partial("components/{$name}", $data);
}

/**
 * Ô nhập có nhãn, giá trị cũ và lỗi được nối đúng bằng aria.
 * Tùy chọn: type, value, required, hint, options (select), rows (textarea), attrs, id.
 */
function field(string $name, array $options = []): string
{
    return component('field', ['name' => $name, 'o' => $options]);
}

/** 0 ở một đầu nghĩa là không giới hạn đầu đó. */
function price_range_text(int $min, int $max): string
{
    return match (true) {
        $min === 0 => t('shop.price_under', ['max' => money($max)]),
        $max === 0 => t('shop.price_over', ['min' => money($min)]),
        default => money($min) . ' – ' . money($max),
    };
}

/** Bảng thông số dùng chung cho trang chi tiết và trang so sánh. @return array<string,string> */
function spec_rows(array $p): array
{
    return [
        t('fields.screen_inches') => num((float) $p['screen_inches']) . '″, ' . $p['screen_type'],
        t('fields.chip') => $p['chip'],
        'RAM' => $p['ram_gb'] . ' GB',
        t('fields.battery_mah') => num($p['battery_mah']) . ' mAh',
        t('fields.rear_camera') => $p['rear_camera'],
        t('fields.front_camera') => $p['front_camera'],
        t('fields.os') => $p['os'],
        t('fields.weight_g') => num($p['weight_g']) . ' g',
        t('fields.released_at') => fmt_date($p['released_at']),
    ];
}
