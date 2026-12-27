<?php $title = t('auth.forgot'); $robots = 'noindex'; ?>
<section class="auth panel form">
    <h1><?= e($title) ?></h1>
    <p><?= e(t('auth.forgot_text')) ?></p>
    <form method="post" action="<?= e(url('/forgot-password')) ?>">
        <?= csrf_field() ?>
        <?= field('email', ['type' => 'email', 'required' => true, 'attrs' => ['autocomplete' => 'username', 'maxlength' => 190]]) ?>
        <button class="btn btn-primary btn-large btn-block"><?= e(t('auth.send_link')) ?></button>
    </form>
    <p><a href="<?= e(url('/login')) ?>"><?= e(t('auth.back_to_login')) ?></a></p>
</section>
