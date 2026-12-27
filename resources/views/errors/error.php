<?php
$known = in_array($code, [400, 403, 404, 405, 500], true) ? $code : 500;
$title = t("errors.{$known}_title");
$robots = 'noindex';
?>
<section class="empty">
    <p class="error-code"><?= $code ?></p>
    <h1><?= e($title) ?></h1>
    <p><?= e(t("errors.{$known}_text")) ?></p>
<?php if (!empty($errorId)): ?>
    <p><?= e(t('errors.reference', ['id' => $errorId])) ?></p>
<?php endif ?>
<?php if (!empty($debug)): ?>
    <pre class="debug"><?= e($debug) ?></pre>
<?php endif ?>
    <p class="actions">
        <a class="btn btn-primary" href="<?= e(url('/')) ?>"><?= e(t('errors.home')) ?></a>
        <a class="btn" href="<?= e(url('/products')) ?>"><?= e(t('shop.phones')) ?></a>
    </p>
</section>
