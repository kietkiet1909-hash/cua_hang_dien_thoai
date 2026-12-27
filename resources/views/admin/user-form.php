<?php
use App\Core\Auth;
use App\Core\Config;

$isNew = $user === null;
$self = !$isNew && $user['id'] === Auth::id();
$title = $isNew ? t('admin.add_user') : $user['name'];
$roles = ['customer' => t('roles.customer'), 'staff' => t('roles.staff'), 'admin' => t('roles.admin')];
$min = Config::get('security.password_min');
?>
<nav class="breadcrumb" aria-label="<?= e(t('common.breadcrumb')) ?>"><a href="<?= e(url('/admin/users')) ?>"><?= e(t('admin.users')) ?></a><span aria-current="page"><?= e($title) ?></span></nav>
<h1><?= e($title) ?></h1>
<form class="panel form form-narrow" method="post" action="<?= e(url($isNew ? '/admin/users' : "/admin/users/{$user['id']}")) ?>">
    <?= csrf_field() ?><?= $isNew ? '' : method_field('PUT') ?>
    <?= field('name', ['required' => true, 'value' => $user['name'] ?? '', 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
<?php if ($isNew): ?>
    <?= field('email', ['type' => 'email', 'required' => true, 'attrs' => ['maxlength' => 190, 'autocomplete' => 'off']]) ?>
<?php else: ?>
    <div class="field"><span class="label"><?= e(t('fields.email')) ?></span><p><?= e($user['email']) ?></p></div>
<?php endif ?>
    <?= field('phone', ['type' => 'tel', 'value' => $user['phone'] ?? '', 'attrs' => ['maxlength' => 20, 'autocomplete' => 'off']]) ?>
<?php if ($self): ?>
    <input type="hidden" name="role" value="<?= e($user['role']) ?>"><input type="hidden" name="status" value="<?= e($user['status']) ?>">
    <p class="hint"><?= e(t('messages.cannot_change_self')) ?></p>
<?php else: ?>
    <?= field('role', ['type' => 'select', 'required' => true, 'value' => $user['role'] ?? 'staff', 'options' => $roles]) ?>
<?php if (!$isNew): ?>
    <?= field('status', ['type' => 'select', 'required' => true, 'value' => $user['status'], 'hint' => t('admin.lock_hint'), 'options' => ['active' => t('status.user_active'), 'locked' => t('status.locked')]]) ?>
<?php endif ?>
<?php endif ?>
<?php if ($isNew): ?>
    <?= field('password', ['type' => 'password', 'required' => true, 'hint' => t('auth.password_hint', ['n' => $min]) . ' ' . t('admin.initial_password_hint'), 'attrs' => ['minlength' => $min, 'autocomplete' => 'new-password']]) ?>
<?php endif ?>
    <button class="btn btn-primary"><?= e(t('common.save')) ?></button>
</form>
