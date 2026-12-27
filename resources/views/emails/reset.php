<!doctype html>
<html lang="<?= e(App\Core\Lang::locale()) ?>">
<body style="font-family: Arial, sans-serif; color: #101828; line-height: 1.6;">
<p><?= e(t('mail.hello', ['name' => $name])) ?></p>
<p><?= e(t('mail.reset_text', ['n' => $minutes])) ?></p>
<p><a href="<?= e($link) ?>" style="display: inline-block; padding: 12px 20px; background: #1257d6; color: #ffffff; text-decoration: none; border-radius: 8px;"><?= e(t('mail.reset_button')) ?></a></p>
<p><?= e($link) ?></p>
<p><?= e(t('mail.reset_ignore')) ?></p>
<p>PhoneStore</p>
</body>
</html>
