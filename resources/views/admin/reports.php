<?php
$title = t('admin.reports');
$total = array_sum(array_column($months, 'revenue'));
$orders = array_sum(array_column($months, 'orders'));

// Trục Y tính bằng triệu đồng, làm tròn đến một bước đẹp (1, 2, 5 × 10^n), tối đa 5 vạch.
$peak = max(array_column($months, 'revenue')) / 1_000_000;
$step = 1;
if ($peak > 0) {
    $raw = $peak / 4;
    $power = 10 ** floor(log10($raw));
    foreach ([1, 2, 5, 10] as $factor) {
        if ($factor * $power >= $raw) {
            $step = $factor * $power;
            break;
        }
    }
}
$top = max($step, ceil($peak / $step) * $step);
[$w, $h, $left, $bottom, $head] = [760, 280, 56, 28, 22];
$plot = $h - $bottom - $head;
$slot = ($w - $left) / 12;
$y = static fn(float $million) => round($head + $plot * (1 - $million / $top), 1);
?>
<h1><?= e($title) ?></h1>
<form class="toolbar">
    <label><?= e(t('admin.year')) ?>
        <select name="year" data-autosubmit>
<?php foreach ($years as $option): ?>
            <option value="<?= $option ?>"<?= $option === $year ? ' selected' : '' ?>><?= $option ?></option>
<?php endforeach ?>
        </select>
    </label>
    <button class="btn btn-primary no-js-only"><?= e(t('common.apply')) ?></button>
</form>
<ul class="stats stats-2">
    <li><span><?= e(t('admin.revenue_year', ['year' => $year])) ?></span><strong><?= e(money($total)) ?></strong></li>
    <li><span><?= e(t('admin.completed_orders')) ?></span><strong><?= num($orders) ?></strong></li>
</ul>
<p class="hint"><?= e(t('admin.revenue_definition')) ?></p>

<section class="panel">
    <h2><?= e(t('admin.revenue_by_month', ['year' => $year])) ?></h2>
<?php if ($total === 0): ?>
    <p class="empty"><?= e(t('admin.no_revenue')) ?></p>
<?php else: ?>
    <p class="hint"><?= e(t('admin.axis_million')) ?></p>
    <div class="chart" data-chart>
        <svg viewBox="0 0 <?= $w ?> <?= $h ?>" role="group" aria-label="<?= e(t('admin.revenue_by_month', ['year' => $year])) ?>">
<?php for ($tick = 0.0; $tick <= $top + $step / 100; $tick += $step): ?>
            <line class="grid-line" x1="<?= $left ?>" x2="<?= $w ?>" y1="<?= $y($tick) ?>" y2="<?= $y($tick) ?>"/>
            <text class="axis" x="<?= $left - 8 ?>" y="<?= $y($tick) + 4 ?>" text-anchor="end"><?= $step < 1 ? num((float) $tick) : num((int) round($tick)) ?></text>
<?php endfor ?>
<?php foreach ($months as $m => $data):
    $x = round($left + $slot * ($m - 1) + ($slot - 20) / 2, 1);
    $barTop = $y($data['revenue'] / 1_000_000);
    $base = $y(0);
    $r = min(4, max(0, $base - $barTop));
    $label = t('admin.month_label', ['m' => $m, 'year' => $year]);
    $detail = t('admin.completed_n', ['n' => num($data['orders'])]);
    $isPeak = $data['revenue'] > 0 && $data['revenue'] === max(array_column($months, 'revenue')); ?>
            <g class="bar" tabindex="0" role="img" aria-label="<?= e("{$label}: " . money($data['revenue']) . ", {$detail}") ?>" data-value="<?= e(money($data['revenue'])) ?>" data-label="<?= e($label) ?>" data-detail="<?= e($detail) ?>">
                <rect class="hit" x="<?= round($left + $slot * ($m - 1), 1) ?>" y="<?= $head ?>" width="<?= round($slot, 1) ?>" height="<?= $plot ?>"/>
<?php if ($data['revenue'] > 0): ?>
                <path class="mark" d="M<?= $x ?> <?= $base ?>V<?= $barTop + $r ?>q0 -<?= $r ?> <?= $r ?> -<?= $r ?>h<?= 20 - 2 * $r ?>q<?= $r ?> 0 <?= $r ?> <?= $r ?>V<?= $base ?>z"/>
<?php endif ?>
<?php if ($isPeak): ?>
                <text class="bar-label" x="<?= $x + 10 ?>" y="<?= $barTop - 7 ?>" text-anchor="middle"><?= num($data['revenue'] / 1_000_000) ?></text>
<?php endif ?>
                <text class="axis" x="<?= $x + 10 ?>" y="<?= $h - 8 ?>" text-anchor="middle"><?= $m ?></text>
            </g>
<?php endforeach ?>
        </svg>
        <div class="tooltip" hidden></div>
    </div>
    <details>
        <summary><?= e(t('admin.data_table')) ?></summary>
        <table class="data">
            <thead><tr><th scope="col"><?= e(t('admin.month')) ?></th><th scope="col" class="num"><?= e(t('admin.completed_orders')) ?></th><th scope="col" class="num"><?= e(t('admin.revenue')) ?></th></tr></thead>
            <tbody>
<?php foreach ($months as $m => $data): ?>
                <tr><td><?= $m ?></td><td class="num"><?= num($data['orders']) ?></td><td class="num"><?= e(money($data['revenue'])) ?></td></tr>
<?php endforeach ?>
            </tbody>
        </table>
    </details>
<?php endif ?>
</section>
<div class="two-col">
    <section class="panel">
        <h2><?= e(t('admin.best_sellers', ['year' => $year])) ?></h2>
<?php if (!$best): ?>
        <p class="hint"><?= e(t('admin.no_revenue')) ?></p>
<?php else: ?>
        <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('admin.best_sellers', ['year' => $year])) ?>">
        <table class="data">
            <thead><tr><th scope="col"><?= e(t('admin.product')) ?></th><th scope="col" class="num"><?= e(t('admin.sold')) ?></th><th scope="col" class="num"><?= e(t('admin.revenue')) ?></th></tr></thead>
            <tbody>
<?php foreach ($best as $b): ?>
                <tr><td><a href="<?= e(url("/admin/products/{$b['product_id']}/edit")) ?>"><?= e($b['name']) ?></a></td><td class="num"><?= num((int) $b['quantity']) ?></td><td class="num"><?= e(money($b['revenue'])) ?></td></tr>
<?php endforeach ?>
            </tbody>
        </table>
        </div>
<?php endif ?>
    </section>
    <section class="panel">
        <h2><?= e(t('admin.low_stock')) ?></h2>
        <p class="hint"><?= e(t('admin.low_stock_definition', ['n' => $threshold])) ?></p>
        <?= component('low-stock', ['low' => $low]) ?>
    </section>
</div>
