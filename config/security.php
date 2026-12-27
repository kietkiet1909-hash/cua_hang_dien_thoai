<?php
use App\Core\Env;

return [
    'session_idle_minutes' => max(5, (int) Env::get('SESSION_IDLE_MINUTES', '120')),
    'password_min' => 8,
    'reset_token_minutes' => 60,
    'upload_max_bytes' => 5 * 1024 * 1024,
    // Tên giới hạn => [số lần, số giây]
    'rate_limits' => [
        'login_account' => [5, 900],
        'login_ip' => [30, 900],
        'register_ip' => [10, 3600],
        'reset_email' => [3, 3600],
        'reset_ip' => [10, 3600],
        'password_change' => [5, 900],
        'checkout' => [10, 600],
        'review' => [10, 600],
        'suggest' => [120, 60],
    ],
];
