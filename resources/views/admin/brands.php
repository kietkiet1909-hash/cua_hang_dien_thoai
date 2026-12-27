<?php $title = t('admin.brands'); ?>
<h1><?= e($title) ?></h1>
<form class="panel form form-inline" method="post" action="<?= e(url('/admin/brands')) ?>">
    <?= csrf_field() ?>
    <?= field('brand_name', ['required' => true, 'attrs' => ['maxlength' => 80]]) ?>
    <button class="btn btn-primary"><?= e(t('admin.add_brand')) ?></button>
</form>
<?php if (!$brands): ?>
<p class="empty"><?= e(t('common.no_data')) ?></p>
<?php else: ?>
<div class="table-scroll" tabindex="0" role="region" aria-label="<?= e($title) ?>">
<table class="data">
    <thead><tr><th scope="col"><?= e(t('fields.brand_name')) ?></th><th scope="col">Slug</th><th scope="col" class="num"><?= e(t('admin.products')) ?></th><th scope="col"><?= e(t('common.actions')) ?></th></tr></thead>
    <tbody>
<?php foreach ($brands as $b): ?>
        <tr>
            <td><input form="brand-<?= $b['id'] ?>" name="brand_name" value="<?= e($b['name']) ?>" maxlength="80" required aria-label="<?= e(t('fields.brand_name') . ': ' . $b['name']) ?>"></td>
            <td><?= e($b['slug']) ?></td>
            <td class="num"><?= num($b['used']) ?></td>
            <td class="row-actions">
                <form id="brand-<?= $b['id'] ?>" method="post" action="<?= e(url("/admin/brands/{$b['id']}")) ?>"><?= csrf_field() . method_field('PUT') ?><button class="btn btn-small"><?= e(t('common.save')) ?></button></form>
<?php if (!$b['used']): ?>
                <form method="post" action="<?= e(url("/admin/brands/{$b['id']}")) ?>" data-confirm="<?= e(t('admin.confirm_delete', ['name' => $b['name']])) ?>"><?= csrf_field() . method_field('DELETE') ?><button class="btn btn-small btn-danger"><?= e(t('common.delete')) ?></button></form>
<?php endif ?>
            </td>
        </tr>
<?php endforeach ?>
    </tbody>
</table>
</div>
<?php endif ?>
