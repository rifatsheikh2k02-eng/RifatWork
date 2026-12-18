<div class="card">
    <div class="card-head">
        <h2>Buyers who ordered from you</h2>
        <input type="search" class="table-search" placeholder="Filter customers…" data-table-filter="#customers-table" aria-label="Filter customers">
    </div>
    <?php if (!$customers): ?>
        <div class="empty-state"><?= icon('users', 40) ?><h3>No customers yet</h3><p class="muted">Customer details appear here after your first order.</p></div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="table" id="customers-table">
            <thead><tr><th>Customer</th><th>Contact</th><th>University</th><th>Orders</th><th>Total spent</th><th>Last order</th></tr></thead>
            <tbody>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td><div class="table-user"><span class="avatar avatar-sm"><?= e(initials($c['full_name'])) ?></span><strong><?= e($c['full_name']) ?></strong></div></td>
                    <td><?= e($c['email']) ?><br><small class="muted"><?= e($c['phone'] ?: '—') ?></small></td>
                    <td><?= e($c['university'] ?: '—') ?></td>
                    <td><?= (int)$c['orders'] ?></td>
                    <td><?= money($c['spent']) ?></td>
                    <td><?= e(time_ago($c['last_order'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="muted small">Only information needed to deliver your orders is shown.</p>
    <?php endif; ?>
</div>
