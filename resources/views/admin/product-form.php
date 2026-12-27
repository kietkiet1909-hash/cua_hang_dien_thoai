<?php
use App\Core\Config;

$isNew = $product === null;
$title = $isNew ? t('admin.add_product') : $product['name'];
$value = static fn(string $key, mixed $default = '') => $product[$key] ?? $default;
$descriptions = old_map('descriptions', $product['descriptions'] ?? []);
$text = static fn(string $name, int $max, ?string $column = null) => field($name, ['required' => true, 'value' => $value($column ?? $name), 'attrs' => ['maxlength' => $max]]);
$number = static fn(string $name, int $min, int $max, string $unit = '') => field($name, ['label' => t("fields.{$name}") . $unit, 'type' => 'number', 'required' => true, 'value' => $value($name), 'attrs' => ['min' => $min, 'max' => $max]]);
?>
<nav class="breadcrumb" aria-label="<?= e(t('common.breadcrumb')) ?>"><a href="<?= e(url('/admin/products')) ?>"><?= e(t('admin.products')) ?></a><span aria-current="page"><?= e($title) ?></span></nav>
<div class="section-head">
    <h1><?= e($title) ?></h1>
<?php if (!$isNew && $product['status'] === 'active' && $product['variants']): ?>
    <a class="btn" href="<?= e(url("/products/{$product['slug']}")) ?>"><?= e(t('admin.view_in_shop')) ?></a>
<?php endif ?>
</div>
<?php if (!$isNew && !array_filter($product['variants'], static fn($v) => $v['status'] === 'active')): ?>
<p class="alert alert-info"><?= e(t('admin.no_active_variant')) ?></p>
<?php endif ?>
<form class="panel form" method="post" action="<?= e(url($isNew ? '/admin/products' : "/admin/products/{$product['id']}")) ?>">
    <?= csrf_field() ?><?= $isNew ? '' : method_field('PUT') ?>
    <h2><?= e(t('admin.general')) ?></h2>
    <div class="form-grid">
        <?= $text('product_name', 150, 'name') ?>
        <?= field('slug', ['value' => $value('slug'), 'hint' => t('admin.slug_hint'), 'attrs' => ['maxlength' => 170]]) ?>
        <?= field('brand_id', ['type' => 'select', 'required' => true, 'value' => $value('brand_id'), 'options' => ['' => '–'] + array_column($brands, 'name', 'id')]) ?>
        <?= field('released_at', ['type' => 'date', 'required' => true, 'value' => $value('released_at')]) ?>
        <?= field('status', ['type' => 'select', 'required' => true, 'value' => $value('status', 'active'), 'options' => ['active' => t('status.active'), 'hidden' => t('status.hidden')]]) ?>
    </div>
    <h2><?= e(t('shop.specs')) ?></h2>
    <div class="form-grid">
        <?= field('screen_inches', ['label' => t('fields.screen_inches') . ' (″)', 'type' => 'number', 'required' => true, 'value' => $value('screen_inches'), 'attrs' => ['min' => 1, 'max' => 20, 'step' => '0.1']]) ?>
        <?= $text('screen_type', 80) ?>
        <?= $text('chip', 80) ?>
        <?= $number('ram_gb', 1, 64) ?>
        <?= $number('battery_mah', 500, 20000, ' (mAh)') ?>
        <?= $text('rear_camera', 120) ?>
        <?= $text('front_camera', 80) ?>
        <?= $text('os', 60) ?>
        <?= $number('weight_g', 50, 1000, ' (g)') ?>
    </div>
    <h2><?= e(t('shop.description')) ?></h2>
    <p class="hint"><?= e(t('admin.description_hint')) ?></p>
<?php if (field_error('descriptions')): ?>
    <p class="field-error"><?= e(field_error('descriptions')) ?></p>
<?php endif ?>
<?php foreach (Config::get('app.locales') as $code => $name): ?>
    <div class="field">
        <label for="desc-<?= e($code) ?>"><?= e($name) ?></label>
        <textarea id="desc-<?= e($code) ?>" name="descriptions[<?= e($code) ?>]" lang="<?= e($code) ?>" rows="3" maxlength="5000"<?= $code === 'vi' ? ' required' : '' ?>><?= e($descriptions[$code] ?? '') ?></textarea>
    </div>
<?php endforeach ?>
    <button class="btn btn-primary"><?= e(t('common.save')) ?></button>
</form>

<?php if ($isNew): ?>
<p class="hint"><?= e(t('admin.variants_after_save')) ?></p>
<?php else: ?>
<section class="panel" id="variants">
    <h2><?= e(t('admin.variants')) ?></h2>
<?php if ($product['variants']): ?>
    <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('admin.variants')) ?>">
    <table class="data">
        <thead><tr>
            <th scope="col">SKU</th><th scope="col"><?= e(t('fields.color_id')) ?></th><th scope="col"><?= e(t('fields.storage_gb')) ?></th>
            <th scope="col"><?= e(t('fields.price')) ?> (₫)</th><th scope="col"><?= e(t('fields.status')) ?></th><th scope="col" class="num"><?= e(t('fields.stock')) ?></th><th scope="col"><?= e(t('common.actions')) ?></th>
        </tr></thead>
        <tbody>
<?php foreach ($product['variants'] as $v): ?>
            <tr>
                <td><?= e($v['sku']) ?></td>
                <td><?= component('swatch', ['hex' => $colors[$v['color_id']]['hex']]) ?> <?= e($colors[$v['color_id']]['name']) ?></td>
                <td><?= e(storage_text($v['storage_gb'])) ?></td>
                <td><input form="variant-<?= $v['id'] ?>" type="number" name="price" value="<?= $v['price'] ?>" min="1000" max="1000000000" step="1000" required aria-label="<?= e(t('fields.price') . ' ' . $v['sku']) ?>"></td>
                <td><select form="variant-<?= $v['id'] ?>" name="status" aria-label="<?= e(t('fields.status') . ' ' . $v['sku']) ?>">
