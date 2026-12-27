<?php $title = t('admin.reviews'); ?>
<h1><?= e($title) ?></h1>
<form class="toolbar">
    <label><?= e(t('common.search')) ?><input type="search" name="q" value="<?= e($q) ?>"></label>
    <label><?= e(t('fields.status')) ?>
        <select name="status">
<?php foreach (['' => t('common.all'), 'visible' => t('status.visible'), 'hidden' => t('status.review_hidden')] as $key => $text): ?>
            <option value="<?= $key ?>"<?= $key === $status ? ' selected' : '' ?>><?= e($text) ?></option>
<?php endforeach ?>
        </select>
    </label>
    <label><?= e(t('fields.rating')) ?>
        <select name="rating"><option value=""><?= e(t('common.all')) ?></option>
<?php for ($i = 5; $i >= 1; $i--): ?>
            <option value="<?= $i ?>"<?= $i === $rating ? ' selected' : '' ?>><?= $i ?> ★</option>
<?php endfor ?>
        </select>
    </label>
    <button class="btn btn-primary"><?= e(t('common.apply')) ?></button>
    <a class="btn" href="<?= e(url('/admin/reviews')) ?>"><?= e(t('common.reset')) ?></a>
</form>
<?php if (!$result['items']): ?>
<p class="empty"><?= e(t('common.no_data')) ?></p>
<?php else: ?>
<div class="table-scroll" tabindex="0" role="region" aria-label="<?= e($title) ?>">
<table class="data">
    <thead><tr><th scope="col"><?= e(t('admin.product')) ?></th><th scope="col"><?= e(t('admin.customer')) ?></th><th scope="col"><?= e(t('fields.comment')) ?></th><th scope="col"><?= e(t('fields.status')) ?></th><th scope="col"><?= e(t('common.actions')) ?></th></tr></thead>
    <tbody>
<?php foreach ($result['items'] as $r):
    $visible = $r['status'] === 'visible'; ?>
        <tr>
            <td><a href="<?= e(url("/products/{$r['slug']}#reviews")) ?>"><?= e($r['product_name']) ?></a></td>
            <td><?= e($r['user_name']) ?><small><?= e(fmt_date($r['created_at'])) ?></small></td>
            <td class="wide"><?= component('stars', ['rating' => $r['rating']]) ?><small><?= e($r['comment']) ?></small></td>
            <td><?= component('status', ['status' => $visible ? 'visible' : 'review_hidden']) ?></td>
            <td><form method="post" action="<?= e(url("/admin/reviews/{$r['id']}")) ?>"><?= csrf_field() . method_field('PUT') ?><input type="hidden" name="status" value="<?= $visible ? 'hidden' : 'visible' ?>"><button class="btn btn-small"><?= e(t($visible ? 'admin.hide' : 'admin.show')) ?></button></form></td>
        </tr>
<?php endforeach ?>
    </tbody>
</table>
</div>
<?= component('pagination', ['r' => $result]) ?>
<?php endif ?>
