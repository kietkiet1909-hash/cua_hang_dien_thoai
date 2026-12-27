<?php $title = t('admin.dashboard'); ?>
<h1><?= e($title) ?></h1>
<?php if ($revenue): ?>
<ul class="stats stats-2">
    <li><span><?= e(t('admin.revenue_this_month')) ?></span><strong><?= e(money($revenue['current']['revenue'])) ?></strong><small><?= e(t('admin.completed_n', ['n' => num($revenue['current']['orders'])])) ?></small></li>
    <li><span><?= e(t('admin.revenue_last_month')) ?></span><strong><?= e(money($revenue['previous']['revenue'])) ?></strong><small><?= e(t('admin.completed_n', ['n' => num($revenue['previous']['orders'])])) ?></small></li>
</ul>
<p class="hint"><?= e(t('admin.revenue_definition')) ?> <a href="<?= e(url('/admin/reports')) ?>"><?= e(t('admin.reports')) ?></a></p>
<?php endif ?>
<h2><?= e(t('admin.orders_by_status')) ?></h2>
<ul class="stats">
<?php foreach ($counts as $status => $n): ?>
    <li><a href="<?= e(url('/admin/orders', ['status' => $status])) ?>"><span><?= e(t("status.{$status}")) ?></span><strong><?= num($n) ?></strong></a></li>
<?php endforeach ?>
</ul>
<div class="two-col">
    <section class="panel">
        <h2><?= e(t('admin.waiting_orders')) ?></h2>
<?php if (!$pending): ?>
        <p class="hint"><?= e(t('admin.no_waiting_orders')) ?></p>
<?php else: ?>
        <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('admin.waiting_orders')) ?>">
        <table class="data">
            <thead><tr><th scope="col"><?= e(t('admin.code')) ?></th><th scope="col"><?= e(t('fields.recipient_name')) ?></th><th scope="col" class="num"><?= e(t('shop.total')) ?></th></tr></thead>
            <tbody>
<?php foreach ($pending as $o): ?>
                <tr>
                    <td><a href="<?= e(url("/admin/orders/{$o['code']}")) ?>"><?= e($o['code']) ?></a><small><?= e(fmt_datetime($o['created_at'])) ?></small></td>
                    <td><?= e($o['recipient_name']) ?></td>
                    <td class="num"><?= e(money($o['total'])) ?></td>
                </tr>
<?php endforeach ?>
            </tbody>
        </table>
        </div>
<?php endif ?>
    </section>
    <section class="panel">
        <h2><?= e(t('admin.low_stock')) ?></h2>
        <p class="hint"><?= e(t('admin.low_stock_definition', ['n' => $threshold])) ?></p>
        <?= component('low-stock', ['low' => $low]) ?>
    </section>
</div>
