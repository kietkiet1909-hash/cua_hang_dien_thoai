<?php
use App\Core\Session;

$errors = Session::flashed('errors', []);
foreach (['success', 'info', 'error'] as $type):
    $message = Session::flashed($type);
    if (!$message) {
        continue;
    }
?>
<div class="alert alert-<?= $type ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
    <?= icon($type === 'error' ? 'warning' : 'check') ?>
    <div>
        <p><?= e($message) ?></p>
<?php if ($type === 'error' && $errors): ?>
        <ul>
<?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
<?php endforeach ?>
        </ul>
<?php endif ?>
    </div>
</div>
<?php endforeach ?>
