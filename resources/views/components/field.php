<?php
$type = $o['type'] ?? 'text';
$id = $o['id'] ?? 'f-' . $name;
$label = $o['label'] ?? t("fields.{$name}");
$required = $o['required'] ?? false;
$error = field_error($name);
$value = $type === 'password' ? '' : old($name, $o['value'] ?? '');
$describedBy = trim(($error ? "{$id}-error " : '') . (isset($o['hint']) ? "{$id}-hint" : ''));
$attrs = ['id' => $id, 'name' => $name] + ($o['attrs'] ?? []);
if ($required) {
    $attrs['required'] = true;
}
if ($error) {
    $attrs['aria-invalid'] = 'true';
}
if ($describedBy !== '') {
    $attrs['aria-describedby'] = $describedBy;
}
$html = '';
foreach ($attrs as $key => $attr) {
    $html .= $attr === true ? " {$key}" : " {$key}=\"" . e($attr) . '"';
}
?>
<div class="field<?= $error ? ' has-error' : '' ?>">
    <label for="<?= e($id) ?>"><?= e($label) ?><?php if (!$required && empty($o['hideOptional'])): ?> <span class="optional">(<?= e(t('common.optional')) ?>)</span><?php endif ?></label>
<?php if ($type === 'select'): ?>
    <select<?= $html ?>>
<?php foreach ($o['options'] as $key => $text): ?>
        <option value="<?= e($key) ?>"<?= (string) $key === (string) $value ? ' selected' : '' ?>><?= e($text) ?></option>
<?php endforeach ?>
    </select>
<?php elseif ($type === 'textarea'): ?>
    <textarea<?= $html ?> rows="<?= (int) ($o['rows'] ?? 3) ?>"><?= e($value) ?></textarea>
<?php else: ?>
    <input type="<?= e($type) ?>" value="<?= e($value) ?>"<?= $html ?>>
<?php endif ?>
<?php if (isset($o['hint'])): ?>
    <p class="hint" id="<?= e($id) ?>-hint"><?= e($o['hint']) ?></p>
<?php endif ?>
<?php if ($error): ?>
    <p class="field-error" id="<?= e($id) ?>-error"><?= e($error) ?></p>
<?php endif ?>
</div>
