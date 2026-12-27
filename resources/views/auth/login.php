<?php $title = t('auth.login'); $robots = 'noindex'; ?>
<section class="auth panel form">
    <h1><?= e($title) ?></h1>
    <form method="post" action="<?= e(url('/login')) ?>">
        <?= csrf_field() ?>
        <?= field('email', ['type' => 'email', 'required' => true, 'attrs' => ['autocomplete' => 'username', 'maxlength' => 190]]) ?>
        <?= field('password', ['type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'current-password']]) ?>
        <button class="btn btn-primary btn-large btn-block"><?= e($title) ?></button>
    </form>
    <p><a href="<?= e(url('/forgot-password')) ?>"><?= e(t('auth.forgot')) ?></a></p>
    <p><?= e(t('auth.no_account')) ?> <a href="<?= e(url('/register')) ?>"><?= e(t('auth.register')) ?></a></p>
</section>
