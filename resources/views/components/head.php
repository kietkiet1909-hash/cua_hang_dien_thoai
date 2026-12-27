<?php
use App\Core\Config;
use App\Core\Lang;

$pageTitle = isset($title) ? $title . ' | ' . Config::get('app.name') : t('common.site_title');
$pageDescription = $description ?? t('common.site_description');
$styles ??= [];
?>
<!doctype html>
<html lang="<?= e(Lang::locale()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDescription) ?>">
<?php if (!empty($robots)): ?>
<meta name="robots" content="<?= e($robots) ?>">
<?php endif ?>
<?php if (!empty($canonical)): ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e(Config::get('app.name')) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDescription) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<?php if (!empty($ogImage)): ?>
<meta property="og:image" content="<?= e($ogImage) ?>">
<?php endif ?>
<?php endif ?>
<link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>" type="image/svg+xml">
<?php foreach (['base', ...$styles] as $style): ?>
<link rel="stylesheet" href="<?= e(asset("css/{$style}.css")) ?>">
<?php endforeach ?>
</head>
