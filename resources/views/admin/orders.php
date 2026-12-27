<?php $title = t('admin.orders'); ?>
<h1><?= e($title) ?></h1>
<nav class="tabs" aria-label="<?= e(t('fields.status')) ?>">
    <a href="<?= e(query_with(['status' => null])) ?>"<?= $filters['status'] === '' ? ' aria-current="page"' : '' ?>><?= e(t('common.all')) ?> (<?= num(array_sum($counts)) ?>)</a>
<?php foreach ($counts as $status => $n): ?>
    <a href="<?= e(query_with(['status' => $status])) ?>"<?= $filters['status'] === $status ? ' aria-current="page"' : '' ?>><?= e(t("status.{$status}")) ?> (<?= num($n) ?>)</a>
<?php endforeach ?>
</nav>
<form class="toolbar">
    <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
    <label><?= e(t('common.search')) ?><input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="<?= e(t('admin.order_search_hint')) ?>"></label>
    <label><?= e(t('common.from_date')) ?><input type="date" name="from" value="<?= e($filters['from']) ?>"></label>
    <label><?= e(t('common.to_date')) ?><input type="date" name="to" value="<?= e($filters['to']) ?>"></label>
    <label><?= e(t('common.sort')) ?>
        <select name="sort">
<?php foreach (['newest', 'oldest', 'total_desc', 'total_asc'] as $key): ?>
            <option value="<?= $key ?>"<?= $key === $sort ? ' selected' : '' ?>><?= e(t("admin.sort_{$key}")) ?></option>
<?php endforeach ?>
        </select>
    </label>
    <button class="btn btn-primary"><?= e(t('common.apply')) ?></button>
    <a class="btn" href="<?= e(url('/admin/orders')) ?>"><?= e(t('common.reset')) ?></a>
</form>
<?php if (!$result['items']): ?>
<p class="empty"><?= e(t('common.no_data')) ?></p>
<?php else: ?>
<div class="table-scroll" tabindex="0" role="region" aria-label="<?= e($title) ?>">
<table class="data">
    <thead><tr>
        <th scope="col"><?= e(t('admin.code')) ?></th><th scope="col"><?= e(t('fields.recipient_name')) ?></th><th scope="col"><?= e(t('admin.product')) ?></th>
        <th scope="col" class="num"><?= e(t('shop.total')) ?></th><th scope="col"><?= e(t('fields.status')) ?></th>
    </tr></thead>
    <tbody>
<?php foreach ($result['items'] as $o): ?>
        <tr>
            <td><a href="<?= e(url("/admin/orders/{$o['code']}")) ?>"><?= e($o['code']) ?></a><small><?= e(fmt_datetime($o['created_at'])) ?></small></td>
            <td><?= e($o['recipient_name']) ?><small><?= e($o['recipient_phone']) ?></small></td>
            <td><?= e($o['first_name']) ?><small><?= e(t('account.item_count', ['n' => num((int) $o['quantity'])])) ?></small></td>
            <td class="num"><?= e(money($o['total'])) ?></td>
            <td><?= component('status', ['status' => $o['status']]) ?></td>
        </tr>
<?php endforeach ?>
    </tbody>
</table>
</div>
<?= component('pagination', ['r' => $result]) ?>
<?php endif ?>
