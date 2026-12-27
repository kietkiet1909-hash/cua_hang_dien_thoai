<?php
use App\Core\Config;

$title = $filters['q'] !== '' ? t('shop.results_for', ['q' => $filters['q']]) : t('shop.phones');
$description = t('shop.products_description');
$filtered = $filters['q'] !== '' || $filters['brands'] || $filters['rams'] || $filters['storages'] || $filters['price_min'] || $filters['price_max'] || $filters['in_stock'];
$canonical = abs_url('/products', $result['page'] > 1 && !$filtered ? ['page' => $result['page']] : []);
if ($filtered) {
    $robots = 'noindex, follow';
}

$chips = [];
foreach ($facets['brands'] as $brand) {
    if (in_array($brand['slug'], $filters['brands'], true)) {
        $chips[$brand['name']] = query_with(['brand' => array_values(array_diff($filters['brands'], [$brand['slug']]))]);
    }
}
foreach ($filters['rams'] as $ram) {
    $chips["{$ram} GB RAM"] = query_with(['ram' => array_values(array_diff($filters['rams'], [$ram]))]);
}
foreach ($filters['storages'] as $gb) {
    $chips[storage_text($gb)] = query_with(['storage' => array_values(array_diff($filters['storages'], [$gb]))]);
}
if ($filters['price_min'] || $filters['price_max']) {
    $chips[price_range_text($filters['price_min'], $filters['price_max'])] = query_with(['price_min' => null, 'price_max' => null]);
}
if ($filters['in_stock']) {
    $chips[t('shop.in_stock_only')] = query_with(['in_stock' => null]);
}
?>
<h1><?= e($title) ?></h1>
<div class="catalog">
    <details class="filters" data-filters>
        <summary class="btn"><?= icon('filter') ?><?= e(t('shop.filters')) ?><?php if ($chips): ?> (<?= count($chips) ?>)<?php endif ?></summary>
        <form action="<?= e(url('/products')) ?>" data-filter-form>
            <input type="hidden" name="q" value="<?= e($filters['q']) ?>">
            <fieldset>
                <legend><?= e(t('fields.brand_id')) ?></legend>
<?php foreach ($facets['brands'] as $brand): ?>
                <label class="check"><input type="checkbox" name="brand[]" value="<?= e($brand['slug']) ?>"<?= in_array($brand['slug'], $filters['brands'], true) ? ' checked' : '' ?>> <?= e($brand['name']) ?></label>
<?php endforeach ?>
            </fieldset>
            <fieldset>
                <legend><?= e(t('shop.price_range')) ?></legend>
                <div class="price-inputs">
                    <label><span><?= e(t('shop.from')) ?></span><input type="number" name="price_min" min="0" step="100000" inputmode="numeric" value="<?= $filters['price_min'] ?: '' ?>" placeholder="0"></label>
                    <label><span><?= e(t('shop.to')) ?></span><input type="number" name="price_max" min="0" step="100000" inputmode="numeric" value="<?= $filters['price_max'] ?: '' ?>" placeholder="50000000"></label>
                </div>
                <ul class="price-links">
<?php foreach (Config::get('app.price_ranges') as [$min, $max]):
    $active = $filters['price_min'] === $min && $filters['price_max'] === $max; ?>
                    <li><a data-price="<?= $min ?>-<?= $max ?>" href="<?= e(query_with(['price_min' => $min ?: null, 'price_max' => $max ?: null])) ?>"<?= $active ? ' aria-current="true"' : '' ?>><?= e(price_range_text($min, $max)) ?></a></li>
<?php endforeach ?>
                </ul>
            </fieldset>
            <fieldset>
                <legend>RAM</legend>
<?php foreach ($facets['rams'] as $ram): ?>
                <label class="check"><input type="checkbox" name="ram[]" value="<?= $ram ?>"<?= in_array($ram, $filters['rams'], true) ? ' checked' : '' ?>> <?= $ram ?> GB</label>
<?php endforeach ?>
            </fieldset>
            <fieldset>
                <legend><?= e(t('fields.storage_gb')) ?></legend>
<?php foreach ($facets['storages'] as $gb): ?>
                <label class="check"><input type="checkbox" name="storage[]" value="<?= $gb ?>"<?= in_array($gb, $filters['storages'], true) ? ' checked' : '' ?>> <?= e(storage_text($gb)) ?></label>
<?php endforeach ?>
            </fieldset>
            <label class="check"><input type="checkbox" name="in_stock" value="1"<?= $filters['in_stock'] ? ' checked' : '' ?>> <?= e(t('shop.in_stock_only')) ?></label>
            <label class="sort-field"><span><?= e(t('common.sort')) ?></span>
                <select name="sort">
<?php foreach (['newest', 'price_asc', 'price_desc'] as $key): ?>
                    <option value="<?= $key ?>"<?= $key === $sort ? ' selected' : '' ?>><?= e(t("shop.sort_{$key}")) ?></option>
<?php endforeach ?>
                </select>
            </label>
            <p class="actions">
                <button class="btn btn-primary"><?= e(t('common.apply')) ?></button>
                <a class="btn" href="<?= e(url('/products')) ?>"><?= e(t('shop.clear_filters')) ?></a>
            </p>
        </form>
    </details>

    <section id="results" aria-live="polite" aria-busy="false">
        <p class="result-count"><?= e(t('shop.result_count', ['n' => num($result['total'])])) ?></p>
<?php if ($chips): ?>
        <ul class="chips chips-active">
<?php foreach ($chips as $text => $href): ?>
            <li><a href="<?= e($href) ?>" aria-label="<?= e(t('shop.remove_filter', ['name' => $text])) ?>"><?= e($text) ?><?= icon('close') ?></a></li>
<?php endforeach ?>
            <li><a href="<?= e(url('/products', $filters['q'] !== '' ? ['q' => $filters['q']] : [])) ?>"><?= e(t('shop.clear_filters')) ?></a></li>
        </ul>
<?php endif ?>
<?php if ($result['items']): ?>
        <ul class="grid grid-3"><?php foreach ($result['items'] as $p) { echo component('product-card', ['p' => $p]); } ?></ul>
        <?= component('pagination', ['r' => $result]) ?>
<?php else: ?>
        <div class="empty">
            <h2><?= e(t('shop.no_results')) ?></h2>
            <p><?= e(t('shop.no_results_hint')) ?></p>
            <p><a class="btn btn-primary" href="<?= e(url('/products')) ?>"><?= e(t('shop.view_all')) ?></a></p>
        </div>
<?php endif ?>
    </section>
</div>
