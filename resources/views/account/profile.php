<?php
use App\Core\Config;

$title = t('account.profile');
$robots = 'noindex';
$min = Config::get('security.password_min');
?>
<h1><?= e($title) ?></h1>
<?= component('account-nav', ['active' => 'profile']) ?>
<div class="two-col">
    <form class="panel form" method="post" action="<?= e(url('/account/profile')) ?>">
        <?= csrf_field() . method_field('PUT') ?>
        <h2><?= e(t('account.contact_info')) ?></h2>
        <div class="field"><span class="label"><?= e(t('fields.email')) ?></span><p><?= e($user['email']) ?></p></div>
        <?= field('name', ['required' => true, 'value' => $user['name'], 'attrs' => ['maxlength' => 100, 'autocomplete' => 'name']]) ?>
        <?= field('phone', ['type' => 'tel', 'value' => $user['phone'], 'attrs' => ['maxlength' => 20, 'autocomplete' => 'tel']]) ?>
        <?= field('address', ['type' => 'textarea', 'rows' => 2, 'value' => $user['address'], 'hint' => t('shop.address_hint'), 'attrs' => ['maxlength' => 255, 'autocomplete' => 'street-address']]) ?>
        <button class="btn btn-primary"><?= e(t('common.save')) ?></button>
    </form>
    <form class="panel form" method="post" action="<?= e(url('/account/password')) ?>">
        <?= csrf_field() . method_field('PUT') ?>
        <h2><?= e(t('account.change_password')) ?></h2>
        <p class="hint"><?= e(t('account.password_note')) ?></p>
        <?= field('current_password', ['type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'current-password']]) ?>
        <?= field('password', ['type' => 'password', 'required' => true, 'label' => t('fields.new_password'), 'hint' => t('auth.password_hint', ['n' => $min]), 'attrs' => ['autocomplete' => 'new-password', 'minlength' => $min]]) ?>
        <?= field('password_confirmation', ['type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'new-password', 'data-same' => 'f-password']]) ?>
        <button class="btn btn-primary"><?= e(t('account.change_password')) ?></button>
    </form>
</div>
