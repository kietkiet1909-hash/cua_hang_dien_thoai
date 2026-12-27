<?php
use App\Core\App;
use App\Core\Auth;

$path = App::request()->path;
$robots = 'noindex, nofollow';
$menu = [
    '/admin' => ['admin.dashboard', 'admin.access'],
    '/admin/orders' => ['admin.orders', 'orders.manage'],
    '/admin/stock' => ['admin.stock', 'stock.manage'],
    '/admin/products' => ['admin.products', 'products.manage'],
    '/admin/brands' => ['admin.brands', 'products.manage'],
    '/admin/colors' => ['admin.colors', 'products.manage'],
    '/admin/reviews' => ['admin.reviews', 'reviews.moderate'],
    '/admin/reports' => ['admin.reports', 'reports.view'],
    '/admin/users' => ['admin.users', 'users.manage'],
    '/admin/audit' => ['admin.audit', 'audit.view'],
];
echo component('head', get_defined_vars() + ['styles' => ['admin']]);
?>
<body class="admin">
<a class="skip" href="#main"><?= e(t('common.skip')) ?></a>
<header class="admin-header">
    <a class="logo" href="<?= e(url('/admin')) ?>"><?= icon('phone') ?>PhoneStore</a>
    <div class="admin-user">
        <a href="<?= e(url('/')) ?>"><?= e(t('admin.view_shop')) ?></a>
        <?= component('locale') ?>
        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="btn btn-small"><?= e(t('auth.logout')) ?></button></form>
    </div>
</header>
<div class="admin-body">
    <nav class="admin-nav" aria-label="<?= e(t('common.main_menu')) ?>">
<?php foreach ($menu as $href => [$key, $permission]):
    if (!Auth::can($permission)) {
        continue;
    }
    $active = $href === '/admin' ? $path === $href : str_starts_with($path, $href); ?>
        <a href="<?= e(url($href)) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e(t($key)) ?></a>
<?php endforeach ?>
    </nav>
    <main id="main" tabindex="-1">
<?= component('flash') ?>
<?= $content ?>
    </main>
</div>
<?= component('foot', ['scripts' => ['admin']]) ?>
