<?php $title = t('account.order_title', ['code' => $order['code']]); ?>
<nav class="breadcrumb" aria-label="<?= e(t('common.breadcrumb')) ?>"><a href="<?= e(url('/admin/orders')) ?>"><?= e(t('admin.orders')) ?></a><span aria-current="page"><?= e($order['code']) ?></span></nav>
<div class="section-head">
    <h1><?= e($title) ?></h1>
    <?= component('status', ['status' => $order['status']]) ?>
</div>
<p class="hint"><?= e(t('account.placed_at', ['time' => fmt_datetime($order['created_at'])])) ?> · <?= e(t('admin.account')) ?>: <?= e($order['customer_name']) ?> (<?= e($order['customer_email']) ?>)</p>
<?php if ($next): ?>
<section class="panel order-actions">
<?php foreach ($next as $to):
    $cancel = $to === 'cancelled'; ?>
    <form class="form" method="post" action="<?= e(url("/admin/orders/{$order['code']}/status")) ?>" data-confirm="<?= e(t("admin.confirm_{$to}")) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="from" value="<?= e($order['status']) ?>">
        <input type="hidden" name="to" value="<?= e($to) ?>">
        <?= field('status_note', ['id' => "note-{$to}", 'label' => t($cancel ? 'admin.cancel_reason' : 'fields.status_note'), 'required' => $cancel, 'attrs' => ['maxlength' => 255]]) ?>
        <button class="btn <?= $cancel ? 'btn-danger' : 'btn-primary' ?>"><?= e(t("admin.action_{$to}")) ?></button>
    </form>
<?php endforeach ?>
</section>
<?php endif ?>
<?= component('order-body', ['order' => $order, 'staff' => true]) ?>
