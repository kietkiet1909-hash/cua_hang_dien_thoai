<?php
use App\Core\Auth;

$title = $product['name'];
$description = mb_strimwidth(preg_replace('/\s+/u', ' ', $product['description']), 0, 158, '…');
$canonical = abs_url("/products/{$product['slug']}");

// Mỗi màu / dung lượng dẫn tới phiên bản gần nhất với lựa chọn hiện tại.
$colors = $storages = [];
foreach ($product['variants'] as $v) {
    if (!isset($colors[$v['color_id']]) || $v['storage_gb'] === $selected['storage_gb']) {
        $colors[$v['color_id']] = $v;
    }
    if (!isset($storages[$v['storage_gb']]) || $v['color_id'] === $selected['color_id']) {
        $storages[$v['storage_gb']] = $v;
    }
}
$images = $product['images'];
usort($images, static fn($a, $b) => ($b['color_id'] === $selected['color_id']) <=> ($a['color_id'] === $selected['color_id']));
$main = $images[0]['path'] ?? null;
$ogImage = $main ? abs_url($main) : null;
$link = static fn(int $id) => url("/products/{$product['slug']}", ['v' => $id]);
$variantName = $selected['color']['name'] . ', ' . storage_text($selected['storage_gb']);
?>
<nav class="breadcrumb" aria-label="<?= e(t('common.breadcrumb')) ?>">
    <a href="<?= e(url('/')) ?>"><?= e(t('common.home')) ?></a>
    <a href="<?= e(url('/products')) ?>"><?= e(t('shop.phones')) ?></a>
    <a href="<?= e(url('/products', ['brand' => [$product['brand_slug']]])) ?>"><?= e($product['brand']) ?></a>
    <span aria-current="page"><?= e($product['name']) ?></span>
</nav>
<div class="product" id="buy-box" data-swap>
    <div class="gallery">
        <div class="gallery-main"><img id="main-image" src="<?= e(product_image($main)) ?>" alt="<?= e("{$product['name']}, {$variantName}") ?>" width="640" height="640"></div>
<?php if (count($images) > 1): ?>
        <ul class="thumbs">
<?php foreach ($images as $i => $image): ?>
            <li><a href="<?= e(product_image($image['path'])) ?>" data-thumb<?= $i === 0 ? ' aria-current="true"' : '' ?>><img src="<?= e(product_image($image['path'])) ?>" alt="<?= e(t('shop.image_n', ['n' => $i + 1])) ?>" width="80" height="80" loading="lazy"></a></li>
<?php endforeach ?>
        </ul>
<?php endif ?>
    </div>
    <div class="product-info">
        <p class="card-brand"><?= e($product['brand']) ?></p>
        <h1><?= e($product['name']) ?></h1>
<?php if ($product['rating_count']): ?>
        <p><a class="rating-link" href="#reviews"><?= component('stars', ['rating' => $product['rating']]) ?> <?= num($product['rating']) ?> (<?= num($product['rating_count']) ?>)</a></p>
<?php endif ?>
        <p class="price price-large"><?= e(money($selected['price'])) ?></p>
        <p><?= component('stock', ['stock' => $selected['stock']]) ?></p>

        <div class="options">
            <p id="opt-color"><?= e(t('fields.color_id')) ?>: <strong><?= e($selected['color']['name']) ?></strong></p>
            <ul aria-labelledby="opt-color">
<?php foreach ($colors as $id => $v): ?>
                <li><a class="option" data-variant="color-<?= $id ?>" href="<?= e($link($v['id'])) ?>"<?= $id === $selected['color_id'] ? ' aria-current="true"' : '' ?>><?= component('swatch', ['hex' => $v['color']['hex']]) ?><?= e($v['color']['name']) ?></a></li>
<?php endforeach ?>
            </ul>
        </div>
        <div class="options">
            <p id="opt-storage"><?= e(t('fields.storage_gb')) ?>: <strong><?= e(storage_text($selected['storage_gb'])) ?></strong></p>
            <ul aria-labelledby="opt-storage">
<?php foreach ($storages as $gb => $v): ?>
                <li><a class="option option-stack" data-variant="storage-<?= $gb ?>" href="<?= e($link($v['id'])) ?>"<?= $gb === $selected['storage_gb'] ? ' aria-current="true"' : '' ?>><?= e(storage_text($gb)) ?><small><?= e(money($v['price'])) ?></small></a></li>
