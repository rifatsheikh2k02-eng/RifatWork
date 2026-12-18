<?php
$totalSales = array_sum(array_column($byCategory, 'amount'));
$totalUnits = array_sum(array_column($byCategory, 'units'));
$maxCat = max(1, (float)max(array_merge([0], array_column($byCategory, 'amount'))));
$exportParams = ['from' => $from, 'to' => $to];
?>
<div class="card">
    <form method="get" action="<?= url('admin-reports') ?>" class="report-filter">
        <input type="hidden" name="page" value="admin-reports">
        <div class="form-group"><label for="from">From</label><input type="date" id="from" name="from" value="<?= e($from) ?>"></div>
        <div class="form-group"><label for="to">To</label><input type="date" id="to" name="to" value="<?= e($to) ?>"></div>
        <button type="submit" class="btn btn-primary">Generate report</button>
        <button type="button" class="btn btn-ghost" onclick="window.print()"><?= icon('file', 16) ?> Print</button>
    </form>
</div>

<div class="stat-grid stat-grid-4">
    <div class="stat-card"><span class="stat-icon bg-green"><?= icon('cash') ?></span><div><small>Sales (excl. cancelled)</small><strong><?= money($totalSales) ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-indigo"><?= icon('box') ?></span><div><small>Units sold</small><strong><?= (int)$totalUnits ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-amber"><?= icon('truck') ?></span><div><small>Orders in period</small><strong><?= array_sum(array_column($byStatus, 'c')) ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-sky"><?= icon('tag') ?></span><div><small>Live products</small><strong><?= (int)$products['approved'] ?></strong></div></div>
</div>

<div class="dash-grid">
    <div class="card">
        <div class="card-head"><h3>Sales by category</h3><a class="btn btn-ghost btn-sm" href="<?= url('admin-reports', $exportParams + ['export' => 'sales']) ?>"><?= icon('download', 14) ?> CSV</a></div>
        <?php if (!$byCategory): ?><p class="muted">No sales in this period.</p><?php endif; ?>
        <?php foreach ($byCategory as $r): ?>
            <div class="hbar">
                <div class="hbar-label"><span><?= e($r['category']) ?></span><strong><?= money($r['amount']) ?></strong></div>
                <div class="hbar-track"><span style="width: <?= round($r['amount'] / $maxCat * 100) ?>%"></span></div>
                <small class="muted"><?= (int)$r['units'] ?> unit<?= (int)$r['units'] === 1 ? '' : 's' ?></small>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="card">
        <div class="card-head"><h3>Orders by status</h3></div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Status</th><th>Orders</th><th>Value</th></tr></thead>
            <tbody>
            <?php foreach ($byStatus as $s => $r): ?>
                <tr><td><span class="status <?= status_class($s) ?>"><?= e($s) ?></span></td><td><?= (int)$r['c'] ?></td><td><?= money($r['amount']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</div>

<div class="dash-grid">
    <div class="card">
        <div class="card-head"><h3>Top products</h3><a class="btn btn-ghost btn-sm" href="<?= url('admin-reports', $exportParams + ['export' => 'products']) ?>"><?= icon('download', 14) ?> CSV</a></div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>#</th><th>Product</th><th>Units</th><th>Sales</th></tr></thead>
            <tbody>
            <?php foreach ($topProducts as $i => $r): ?>
                <tr><td><?= $i + 1 ?></td><td><?= e($r['product_name']) ?></td><td><?= (int)$r['units'] ?></td><td><?= money($r['amount']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$topProducts): ?><tr><td colspan="4" class="muted">No data.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </div>
    <div class="card">
        <div class="card-head"><h3>Top sellers</h3><a class="btn btn-ghost btn-sm" href="<?= url('admin-reports', $exportParams + ['export' => 'sellers']) ?>"><?= icon('download', 14) ?> CSV</a></div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>#</th><th>Seller</th><th>Orders</th><th>Sales</th></tr></thead>
            <tbody>
            <?php foreach ($topSellers as $i => $r): ?>
                <tr><td><?= $i + 1 ?></td><td><?= e($r['full_name']) ?><br><small class="muted"><?= e($r['email']) ?></small></td><td><?= (int)$r['orders'] ?></td><td><?= money($r['amount']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$topSellers): ?><tr><td colspan="4" class="muted">No data.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </div>
</div>

<div class="card">
    <div class="card-head"><h3>Product inventory by category</h3><a class="btn btn-ghost btn-sm" href="<?= url('admin-reports', $exportParams + ['export' => 'inventory']) ?>"><?= icon('download', 14) ?> CSV</a></div>
    <div class="stat-grid stat-grid-4 compact">
        <div><small class="muted">Total listings</small><strong><?= (int)$products['total'] ?></strong></div>
        <div><small class="muted">Approved</small><strong><?= (int)$products['approved'] ?></strong></div>
        <div><small class="muted">Pending</small><strong><?= (int)$products['pending'] ?></strong></div>
        <div><small class="muted">Sold out / hidden</small><strong><?= (int)$products['unavailable'] ?></strong></div>
    </div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Category</th><th>Status</th><th>Approved products</th></tr></thead>
        <tbody>
        <?php foreach ($categories as $c): ?>
            <tr><td><?= e($c['icon'] . ' ' . $c['name']) ?></td><td><span class="status status-<?= e($c['status']) ?>"><?= e(ucfirst($c['status'])) ?></span></td><td><?= (int)$c['product_count'] ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
