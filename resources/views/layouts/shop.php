<?php
use App\Core\App;
use App\Core\Auth;
use App\Core\Session;
use App\Services\CartService;

$path = App::request()->path;
$user = Auth::user();
$cartCount = CartService::count();
$compareCount = count(Session::get('compare', []));
$scripts = ['shop'];
echo component('head', get_defined_vars() + ['styles' => ['shop']]);
?>
<body>
<a class="skip" href="#main"><?= e(t('common.skip')) ?></a>
<header class="site-header">
    <div class="container header-row">
        <a class="logo" href="<?= e(url('/')) ?>"><?= icon('phone') ?>PhoneStore</a>
        <form class="search" action="<?= e(url('/products')) ?>" role="search" data-suggest>
            <label class="sr-only" for="search"><?= e(t('shop.search')) ?></label>
            <input type="search" id="search" name="q" value="<?= e($path === '/products' ? App::request()->str('q') : '') ?>" placeholder="<?= e(t('shop.search_placeholder')) ?>" maxlength="80" autocomplete="off">
            <button aria-label="<?= e(t('shop.search')) ?>"><?= icon('search') ?></button>
            <ul class="suggest" hidden></ul>
        </form>
        <nav class="header-nav" aria-label="<?= e(t('common.main_menu')) ?>">
            <a href="<?= e(url('/products')) ?>"<?= $path === '/products' ? ' aria-current="page"' : '' ?>><?= icon('phone') ?><span><?= e(t('shop.phones')) ?></span></a>
            <a href="<?= e(url('/compare')) ?>"<?= $path === '/compare' ? ' aria-current="page"' : '' ?>><?= icon('compare') ?><span><?= e(t('shop.compare')) ?></span><b class="count" data-compare-count<?= $compareCount ? '' : ' hidden' ?>><?= $compareCount ?></b></a>
            <a href="<?= e(url('/cart')) ?>"<?= $path === '/cart' ? ' aria-current="page"' : '' ?>><?= icon('cart') ?><span><?= e(t('shop.cart')) ?></span><b class="count" data-cart-count<?= $cartCount ? '' : ' hidden' ?>><?= num($cartCount) ?></b></a>
<?php if ($user): ?>
            <details class="menu" data-menu>
                <summary><?= icon('user') ?><span><?= e($user['name']) ?></span></summary>
                <div class="menu-panel">
                    <a href="<?= e(url('/account/orders')) ?>"><?= e(t('account.my_orders')) ?></a>
                    <a href="<?= e(url('/account')) ?>"><?= e(t('account.profile')) ?></a>
<?php if (Auth::can('admin.access')): ?>
                    <a href="<?= e(url('/admin')) ?>"><?= e(t('admin.area')) ?></a>
<?php endif ?>
                    <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button><?= e(t('auth.logout')) ?></button></form>
                </div>
            </details>
<?php else: ?>
            <a href="<?= e(url('/login')) ?>"<?= $path === '/login' ? ' aria-current="page"' : '' ?>><?= icon('user') ?><span><?= e(t('auth.login')) ?></span></a>
<?php endif ?>
        </nav>
        <?= component('locale') ?>
    </div>
</header>
<main id="main" class="container" tabindex="-1">
<?= component('flash') ?>
<?= $content ?>
</main>
<footer class="site-footer">
    <div class="container">
        <p><strong>PhoneStore</strong> · <?= e(t('common.footer_note')) ?></p>
        <nav aria-label="<?= e(t('common.footer_menu')) ?>">
            <a href="<?= e(url('/products')) ?>"><?= e(t('shop.phones')) ?></a>
            <a href="<?= e(url('/compare')) ?>"><?= e(t('shop.compare')) ?></a>
            <a href="<?= e(url('/account/orders')) ?>"><?= e(t('account.track_order')) ?></a>
        </nav>
    </div>
</footer>
<?= component('foot', ['scripts' => $scripts]) ?>
