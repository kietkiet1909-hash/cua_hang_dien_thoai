<?php
use App\Core\Config;

$canonical = abs_url('/');
?>
<?php if ($hero): ?>
<section class="hero">
    <div class="hero-text">
        <p class="eyebrow"><?= e(t('shop.just_released')) ?></p>
        <h1><?= e($hero['name']) ?></h1>
        <p class="hero-price"><?= e(t('shop.price_from')) ?> <strong><?= e(money($hero['price_from'])) ?></strong></p>
        <p><?= component('stock', ['stock' => $hero['stock_total']]) ?></p>
        <p class="actions">
            <a class="btn btn-primary btn-large" href="<?= e(url("/products/{$hero['slug']}")) ?>"><?= e(t('shop.view_product')) ?></a>
            <a class="btn btn-large" href="<?= e(url('/products')) ?>"><?= e(t('shop.view_all')) ?></a>
        </p>
    </div>
    <img src="<?= e(product_image($hero['image'])) ?>" alt="<?= e($hero['name']) ?>" width="560" height="560">
</section>
<?php else: ?>
<section class="empty"><h1>PhoneStore</h1><p><?= e(t('shop.no_products_yet')) ?></p></section>
<?php endif ?>

<?php if ($facets['brands']): ?>
<section class="quick">
    <div>
        <h2><?= e(t('shop.by_brand')) ?></h2>
        <ul class="chips">
<?php foreach ($facets['brands'] as $brand): ?>
            <li><a href="<?= e(url('/products', ['brand' => [$brand['slug']]])) ?>"><?= e($brand['name']) ?> <span><?= num($brand['n']) ?></span></a></li>
<?php endforeach ?>
        </ul>
    </div>
    <div>
        <h2><?= e(t('shop.by_price')) ?></h2>
        <ul class="chips">
<?php foreach (Config::get('app.price_ranges') as [$min, $max]): ?>
            <li><a href="<?= e(url('/products', array_filter(['price_min' => $min, 'price_max' => $max]))) ?>"><?= e(price_range_text($min, $max)) ?></a></li>
<?php endforeach ?>
        </ul>
    </div>
</section>
<?php endif ?>

<?php if ($best): ?>
<section>
    <h2><?= e(t('shop.best_sellers')) ?></h2>
    <ul class="grid"><?php foreach ($best as $p) { echo component('product-card', ['p' => $p]); } ?></ul>
</section>
<?php endif ?>

<?php if ($newest): ?>
<section>
    <div class="section-head">
        <h2><?= e(t('shop.newest')) ?></h2>
        <a href="<?= e(url('/products')) ?>"><?= e(t('shop.view_all')) ?></a>
    </div>
    <ul class="grid"><?php foreach ($newest as $p) { echo component('product-card', ['p' => $p]); } ?></ul>
</section>
<?php endif ?>
