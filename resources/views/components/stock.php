<?php
use App\Core\Config;

$level = $stock === 0 ? 'out' : ($stock <= Config::get('app.low_stock_threshold') ? 'low' : 'in');
$text = $level === 'low' ? t('shop.stock_low', ['n' => $stock]) : t("shop.stock_{$level}");
?>
<span class="stock stock-<?= $level ?>"><?= e($text) ?></span>