<?php endforeach ?>
            </ul>
        </div>

<?php if ($selected['stock'] > 0): ?>
        <form class="buy" method="post" action="<?= e(url('/cart/add')) ?>" data-cart-add>
            <?= csrf_field() ?>
            <input type="hidden" name="variant_id" value="<?= $selected['id'] ?>">
            <label for="qty"><?= e(t('fields.quantity')) ?></label>
            <input type="number" id="qty" name="quantity" value="1" min="1" max="<?= $selected['stock'] ?>" required inputmode="numeric">
            <button class="btn btn-primary btn-large" name="buy" value="1"><?= e(t('shop.buy_now')) ?></button>
            <button class="btn btn-large"><?= icon('cart') ?><?= e(t('shop.add_to_cart')) ?></button>
        </form>
        <p class="hint"><?= e(t('shop.cod_note')) ?></p>
<?php else: ?>
        <p class="alert alert-info"><?= e(t('shop.variant_out')) ?></p>
<?php endif ?>
        <form method="post" action="<?= e(url('/compare/add')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
            <button class="btn-link"><?= icon('compare') ?><span><?= e(t('shop.compare_add')) ?></span></button>
        </form>
        <p class="hint">SKU: <?= e($selected['sku']) ?></p>
    </div>
</div>

<div class="product-detail">
    <section>
        <h2><?= e(t('shop.description')) ?></h2>
        <p class="prose"><?= nl2br(e($product['description'])) ?></p>
    </section>
    <section>
        <h2><?= e(t('shop.specs')) ?></h2>
        <table class="specs">
<?php foreach (spec_rows($product) as $label => $value): ?>
            <tr><th scope="row"><?= e($label) ?></th><td><?= e($value) ?></td></tr>
<?php endforeach ?>
        </table>
    </section>
</div>

<section id="reviews" class="reviews">
    <h2><?= e(t('shop.reviews')) ?><?php if ($product['rating_count']): ?> (<?= num($product['rating_count']) ?>)<?php endif ?></h2>
<?php if ($canReview): ?>
    <form class="panel form" method="post" action="<?= e(url("/products/{$product['slug']}/reviews")) ?>">
        <?= csrf_field() ?>
        <h3><?= e(t($myReview ? 'shop.review_edit' : 'shop.review_write')) ?></h3>
<?php if ($myReview && $myReview['status'] === 'hidden'): ?>
        <p class="hint"><?= e(t('shop.review_hidden')) ?></p>
<?php endif ?>
        <fieldset class="rating-input">
            <legend><?= e(t('fields.rating')) ?></legend>
<?php for ($i = 1; $i <= 5; $i++): ?>
            <label><input type="radio" name="rating" value="<?= $i ?>" required<?= (int) old('rating', $myReview['rating'] ?? 0) === $i ? ' checked' : '' ?>> <?= $i ?> <?= icon('star') ?></label>
<?php endfor ?>
        </fieldset>
        <?= field('comment', ['type' => 'textarea', 'value' => $myReview['comment'] ?? '', 'attrs' => ['maxlength' => 1000]]) ?>
        <button class="btn btn-primary"><?= e(t('shop.review_submit')) ?></button>
    </form>
<?php else: ?>
    <p class="hint"><?= e(t(Auth::user() ? 'shop.review_need_order' : 'shop.review_need_login')) ?></p>
<?php endif ?>
<?php if ($reviews): ?>
    <ul class="review-list">
<?php foreach ($reviews as $review): ?>
        <li>
            <p><strong><?= e($review['name']) ?></strong> <span class="hint"><?= e(fmt_date($review['created_at'])) ?></span></p>
            <?= component('stars', ['rating' => $review['rating']]) ?>
<?php if ($review['comment'] !== ''): ?>
            <p class="prose"><?= nl2br(e($review['comment'])) ?></p>
<?php endif ?>
        </li>
<?php endforeach ?>
    </ul>
    <?= component('pagination', ['r' => ['page' => $reviewPage, 'lastPage' => (int) ceil($product['rating_count'] / $reviewsPerPage)], 'anchor' => '#reviews']) ?>
<?php else: ?>
    <p><?= e(t('shop.no_reviews')) ?></p>
<?php endif ?>
</section>
