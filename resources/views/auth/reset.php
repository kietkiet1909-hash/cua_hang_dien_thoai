<?php
use App\Core\Config;

$title = t('auth.reset');
$robots = 'noindex';
$min = Config::get('security.password_min');
?>
<section class="auth panel form">
    <h1><?= e($title) ?></h1>
<?php if ($valid): ?>
    <form method="post" action="<?= e(url('/reset-password')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <?= field('password', ['type' => 'password', 'required' => true, 'label' => t('fields.new_password'), 'hint' => t('auth.password_hint', ['n' => $min]), 'attrs' => ['autocomplete' => 'new-password', 'minlength' => $min]]) ?>
        <?= field('password_confirmation', ['type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'new-password', 'data-same' => 'f-password']]) ?>
        <button class="btn btn-primary btn-large btn-block"><?= e(t('common.save')) ?></button>
    </form>
<?php else: ?>
    <p><?= e(t('messages.reset_invalid')) ?></p>
    <p><a class="btn btn-primary" href="<?= e(url('/forgot-password')) ?>"><?= e(t('auth.send_link')) ?></a></p>
<?php endif ?>
</section>
