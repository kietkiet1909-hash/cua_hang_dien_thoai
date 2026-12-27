<?php
use App\Controllers\AccountController;
use App\Controllers\Admin;
use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\CheckoutController;
use App\Controllers\CompareController;
use App\Controllers\HomeController;
use App\Controllers\ProductController;
use App\Core\Router;

// Mọi request không phải GET đều bị kiểm tra CSRF trong App::dispatch().
return static function (Router $r): void {
    $r->get('/', [HomeController::class, 'index']);
    $r->post('/locale', [HomeController::class, 'locale']);
    $r->get('/sitemap.xml', [HomeController::class, 'sitemap']);
    $r->get('/robots.txt', [HomeController::class, 'robots']);

    $r->get('/products', [ProductController::class, 'index']);
    $r->get('/products/{slug}', [ProductController::class, 'show']);
    $r->post('/products/{slug}/reviews', [ProductController::class, 'review'], 'auth');

    $r->get('/compare', [CompareController::class, 'index']);
    $r->post('/compare/add', [CompareController::class, 'add']);
    $r->post('/compare/remove', [CompareController::class, 'remove']);
    $r->post('/compare/clear', [CompareController::class, 'clear']);

    $r->get('/cart', [CartController::class, 'index']);
    $r->post('/cart/add', [CartController::class, 'add']);
    $r->post('/cart/update', [CartController::class, 'update']);
    $r->post('/cart/remove', [CartController::class, 'remove']);
    $r->get('/checkout', [CheckoutController::class, 'show'], 'can:order.place');
    $r->post('/checkout', [CheckoutController::class, 'place'], 'can:order.place');

    $r->group('', ['guest'], static function (Router $r): void {
        $r->get('/login', [AuthController::class, 'loginForm']);
        $r->post('/login', [AuthController::class, 'login']);
        $r->get('/register', [AuthController::class, 'registerForm']);
        $r->post('/register', [AuthController::class, 'register']);
        $r->get('/forgot-password', [AuthController::class, 'forgotForm']);
        $r->post('/forgot-password', [AuthController::class, 'forgot']);
        $r->get('/reset-password', [AuthController::class, 'resetForm']);
        $r->post('/reset-password', [AuthController::class, 'reset']);
    });
    $r->post('/logout', [AuthController::class, 'logout'], 'auth');

    $r->group('/account', ['auth'], static function (Router $r): void {
        $r->get('', [AccountController::class, 'index']);
        $r->put('/profile', [AccountController::class, 'updateProfile']);
        $r->put('/password', [AccountController::class, 'changePassword']);
        $r->get('/orders', [AccountController::class, 'orders']);
        $r->get('/orders/{code}', [AccountController::class, 'order']);
        $r->post('/orders/{code}/cancel', [AccountController::class, 'cancel']);
    });

    $r->group('/admin', ['can:admin.access'], static function (Router $r): void {
        $r->get('', [Admin\DashboardController::class, 'index']);
        $r->get('/reports', [Admin\DashboardController::class, 'reports'], 'can:reports.view');
        $r->get('/audit', [Admin\DashboardController::class, 'audit'], 'can:audit.view');

        $r->group('/orders', ['can:orders.manage'], static function (Router $r): void {
            $r->get('', [Admin\OrderController::class, 'index']);
            $r->get('/{code}', [Admin\OrderController::class, 'show']);
            $r->post('/{code}/status', [Admin\OrderController::class, 'status']);
        });

        $r->group('/stock', ['can:stock.manage'], static function (Router $r): void {
            $r->get('', [Admin\StockController::class, 'index']);
            $r->get('/{id}', [Admin\StockController::class, 'show']);
            $r->post('/{id}', [Admin\StockController::class, 'adjust']);
        });

        $r->group('', ['can:products.manage'], static function (Router $r): void {
            $r->get('/products', [Admin\ProductController::class, 'index']);
            $r->get('/products/create', [Admin\ProductController::class, 'create']);
            $r->post('/products', [Admin\ProductController::class, 'store']);
            $r->get('/products/{id}/edit', [Admin\ProductController::class, 'edit']);
            $r->put('/products/{id}', [Admin\ProductController::class, 'update']);
            $r->delete('/products/{id}', [Admin\ProductController::class, 'destroy']);
            $r->post('/products/{id}/variants', [Admin\ProductController::class, 'storeVariant']);
            $r->put('/variants/{id}', [Admin\ProductController::class, 'updateVariant']);
            $r->delete('/variants/{id}', [Admin\ProductController::class, 'destroyVariant']);
            $r->post('/products/{id}/images', [Admin\ProductController::class, 'storeImage']);
            $r->put('/images/{id}', [Admin\ProductController::class, 'primaryImage']);
            $r->delete('/images/{id}', [Admin\ProductController::class, 'destroyImage']);

            $r->get('/brands', [Admin\TaxonomyController::class, 'brands']);
            $r->post('/brands', [Admin\TaxonomyController::class, 'storeBrand']);
            $r->put('/brands/{id}', [Admin\TaxonomyController::class, 'updateBrand']);
            $r->delete('/brands/{id}', [Admin\TaxonomyController::class, 'destroyBrand']);
            $r->get('/colors', [Admin\TaxonomyController::class, 'colors']);
            $r->post('/colors', [Admin\TaxonomyController::class, 'storeColor']);
            $r->put('/colors/{id}', [Admin\TaxonomyController::class, 'updateColor']);
            $r->delete('/colors/{id}', [Admin\TaxonomyController::class, 'destroyColor']);
        });

        $r->get('/reviews', [Admin\ReviewController::class, 'index'], 'can:reviews.moderate');
        $r->put('/reviews/{id}', [Admin\ReviewController::class, 'update'], 'can:reviews.moderate');

        $r->group('/users', ['can:users.manage'], static function (Router $r): void {
            $r->get('', [Admin\UserController::class, 'index']);
            $r->get('/create', [Admin\UserController::class, 'create']);
            $r->post('', [Admin\UserController::class, 'store']);
            $r->get('/{id}/edit', [Admin\UserController::class, 'edit']);
            $r->put('/{id}', [Admin\UserController::class, 'update']);
        });
    });
};
