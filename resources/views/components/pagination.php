<?php
// $r = kết quả của Controller::paged(); $anchor tùy chọn.
if ($r['lastPage'] <= 1) {
    return;
}
$anchor ??= '';
$pages = array_filter(
    array_unique([1, $r['page'] - 1, $r['page'], $r['page'] + 1, $r['lastPage']]),
    static fn($p) => $p >= 1 && $p <= $r['lastPage'],
);
sort($pages);
$last = 0;
?>
<nav class="pagination" aria-label="<?= e(t('common.pagination')) ?>">
<?php if ($r['page'] > 1): ?>
    <a rel="prev" href="<?= e(query_with(['page' => $r['page'] - 1]) . $anchor) ?>"><?= e(t('common.previous')) ?></a>
<?php endif ?>
<?php foreach ($pages as $p): ?>
<?php if ($p > $last + 1): ?>
    <span aria-hidden="true">…</span>
<?php endif ?>
    <a href="<?= e(query_with(['page' => $p === 1 ? null : $p]) . $anchor) ?>"<?= $p === $r['page'] ? ' aria-current="page"' : '' ?>><?= num($p) ?></a>
<?php $last = $p; endforeach ?>
<?php if ($r['page'] < $r['lastPage']): ?>
    <a rel="next" href="<?= e(query_with(['page' => $r['page'] + 1]) . $anchor) ?>"><?= e(t('common.next')) ?></a>
<?php endif ?>
</nav>
