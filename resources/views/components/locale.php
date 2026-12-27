<?php
use App\Core\Config;
use App\Core\Lang;
?>
<form class="locale" method="post" action="<?= e(url('/locale')) ?>">
    <?= csrf_field() ?>
    <label for="locale"><?= icon('globe') ?><span class="sr-only"><?= e(t('common.language')) ?></span></label>
    <select id="locale" name="locale" data-autosubmit>
<?php foreach (Config::get('app.locales') as $code => $name): ?>
        <option value="<?= e($code) ?>" lang="<?= e($code) ?>"<?= $code === Lang::locale() ? ' selected' : '' ?>><?= e($name) ?></option>
<?php endforeach ?>
    </select>
    <button class="btn btn-small no-js-only"><?= e(t('common.apply')) ?></button>
</form>
