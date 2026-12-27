<?php
// Phần chung của trang đơn hàng phía khách và phía cửa hàng. $staff = true thì hiện người thao tác và SKU.
$steps = ['pending', 'confirmed', 'shipping', 'completed'];
$position = array_search($order['status'], $steps, true);
?>
<?php if ($position !== false): ?>
<ol class="steps">
<?php foreach ($steps as $i => $step): ?>
    <li class="<?= $i <= $position ? 'done' : '' ?>"<?= $i === $position ? ' aria-current="step"' : '' ?>><?= e(t("status.{$step}")) ?></li>
<?php endforeach ?>
</ol>
<?php endif ?>
<section class="panel">
    <h2><?= e(t('account.items')) ?></h2>
    <ul class="summary-lines">
<?php foreach ($order['items'] as $item): ?>
        <li>
            <img src="<?= e(product_image($item['image'])) ?>" alt="" width="64" height="64">
            <span>
<?php if ($item['product_status'] === 'active'): ?>
                <a href="<?= e(url("/products/{$item['slug']}")) ?>"><?= e($item['product_name']) ?></a>
<?php else: ?>
                <?= e($item['product_name']) ?>
<?php endif ?>
                <small><?= e(App\Repositories\ColorRepository::name($item['color_id'])) ?>, <?= e(storage_text($item['storage_gb'])) ?><?= $staff ? ' · ' . e($item['sku']) : '' ?></small>
                <small><?= e(money($item['unit_price'])) ?> × <?= num($item['quantity']) ?></small>
<?php if (!$staff && $order['status'] === 'completed' && $item['product_status'] === 'active'): ?>
                <a href="<?= e(url("/products/{$item['slug']}#reviews")) ?>"><?= e(t('shop.review_write')) ?></a>
<?php endif ?>
            </span>
            <span><?= e(money($item['unit_price'] * $item['quantity'])) ?></span>
        </li>
<?php endforeach ?>
    </ul>
    <p class="summary-row"><span><?= e(t('shop.shipping')) ?></span><span><?= e(t('shop.free')) ?></span></p>
    <p class="summary-row summary-total"><span><?= e(t('shop.total')) ?></span><strong><?= e(money($order['total'])) ?></strong></p>
</section>
<div class="two-col">
    <section class="panel">
        <h2><?= e(t('shop.delivery_info')) ?></h2>
        <dl class="info">
            <dt><?= e(t('fields.recipient_name')) ?></dt><dd><?= e($order['recipient_name']) ?></dd>
            <dt><?= e(t('fields.recipient_phone')) ?></dt><dd><?= e($order['recipient_phone']) ?></dd>
            <dt><?= e(t('fields.recipient_address')) ?></dt><dd><?= nl2br(e($order['recipient_address'])) ?></dd>
<?php if ($order['note']): ?>
            <dt><?= e(t('fields.note')) ?></dt><dd><?= nl2br(e($order['note'])) ?></dd>
<?php endif ?>
            <dt><?= e(t('shop.payment')) ?></dt><dd><?= e(t('shop.cod')) ?></dd>
        </dl>
    </section>
    <section class="panel">
        <h2><?= e(t('account.history')) ?></h2>
        <ol class="history">
<?php foreach ($order['history'] as $h): ?>
            <li>
                <strong><?= e(t("status.{$h['to_status']}")) ?></strong>
                <span class="hint"><?= e(fmt_datetime($h['created_at'])) ?><?= $staff ? ' · ' . e($h['user_name']) : '' ?></span>
<?php if ($h['note']): ?>
                <p><?= e($h['note']) ?></p>
<?php endif ?>
            </li>
<?php endforeach ?>
        </ol>
    </section>
</div>
