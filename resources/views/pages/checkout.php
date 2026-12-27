<?php
$title = t('shop.checkout');
$robots = 'noindex';
?>
<h1><?= e($title) ?></h1>
<div class="cart">
    <form class="panel form" id="checkout-form" method="post" action="<?= e(url('/checkout')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="checkout_key" value="<?= e($key) ?>">
        <input type="hidden" name="expected_total" value="<?= $cart['total'] ?>">
        <h2><?= e(t('shop.delivery_info')) ?></h2>
        <?= field('recipient_name', ['required' => true, 'value' => $user['name'], 'attrs' => ['maxlength' => 100, 'autocomplete' => 'name']]) ?>
        <?= field('recipient_phone', ['required' => true, 'type' => 'tel', 'value' => $user['phone'], 'hint' => t('shop.phone_hint'), 'attrs' => ['maxlength' => 20, 'autocomplete' => 'tel']]) ?>
        <?= field('recipient_address', ['required' => true, 'type' => 'textarea', 'rows' => 2, 'value' => $user['address'], 'hint' => t('shop.address_hint'), 'attrs' => ['minlength' => 10, 'maxlength' => 255, 'autocomplete' => 'street-address']]) ?>
        <?= field('note', ['type' => 'textarea', 'rows' => 2, 'attrs' => ['maxlength' => 500]]) ?>
        <h2><?= e(t('shop.payment')) ?></h2>
        <p class="cod"><?= icon('check') ?> <?= e(t('shop.cod')) ?></p>
    </form>
    <aside class="panel summary">
        <h2><?= e(t('shop.order_summary')) ?></h2>
        <ul class="summary-lines">
<?php foreach ($cart['lines'] as $line): ?>
            <li>
                <img src="<?= e(product_image($line['image'])) ?>" alt="" width="56" height="56">
                <span><?= e($line['name']) ?><small><?= e(App\Repositories\ColorRepository::name($line['color_id'])) ?>, <?= e(storage_text($line['storage_gb'])) ?> × <?= num($line['quantity']) ?></small></span>
                <span><?= e(money($line['line_total'])) ?></span>
            </li>
<?php endforeach ?>
        </ul>
        <p class="summary-row"><span><?= e(t('shop.shipping')) ?></span><span><?= e(t('shop.free')) ?></span></p>
        <p class="summary-row summary-total"><span><?= e(t('shop.total')) ?></span><strong><?= e(money($cart['total'])) ?></strong></p>
        <button class="btn btn-primary btn-large btn-block" form="checkout-form"><?= e(t('shop.place_order')) ?></button>
        <p><a href="<?= e(url('/cart')) ?>"><?= e(t('shop.back_to_cart')) ?></a></p>
    </aside>
</div>
