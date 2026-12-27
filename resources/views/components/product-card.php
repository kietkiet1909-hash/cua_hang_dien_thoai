<?php $compared = in_array($p['id'], App\Core\Session::get('compare', []), true); ?>
<li class="card">
    <a class="card-image" href="<?= e(url("/products/{$p['slug']}")) ?>" tabindex="-1" aria-hidden="true">
        <img src="<?= e(product_image($p['image'])) ?>" alt="" width="400" height="400" loading="lazy">
    </a>
    <div class="card-body">
        <p class="card-brand"><?= e($p['brand']) ?></p>
        <h3><a href="<?= e(url("/products/{$p['slug']}")) ?>"><?= e($p['name']) ?></a></h3>
        <p class="card-specs"><?= e($p['ram_gb']) ?> GB RAM · <?= num((float) $p['screen_inches']) ?>″</p>
        <p class="card-colors">
<?php foreach (array_slice($p['colors'], 0, 5) as $color): ?>
            <?= component('swatch', ['hex' => $color['hex'], 'label' => $color['name']]) ?>
<?php endforeach ?>
        </p>
        <p class="price"><span class="price-from"><?= e(t('shop.price_from')) ?></span> <?= e(money($p['price_from'])) ?></p>
        <div class="card-foot">
            <?= component('stock', ['stock' => $p['stock_total']]) ?>
<?php if ($p['rating_count']): ?>
            <span class="card-rating"><?= icon('star') ?><?= num($p['rating']) ?> (<?= num($p['rating_count']) ?>)</span>
<?php endif ?>
        </div>
        <form method="post" action="<?= e(url($compared ? '/compare/remove' : '/compare/add')) ?>" data-compare="<?= $compared ? 'on' : 'off' ?>" data-add="<?= e(url('/compare/add')) ?>" data-remove="<?= e(url('/compare/remove')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
            <button class="btn-link" aria-label="<?= e(t($compared ? 'shop.compare_remove' : 'shop.compare_add') . ': ' . $p['name']) ?>"><?= icon('compare') ?><span><?= e(t($compared ? 'shop.compare_remove' : 'shop.compare_add')) ?></span></button>
        </form>
    </div>
</li>
