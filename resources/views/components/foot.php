<?php
use App\Core\Lang;
use App\Core\Session;

$config = ['csrf' => Session::csrfToken(), 'suggest' => url('/api/suggest'), 't' => Lang::group('js', Lang::locale()) + Lang::group('js', 'vi')];
?>
<dialog class="dialog" id="confirm-dialog" aria-labelledby="confirm-text">
    <p id="confirm-text"></p>
    <div class="dialog-actions">
        <button type="button" class="btn" data-dialog-cancel><?= e(t('common.go_back')) ?></button>
        <button type="button" class="btn btn-danger" data-dialog-ok><?= e(t('common.confirm')) ?></button>
    </div>
</dialog>
<div class="toasts" id="toasts" role="status" aria-live="polite"></div>
<script type="application/json" id="app-config"><?= json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
<?php foreach (['app', ...($scripts ?? [])] as $script): ?>
<script src="<?= e(asset("js/{$script}.js")) ?>" defer></script>
<?php endforeach ?>
</body>
</html>
