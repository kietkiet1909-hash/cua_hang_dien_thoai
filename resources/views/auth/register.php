<?php
use App\Core\Config;

$title = t('auth.register');
$robots = 'noindex';
$min = Config::get('security.password_min');
?>
<section class="auth panel form">
    <h1><?= e($title) ?></h1>
    <form method="post" action="<?= e(url('/register')) ?>">
        <?= csrf_field() ?>
        <?= field('name', ['required' => true, 'attrs' => ['autocomplete' => 'name', 'maxlength' => 100]]) ?>
        <?= field('email', ['type' => 'email', 'required' => true, 'attrs' => ['autocomplete' => 'username', 'maxlength' => 190]]) ?>
        <?= field('password', ['type' => 'password', 'required' => true, 'hint' => t('auth.password_hint', ['n' => $min]), 'attrs' => ['autocomplete' => 'new-password', 'minlength' => $min]]) ?>
        <?= field('password_confirmation', ['type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'new-password', 'data-same' => 'f-password']]) ?>
        <button class="btn btn-primary btn-large btn-block"><?= e($title) ?></button>
    </form>
    <p><?= e(t('auth.have_account')) ?> <a href="<?= e(url('/login')) ?>"><?= e(t('auth.login')) ?></a></p>
</section>