<?php foreach (['active', 'hidden'] as $status): ?>
                    <option value="<?= $status ?>"<?= $status === $v['status'] ? ' selected' : '' ?>><?= e(t("status.{$status}")) ?></option>
<?php endforeach ?>
                </select></td>
                <td class="num"><a href="<?= e(url("/admin/stock/{$v['id']}")) ?>" aria-label="<?= e(t('admin.adjust_stock') . ' ' . $v['sku']) ?>"><?= num($v['stock']) ?></a></td>
                <td class="row-actions">
                    <form id="variant-<?= $v['id'] ?>" method="post" action="<?= e(url("/admin/variants/{$v['id']}")) ?>"><?= csrf_field() . method_field('PUT') ?><button class="btn btn-small"><?= e(t('common.save')) ?></button></form>
                    <form method="post" action="<?= e(url("/admin/variants/{$v['id']}")) ?>" data-confirm="<?= e(t('admin.confirm_delete', ['name' => $v['sku']])) ?>"><?= csrf_field() . method_field('DELETE') ?><button class="btn btn-small btn-danger"><?= e(t('common.delete')) ?></button></form>
                </td>
            </tr>
<?php endforeach ?>
        </tbody>
    </table>
    </div>
<?php endif ?>
    <form class="form" method="post" action="<?= e(url("/admin/products/{$product['id']}/variants")) ?>">
        <?= csrf_field() ?>
        <h3><?= e(t('admin.add_variant')) ?></h3>
        <div class="form-grid">
            <?= field('color_id', ['type' => 'select', 'required' => true, 'options' => ['' => '–'] + array_column($colors, 'name', 'id')]) ?>
            <?= field('storage_gb', ['type' => 'select', 'required' => true, 'value' => 128, 'options' => array_combine([64, 128, 256, 512, 1024], array_map('storage_text', [64, 128, 256, 512, 1024]))]) ?>
            <?= field('price', ['label' => t('fields.price') . ' (₫)', 'type' => 'number', 'required' => true, 'attrs' => ['min' => 1000, 'max' => 1000000000, 'step' => 1000]]) ?>
            <?= field('stock', ['type' => 'number', 'required' => true, 'value' => 0, 'attrs' => ['min' => 0, 'max' => 100000]]) ?>
            <?= field('sku', ['hint' => t('admin.sku_hint'), 'attrs' => ['maxlength' => 60]]) ?>
        </div>
        <button class="btn btn-primary"><?= e(t('admin.add_variant')) ?></button>
    </form>
</section>

<section class="panel" id="images">
    <h2><?= e(t('admin.images')) ?></h2>
    <p class="hint"><?= e(t('admin.images_hint')) ?></p>
<?php if ($product['images']): ?>
    <ul class="image-list">
<?php foreach ($product['images'] as $i => $image):
    $color = $image['color_id'] ? $colors[$image['color_id']]['name'] : t('admin.all_colors'); ?>
        <li>
            <img src="<?= e(product_image($image['path'])) ?>" alt="<?= e(t('shop.image_n', ['n' => $i + 1])) ?>" width="140" height="140" loading="lazy">
            <span><?= e($color) ?><?= $i === 0 ? ' · ' . e(t('admin.primary')) : '' ?></span>
<?php if ($i > 0): ?>
            <form method="post" action="<?= e(url("/admin/images/{$image['id']}")) ?>"><?= csrf_field() . method_field('PUT') ?><button class="btn btn-small"><?= e(t('admin.make_primary')) ?></button></form>
<?php endif ?>
            <form method="post" action="<?= e(url("/admin/images/{$image['id']}")) ?>" data-confirm="<?= e(t('admin.confirm_delete', ['name' => t('shop.image_n', ['n' => $i + 1])])) ?>"><?= csrf_field() . method_field('DELETE') ?><button class="btn btn-small btn-danger"><?= e(t('common.delete')) ?></button></form>
        </li>
<?php endforeach ?>
    </ul>
<?php endif ?>
    <form class="form" method="post" enctype="multipart/form-data" action="<?= e(url("/admin/products/{$product['id']}/images")) ?>">
        <?= csrf_field() ?>
        <h3><?= e(t('admin.add_image')) ?></h3>
        <div class="form-grid">
            <?= field('image', ['type' => 'file', 'required' => true, 'hint' => t('admin.upload_hint', ['n' => intdiv(Config::get('security.upload_max_bytes'), 1048576)]), 'attrs' => ['accept' => 'image/jpeg,image/png,image/webp']]) ?>
            <?= field('image_color_id', ['type' => 'select', 'hideOptional' => true, 'options' => ['' => t('admin.all_colors')] + array_column($colors, 'name', 'id')]) ?>
        </div>
        <button class="btn btn-primary"><?= e(t('admin.add_image')) ?></button>
    </form>
</section>

<section class="panel">
    <h2><?= e(t('admin.delete_product')) ?></h2>
    <p class="hint"><?= e(t('admin.delete_product_hint')) ?></p>
    <form method="post" action="<?= e(url("/admin/products/{$product['id']}")) ?>" data-confirm="<?= e(t('admin.confirm_delete', ['name' => $product['name']])) ?>"><?= csrf_field() . method_field('DELETE') ?><button class="btn btn-danger"><?= e(t('admin.delete_product')) ?></button></form>
</section>
<?php endif ?>
