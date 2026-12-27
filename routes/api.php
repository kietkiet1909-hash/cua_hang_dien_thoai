<?php
use App\Controllers\ProductController;
use App\Core\Router;

// Endpoint chỉ trả JSON. Các form giỏ hàng/so sánh dùng chung route web và trả JSON khi có Accept: application/json.
return static function (Router $r): void {
    $r->get('/api/suggest', [ProductController::class, 'suggest']);
};
