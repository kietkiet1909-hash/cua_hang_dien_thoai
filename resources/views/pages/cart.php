<?php
$title = t('shop.cart');
$robots = 'noindex';
?>
<h1><?= e($title) ?></h1>
<?php if (!$cart['lines']): ?>
<div class="empty">
    <h2><?= e(t('shop.cart_empty')) ?></h2>
    <p><a class="btn btn-primary" href="<?= e(url('/products')) ?>"><?= e(t('shop.view_all')) ?></a></p>
</div>
<?php else: ?>
<div class="cart">
    <ul class="cart-lines">
<?php foreach ($cart['lines'] as $line):
    $href = url("/products/{$line['slug']}", ['v' => $line['id']]); ?>
        <li class="cart-line" data-line="<?= $line['id'] ?>">
            <img src="<?= e(product_image($line['image'])) ?>" alt="" width="96" height="96">
            <div>
                <h2><a href="<?= e($href) ?>"><?= e($line['name']) ?></a></h2>
                <p class="hint"><?= e(App\Repositories\ColorRepository::name($line['color_id'])) ?>, <?= e(storage_text($line['storage_gb'])) ?> · <?= e(money($line['price'])) ?></p>
                <p class="field-error" data-problem<?= $line['problem'] ? '' : ' hidden' ?>><?= $line['problem'] ? e(t("shop.cart_{$line['problem']}", ['n' => $line['stock']])) : '' ?></p>
            </div>
            <form class="qty" method="post" action="<?= e(url('/cart/update')) ?>" data-cart-qty>
                <?= csrf_field() ?>
                <input type="hidden" name="variant_id" value="<?= $line['id'] ?>">
                <label class="sr-only" for="qty-<?= $line['id'] ?>"><?= e(t('fields.quantity') . ': ' . $line['name']) ?></label>
                <input type="number" id="qty-<?= $line['id'] ?>" name="quantity" value="<?= $line['quantity'] ?>" min="1" max="<?= max(1, $line['stock']) ?>" required inputmode="numeric"<?= $line['available'] && $line['stock'] ? '' : ' disabled' ?>>
                <button class="btn btn-small no-js-only"><?= e(t('common.update')) ?></button>
            </form>
            <p class="line-total" data-line-total><?= e(money($line['line_total'])) ?></p>
            <form method="post" action="<?= e(url('/cart/remove')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="variant_id" value="<?= $line['id'] ?>">
                <button class="btn-link" aria-label="<?= e(t('common.remove') . ': ' . $line['name']) ?>"><?= icon('close') ?></button>
            </form>
        </li>
<?php endforeach ?>
    </ul>
    <aside class="panel summary">
        <h2><?= e(t('shop.order_summary')) ?></h2>
        <p class="summary-row"><span><?= e(t('shop.shipping')) ?></span><span><?= e(t('shop.free')) ?></span></p>
        <p class="summary-row summary-total"><span><?= e(t('shop.total')) ?></span><strong data-cart-total><?= e(money($cart['total'])) ?></strong></p>
        <a class="btn btn-primary btn-large btn-block" href="<?= e(url('/checkout')) ?>" data-checkout<?= $cart['ok'] ? '' : ' hidden' ?>><?= e(t('shop.checkout')) ?></a>
        <p class="alert alert-error" data-cart-blocked<?= $cart['ok'] ? ' hidden' : '' ?>><?= e(t('messages.cart_has_problems')) ?></p>
        <p class="hint"><?= e(t('shop.cod_note')) ?></p>
    </aside>
</div>
<?php endif ?>
