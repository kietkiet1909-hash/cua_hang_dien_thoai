<?php $title = t('admin.stock'); ?>
<h1><?= e($title) ?></h1>
<form class="toolbar">
    <label><?= e(t('common.search')) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('admin.stock_search_hint')) ?>"></label>
    <label><?= e(t('admin.stock_level')) ?>
        <select name="level">
<?php foreach (['' => t('common.all'), 'low' => t('admin.low_stock') . " (≤ {$threshold})", 'out' => t('shop.stock_out')] as $key => $text): ?>
            <option value="<?= $key ?>"<?= $key === $level ? ' selected' : '' ?>><?= e($text) ?></option>
<?php endforeach ?>
        </select>
    </label>
    <button class="btn btn-primary"><?= e(t('common.apply')) ?></button>
    <a class="btn" href="<?= e(url('/admin/stock')) ?>"><?= e(t('common.reset')) ?></a>
</form>
<?php if (!$result['items']): ?>
<p class="empty"><?= e(t('common.no_data')) ?></p>
<?php else: ?>
<div class="table-scroll" tabindex="0" role="region" aria-label="<?= e($title) ?>">
<table class="data">
    <thead><tr>
        <th scope="col"><?= e(t('admin.product')) ?></th><th scope="col">SKU</th><th scope="col" class="num"><?= e(t('fields.price')) ?></th>
        <th scope="col" class="num"><?= e(t('fields.stock')) ?></th><th scope="col"><?= e(t('fields.status')) ?></th><th scope="col"><span class="sr-only"><?= e(t('common.actions')) ?></span></th>
    </tr></thead>
    <tbody>
<?php foreach ($result['items'] as $v):
    $active = $v['status'] === 'active' && $v['product_status'] === 'active'; ?>
        <tr>
            <td><?= e($v['product_name']) ?><small><?= e(App\Repositories\ColorRepository::name($v['color_id'])) ?>, <?= e(storage_text($v['storage_gb'])) ?></small></td>
            <td><?= e($v['sku']) ?></td>
            <td class="num"><?= e(money($v['price'])) ?></td>
            <td class="num"><strong><?= num($v['stock']) ?></strong><?php if ($v['stock'] <= $threshold): ?> <?= component('stock', ['stock' => $v['stock']]) ?><?php endif ?></td>
            <td><?= component('status', ['status' => $active ? 'active' : 'hidden']) ?></td>
            <td><a class="btn btn-small" href="<?= e(url("/admin/stock/{$v['id']}")) ?>" aria-label="<?= e(t('admin.adjust_stock') . ': ' . $v['sku']) ?>"><?= e(t('admin.adjust_stock')) ?></a></td>
        </tr>
<?php endforeach ?>
    </tbody>
</table>
</div>
<?= component('pagination', ['r' => $result]) ?>
<?php endif ?>
