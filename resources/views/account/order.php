<?php $title = t('account.order_title', ['code' => $order['code']]); $robots = 'noindex'; ?>
<nav class="breadcrumb" aria-label="<?= e(t('common.breadcrumb')) ?>">
    <a href="<?= e(url('/account/orders')) ?>"><?= e(t('account.my_orders')) ?></a>
    <span aria-current="page"><?= e($order['code']) ?></span>
</nav>
<div class="section-head">
    <h1><?= e($title) ?></h1>
    <?= component('status', ['status' => $order['status']]) ?>
</div>
<p class="hint"><?= e(t('account.placed_at', ['time' => fmt_datetime($order['created_at'])])) ?></p>
<?= component('order-body', ['order' => $order, 'staff' => false]) ?>
<?php if ($order['status'] === 'pending'): ?>
<form class="panel form" method="post" action="<?= e(url("/account/orders/{$order['code']}/cancel")) ?>" data-confirm="<?= e(t('account.cancel_confirm')) ?>">
    <?= csrf_field() ?>
    <h2><?= e(t('account.cancel_order')) ?></h2>
    <p class="hint"><?= e(t('account.cancel_note')) ?></p>
    <?= field('reason', ['attrs' => ['maxlength' => 255]]) ?>
    <button class="btn btn-danger"><?= e(t('account.cancel_order')) ?></button>
</form>
<?php endif ?>
