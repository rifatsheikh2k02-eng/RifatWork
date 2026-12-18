<?php
/** 7-day sales bar chart. Expects $sales (from OrderModel::salesByDay). JS re-renders it on refresh. */
$maxAmount = max(1, max(array_column($sales, 'amount')));
?>
<div class="bar-chart" data-sales-chart data-currency="<?= e(CURRENCY) ?>">
    <?php foreach ($sales as $d): ?>
        <div class="bar-col" title="<?= e($d['date']) ?>: <?= (int)$d['orders'] ?> orders, <?= e(money($d['amount'])) ?>">
            <span class="bar-value"><?= $d['amount'] > 0 ? e(number_format($d['amount'])) : '' ?></span>
            <div class="bar-track"><div class="bar-fill" style="height: <?= round($d['amount'] / $maxAmount * 100) ?>%"></div></div>
            <span class="bar-label"><?= e($d['label']) ?></span>
        </div>
    <?php endforeach; ?>
</div>
