<?php $title = t('admin.products'); ?>
<div class="section-head"><h1><?= e($title) ?></h1><a class="btn btn-primary" href="<?= e(url('/admin/products/create')) ?>"><?= e(t('admin.add_product')) ?></a></div>
<form class="toolbar">
    <label><?= e(t('common.search')) ?><input type="search" name="q" value="<?= e($q) ?>"></label>
    <label><?= e(t('fields.brand_id')) ?>
        <select name="brand"><option value=""><?= e(t('common.all')) ?></option>
<?php foreach ($brands as $b): ?>
            <option value="<?= $b['id'] ?>"<?= $b['id'] === $brand ? ' selected' : '' ?>><?= e($b['name']) ?></option>
<?php endforeach ?>
        </select>
    </label>
    <label><?= e(t('fields.status')) ?>
        <select name="status">
<?php foreach (['' => t('common.all'), 'active' => t('status.active'), 'hidden' => t('status.hidden')] as $key => $text): ?>
            <option value="<?= $key ?>"<?= $key === $status ? ' selected' : '' ?>><?= e($text) ?></option>
<?php endforeach ?>
        </select>
    </label>
    <label><?= e(t('common.sort')) ?>
        <select name="sort">
<?php foreach (['newest', 'name', 'stock_asc'] as $key): ?>
            <option value="<?= $key ?>"<?= $key === $sort ? ' selected' : '' ?>><?= e(t("admin.sort_{$key}")) ?></option>
<?php endforeach ?>
        </select>
    </label>
    <button class="btn btn-primary"><?= e(t('common.apply')) ?></button>
    <a class="btn" href="<?= e(url('/admin/products')) ?>"><?= e(t('common.reset')) ?></a>
</form>
<?php if (!$result['items']): ?>
<p class="empty"><?= e(t('common.no_data')) ?></p>
<?php else: ?>
<div class="table-scroll" tabindex="0" role="region" aria-label="<?= e($title) ?>">
<table class="data">
    <thead><tr>
        <th scope="col"><?= e(t('admin.product')) ?></th><th scope="col"><?= e(t('fields.brand_id')) ?></th><th scope="col" class="num"><?= e(t('admin.variants')) ?></th>
        <th scope="col" class="num"><?= e(t('shop.price_from')) ?></th><th scope="col" class="num"><?= e(t('fields.stock')) ?></th><th scope="col"><?= e(t('fields.status')) ?></th>
    </tr></thead>
    <tbody>
<?php foreach ($result['items'] as $p): ?>
        <tr>
            <td class="with-thumb"><img src="<?= e(product_image($p['image'])) ?>" alt="" width="44" height="44" loading="lazy"><a href="<?= e(url("/admin/products/{$p['id']}/edit")) ?>"><?= e($p['name']) ?></a></td>
            <td><?= e($p['brand']) ?></td>
            <td class="num"><?= num($p['variant_count']) ?></td>
            <td class="num"><?= $p['price_from'] === null ? '–' : e(money($p['price_from'])) ?></td>
            <td class="num"><?= num((int) $p['stock_total']) ?></td>
            <td><?= component('status', ['status' => $p['status']]) ?></td>
        </tr>
<?php endforeach ?>
    </tbody>
</table>
</div>
<?= component('pagination', ['r' => $result]) ?>
<?php endif ?>
