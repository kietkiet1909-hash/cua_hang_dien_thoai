<?= '<?xml version="1.0" encoding="UTF-8"?>' . "\n" ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<url><loc><?= e(abs_url('/')) ?></loc></url>
<url><loc><?= e(abs_url('/products')) ?></loc></url>
<?php foreach ($products as $p): ?>
<url><loc><?= e(abs_url("/products/{$p['slug']}")) ?></loc><lastmod><?= substr($p['updated_at'], 0, 10) ?></lastmod></url>
<?php endforeach ?>
</urlset>
