<?php $title = t('account.my_orders'); $robots = 'noindex'; ?>
<h1><?= e($title) ?></h1>
<?= component('account-nav', ['active' => 'orders']) ?>
<?php if (!$result['items']): ?>
<div class="empty">
    <h2><?= e(t('account.no_orders')) ?></h2>
    <p><a class="btn btn-primary" href="<?= e(url('/products')) ?>"><?= e(t('shop.view_all')) ?></a></p>
</div>
<?php else: ?>
<ul class="status-counts">
<?php foreach ($counts as $status => $n): ?>
    <li><strong><?= num($n) ?></strong> <?= e(t("status.{$status}")) ?></li>
<?php endforeach ?>
</ul>
<ul class="order-list">
<?php foreach ($result['items'] as $order): ?>
    <li class="panel">
        <div>
            <a class="order-code" href="<?= e(url("/account/orders/{$order['code']}")) ?>"><?= e($order['code']) ?></a>
            <p><?= e($order['first_name']) ?><?php if ($order['line_count'] > 1): ?> <?= e(t('account.and_more', ['n' => $order['line_count'] - 1])) ?><?php endif ?></p>
            <p class="hint"><?= e(fmt_datetime($order['created_at'])) ?> · <?= e(t('account.item_count', ['n' => num((int) $order['quantity'])])) ?></p>
        </div>
        <div class="order-side"><?= component('status', ['status' => $order['status']]) ?><strong><?= e(money($order['total'])) ?></strong></div>
    </li>
<?php endforeach ?>
</ul>
<?= component('pagination', ['r' => $result]) ?>
<?php endif ?>
