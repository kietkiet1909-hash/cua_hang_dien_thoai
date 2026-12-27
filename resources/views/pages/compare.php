<?php
use App\Core\Config;

$title = t('shop.compare');
$robots = 'noindex';
$limit = Config::get('app.compare_limit');
$rows = [];
foreach ($products as $i => $p) {
    $prices = array_column($p['variants'], 'price');
    $rows[t('shop.price')][$i] = min($prices) === max($prices) ? money(min($prices)) : money(min($prices)) . ' – ' . money(max($prices));
    $rows[t('fields.stock')][$i] = $p['stock_total'] > 0 ? t('shop.stock_in') : t('shop.stock_out');
    $rows[t('fields.storage_gb')][$i] = implode(', ', array_map('storage_text', array_unique(array_column($p['variants'], 'storage_gb'))));
    $rows[t('fields.color_id')][$i] = implode(', ', array_unique(array_map(static fn($v) => $v['color']['name'], $p['variants'])));
    foreach (spec_rows($p) as $label => $value) {
        $rows[$label][$i] = $value;
    }
    $rows[t('fields.rating')][$i] = $p['rating_count'] ? num($p['rating']) . ' / 5 (' . num($p['rating_count']) . ')' : t('shop.no_reviews_short');
}
?>
<div class="section-head">
    <h1><?= e($title) ?></h1>
<?php if ($products): ?>
    <form method="post" action="<?= e(url('/compare/clear')) ?>"><?= csrf_field() ?><button class="btn"><?= e(t('shop.compare_clear')) ?></button></form>
<?php endif ?>
</div>
<?php if (!$products): ?>
<div class="empty">
    <h2><?= e(t('shop.compare_empty')) ?></h2>
    <p><?= e(t('shop.compare_hint', ['n' => $limit])) ?></p>
    <p><a class="btn btn-primary" href="<?= e(url('/products')) ?>"><?= e(t('shop.view_all')) ?></a></p>
</div>
<?php else: ?>
<div class="table-scroll" tabindex="0" role="region" aria-label="<?= e($title) ?>">
<table class="compare">
    <thead>
        <tr>
            <td></td>
<?php foreach ($products as $p): ?>
            <th scope="col">
                <img src="<?= e(product_image($p['image'])) ?>" alt="" width="220" height="220">
                <a href="<?= e(url("/products/{$p['slug']}")) ?>"><?= e($p['name']) ?></a>
                <form method="post" action="<?= e(url('/compare/remove')) ?>"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= $p['id'] ?>"><button class="btn-link" aria-label="<?= e(t('shop.compare_remove') . ': ' . $p['name']) ?>"><?= icon('close') ?><span><?= e(t('shop.compare_remove')) ?></span></button></form>
            </th>
<?php endforeach ?>
        </tr>
    </thead>
    <tbody>
<?php foreach ($rows as $label => $values): ?>
        <tr<?= count($products) > 1 && count(array_unique($values)) > 1 ? ' class="differs"' : '' ?>>
            <th scope="row"><?= e($label) ?></th>
<?php foreach ($values as $value): ?>
            <td><?= e($value) ?></td>
<?php endforeach ?>
        </tr>
<?php endforeach ?>
    </tbody>
</table>
</div>
<?php if (count($products) > 1): ?>
<p class="hint"><?= e(t('shop.compare_differs')) ?></p>
<?php endif ?>
<?php if (count($products) < $limit): ?>
<p><a class="btn" href="<?= e(url('/products')) ?>"><?= e(t('shop.compare_more')) ?></a></p>
<?php endif ?>
<?php endif ?>
