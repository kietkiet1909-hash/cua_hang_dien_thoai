<?php $title = t('admin.audit'); ?>
<h1><?= e($title) ?></h1>
<form class="toolbar">
    <label><?= e(t('common.search')) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('admin.audit_search_hint')) ?>"></label>
    <button class="btn btn-primary"><?= e(t('common.apply')) ?></button>
    <a class="btn" href="<?= e(url('/admin/audit')) ?>"><?= e(t('common.reset')) ?></a>
</form>
<?php if (!$result['items']): ?>
<p class="empty"><?= e(t('common.no_data')) ?></p>
<?php else: ?>
<div class="table-scroll" tabindex="0" role="region" aria-label="<?= e($title) ?>">
<table class="data">
    <thead><tr><th scope="col"><?= e(t('common.time')) ?></th><th scope="col"><?= e(t('admin.by')) ?></th><th scope="col"><?= e(t('admin.action')) ?></th><th scope="col"><?= e(t('admin.details')) ?></th><th scope="col">IP</th></tr></thead>
    <tbody>
<?php foreach ($result['items'] as $a): ?>
        <tr>
            <td><?= e(fmt_datetime($a['created_at'])) ?></td>
            <td><?= e($a['user_name'] ?? 'CLI') ?></td>
            <td><?= e(t('audit.' . $a['action'])) ?><small><?= e($a['entity']) ?> <?= e($a['entity_id'] ?? '') ?></small></td>
            <td class="wide"><?= e($a['details'] ?? '') ?></td>
            <td><?= e($a['ip'] ?? '') ?></td>
        </tr>
<?php endforeach ?>
    </tbody>
</table>
</div>
<?= component('pagination', ['r' => $result]) ?>
<?php endif ?>
