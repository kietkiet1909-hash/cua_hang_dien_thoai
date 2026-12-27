<?php
use App\Core\Env;

return [
    'name' => 'PhoneStore',
    'env' => Env::get('APP_ENV', 'production'),
    'url' => rtrim(Env::get('APP_URL', 'http://localhost/phonestore'), '/'),
    'timezone' => Env::get('APP_TIMEZONE', 'Asia/Ho_Chi_Minh'),
    'default_locale' => 'vi',
    // Mã => tên hiển thị trong ô chọn ngôn ngữ (viết bằng chính ngôn ngữ đó).
    'locales' => [
        'vi' => 'Tiếng Việt',
        'en' => 'English',
        'ja' => '日本語',
        'zh-CN' => '简体中文',
        'ru' => 'Русский',
    ],
    'low_stock_threshold' => max(0, (int) Env::get('LOW_STOCK_THRESHOLD', '5')),
    'per_page' => 12,
    'admin_per_page' => 20,
    'compare_limit' => 3,
    // Các mức giá nhanh trong bộ lọc: [từ, đến], đơn vị VND, 0 = không giới hạn.
    'price_ranges' => [
        [0, 5_000_000],
        [5_000_000, 10_000_000],
        [10_000_000, 20_000_000],
        [20_000_000, 30_000_000],
        [30_000_000, 0],
    ],
    'mail' => [
        'driver' => Env::get('MAIL_DRIVER', 'file'),
        'host' => Env::get('MAIL_HOST', ''),
        'port' => (int) Env::get('MAIL_PORT', '587'),
        'encryption' => Env::get('MAIL_ENCRYPTION', 'tls'),
        'username' => Env::get('MAIL_USERNAME', ''),
        'password' => Env::get('MAIL_PASSWORD', ''),
        'from_address' => Env::get('MAIL_FROM_ADDRESS', 'no-reply@example.com'),
        'from_name' => Env::get('MAIL_FROM_NAME', 'PhoneStore'),
    ],
];
