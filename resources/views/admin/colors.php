<?php
use App\Core\Config;

$title = t('admin.colors');
$locales = Config::get('app.locales');
$inputs = static function (string $prefix, string $hex, array $names, string $formId = '') use ($locales): string {
    $form = $formId ? ' form="' . $formId . '"' : '';
    $html = '<label>' . e(t('fields.hex')) . '<input type="color" name="hex" value="' . e($hex) . '" required' . $form . '></label>';
    foreach ($locales as $code => $name) {
        $html .= '<label>' . e($name) . '<input name="names[' . e($code) . ']" lang="' . e($code) . '" value="' . e($names[$code] ?? '') . '" maxlength="60"' . ($code === 'vi' ? ' required' : '') . $form . '></label>';
    }
    return $html;
};
?>
<h1><?= e($title) ?></h1>
<p class="hint"><?= e(t('admin.colors_hint')) ?></p>
<form class="panel form" method="post" action="<?= e(url('/admin/colors')) ?>">
    <?= csrf_field() ?>
    <h2><?= e(t('admin.add_color')) ?></h2>
    <div class="color-row"><?= $inputs('new', old('hex', '#1f2937'), old_map('names')) ?></div>
    <button class="btn btn-primary"><?= e(t('admin.add_color')) ?></button>
</form>
<ul class="color-list">
<?php foreach ($colors as $c): ?>
    <li class="panel">
        <form id="color-<?= $c['id'] ?>" class="form" method="post" action="<?= e(url("/admin/colors/{$c['id']}")) ?>">
            <?= csrf_field() . method_field('PUT') ?>
            <div class="color-row"><?= $inputs('c' . $c['id'], $c['hex'], $c['names'] ?? []) ?></div>
        </form>
        <div class="row-actions">
            <button class="btn btn-small" form="color-<?= $c['id'] ?>"><?= e(t('common.save')) ?></button>
<?php if (!$c['used']): ?>
            <form method="post" action="<?= e(url("/admin/colors/{$c['id']}")) ?>" data-confirm="<?= e(t('admin.confirm_delete', ['name' => $c['names']['vi'] ?? $c['hex']])) ?>"><?= csrf_field() . method_field('DELETE') ?><button class="btn btn-small btn-danger"><?= e(t('common.delete')) ?></button></form>
<?php else: ?>
            <span class="hint"><?= e(t('admin.used_by', ['n' => num($c['used'])])) ?></span>
<?php endif ?>
        </div>
    </li>
<?php endforeach ?>
</ul>
