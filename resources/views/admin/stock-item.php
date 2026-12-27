<?php $title = $variant['product_name']; ?>
<nav class="breadcrumb" aria-label="<?= e(t('common.breadcrumb')) ?>"><a href="<?= e(url('/admin/stock')) ?>"><?= e(t('admin.stock')) ?></a><span aria-current="page"><?= e($variant['sku']) ?></span></nav>
<h1><?= e($title) ?></h1>
<p class="hint"><?= e(App\Repositories\ColorRepository::name($variant['color_id'])) ?>, <?= e(storage_text($variant['storage_gb'])) ?> · <?= e($variant['sku']) ?> · <?= e(money($variant['price'])) ?></p>
<div class="two-col">
    <section class="panel">
        <h2><?= e(t('admin.current_stock')) ?></h2>
        <p class="big-number"><?= num($variant['stock']) ?></p>
        <?= component('stock', ['stock' => $variant['stock']]) ?>
    </section>
    <form class="panel form" method="post" action="<?= e(url("/admin/stock/{$variant['id']}")) ?>">
        <?= csrf_field() ?>
        <h2><?= e(t('admin.adjust_stock')) ?></h2>
        <?= field('delta', ['type' => 'number', 'required' => true, 'hint' => t('admin.delta_hint'), 'attrs' => ['min' => max(-10000, -$variant['stock']), 'max' => 10000, 'step' => 1]]) ?>
        <?= field('stock_note', ['required' => true, 'attrs' => ['maxlength' => 255]]) ?>
        <button class="btn btn-primary"><?= e(t('common.save')) ?></button>
    </form>
</div>
<h2><?= e(t('admin.stock_history')) ?></h2>
<?php if (!$result['items']): ?>
<p class="empty"><?= e(t('common.no_data')) ?></p>
<?php else: ?>
<div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('admin.stock_history')) ?>">
<table class="data">
    <thead><tr>
        <th scope="col"><?= e(t('common.time')) ?></th><th scope="col"><?= e(t('admin.reason')) ?></th><th scope="col" class="num"><?= e(t('fields.delta')) ?></th>
        <th scope="col" class="num"><?= e(t('admin.stock_after')) ?></th><th scope="col"><?= e(t('admin.by')) ?></th>
    </tr></thead>
    <tbody>
<?php foreach ($result['items'] as $m): ?>
        <tr>
            <td><?= e(fmt_datetime($m['created_at'])) ?></td>
            <td><?= e(t("admin.reason_{$m['reason']}")) ?><?php if ($m['order_code']): ?> <a href="<?= e(url("/admin/orders/{$m['order_code']}")) ?>"><?= e($m['order_code']) ?></a><?php endif ?><?php if ($m['note']): ?><small><?= e($m['note']) ?></small><?php endif ?></td>
            <td class="num"><?= $m['delta'] > 0 ? '+' : '−' ?><?= num(abs($m['delta'])) ?></td>
            <td class="num"><?= num($m['stock_after']) ?></td>
            <td><?= e($m['user_name'] ?? '') ?></td>
        </tr>
<?php endforeach ?>
    </tbody>
</table>
</div>
<?= component('pagination', ['r' => $result]) ?>
<?php endif ?>
