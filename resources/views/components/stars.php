<span class="stars" role="img" aria-label="<?= e(t('shop.stars_label', ['n' => is_float($rating) ? num($rating) : $rating])) ?>">
<?php for ($i = 1; $i <= 5; $i++): ?>
    <span class="<?= $i <= round($rating) ? 'on' : 'off' ?>"><?= icon('star') ?></span>
<?php endfor ?>
</span>
