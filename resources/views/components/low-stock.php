<?php if (!$low['items']): ?>
<p class="hint"><?= e(t('admin.no_low_stock')) ?></p>
<?php else: ?>
<div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('admin.low_stock')) ?>">
<table class="data">
    <thead><tr><th scope="col"><?= e(t('admin.product')) ?></th><th scope="col">SKU</th><th scope="col" class="num"><?= e(t('fields.stock')) ?></th></tr></thead>
    <tbody>
<?php foreach ($low['items'] as $v): ?>
        <tr>
            <td><a href="<?= e(url("/admin/stock/{$v['id']}")) ?>"><?= e($v['product_name']) ?></a><small><?= e(App\Repositories\ColorRepository::name($v['color_id'])) ?>, <?= e(storage_text($v['storage_gb'])) ?></small></td>
            <td><?= e($v['sku']) ?></td>
            <td class="num"><?= component('stock', ['stock' => $v['stock']]) ?></td>
        </tr>
<?php endforeach ?>
    </tbody>
</table>
</div>
<?php if ($low['total'] > count($low['items'])): ?>
<p><a href="<?= e(url('/admin/stock', ['level' => 'low'])) ?>"><?= e(t('admin.view_all_n', ['n' => num($low['total'])])) ?></a></p>
<?php endif ?>
<?php endif ?>
