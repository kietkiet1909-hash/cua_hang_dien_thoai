<?php $title = t('admin.users'); ?>
<div class="section-head"><h1><?= e($title) ?></h1><a class="btn btn-primary" href="<?= e(url('/admin/users/create')) ?>"><?= e(t('admin.add_user')) ?></a></div>
<form class="toolbar">
    <label><?= e(t('common.search')) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('admin.user_search_hint')) ?>"></label>
    <label><?= e(t('fields.role')) ?>
        <select name="role">
<?php foreach (['', 'customer', 'staff', 'admin'] as $key): ?>
            <option value="<?= $key ?>"<?= $key === $role ? ' selected' : '' ?>><?= e($key === '' ? t('common.all') : t("roles.{$key}")) ?></option>
<?php endforeach ?>
        </select>
    </label>
    <label><?= e(t('fields.status')) ?>
        <select name="status">
<?php foreach (['' => t('common.all'), 'active' => t('status.user_active'), 'locked' => t('status.locked')] as $key => $text): ?>
            <option value="<?= $key ?>"<?= $key === $status ? ' selected' : '' ?>><?= e($text) ?></option>
<?php endforeach ?>
        </select>
    </label>
    <button class="btn btn-primary"><?= e(t('common.apply')) ?></button>
    <a class="btn" href="<?= e(url('/admin/users')) ?>"><?= e(t('common.reset')) ?></a>
</form>
<?php if (!$result['items']): ?>
<p class="empty"><?= e(t('common.no_data')) ?></p>
<?php else: ?>
<div class="table-scroll" tabindex="0" role="region" aria-label="<?= e($title) ?>">
<table class="data">
    <thead><tr><th scope="col"><?= e(t('fields.name')) ?></th><th scope="col"><?= e(t('fields.phone')) ?></th><th scope="col"><?= e(t('fields.role')) ?></th><th scope="col"><?= e(t('fields.status')) ?></th><th scope="col"><?= e(t('admin.last_login')) ?></th></tr></thead>
    <tbody>
<?php foreach ($result['items'] as $u): ?>
        <tr>
            <td><a href="<?= e(url("/admin/users/{$u['id']}/edit")) ?>"><?= e($u['name']) ?></a><small><?= e($u['email']) ?></small></td>
            <td><?= e($u['phone'] ?? '') ?></td>
            <td><?= e(t("roles.{$u['role']}")) ?></td>
            <td><?= component('status', ['status' => $u['status'] === 'active' ? 'user_active' : 'locked']) ?></td>
            <td><?= e(fmt_datetime($u['last_login_at'])) ?: '–' ?></td>
        </tr>
<?php endforeach ?>
    </tbody>
</table>
</div>
<?= component('pagination', ['r' => $result]) ?>
<?php endif ?>
