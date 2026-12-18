<div class="card">
    <div class="card-head">
        <form method="get" action="<?= url('admin-activity') ?>" class="card-tools">
            <input type="hidden" name="page" value="admin-activity">
            <select name="action" data-autosubmit aria-label="Filter by action">
                <option value="">All actions</option>
                <?php foreach ($actions as $a): ?><option value="<?= e($a) ?>" <?= $action === $a ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $a)) ?></option><?php endforeach; ?>
            </select>
        </form>
        <input type="search" class="table-search" placeholder="Filter log…" data-table-filter="#activity-table" aria-label="Filter log">
    </div>
    <div class="table-wrap">
        <table class="table" id="activity-table">
            <thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td class="nowrap"><small><?= e(date('d M Y, H:i', strtotime($l['created_at']))) ?></small></td>
                    <td><?= e($l['full_name'] ?? 'Guest') ?><?php if ($l['role']): ?> <span class="role-pill role-<?= e($l['role']) ?>"><?= e($l['role']) ?></span><?php endif; ?></td>
                    <td><span class="pill"><?= e(str_replace('_', ' ', $l['action'])) ?></span></td>
                    <td class="wrap"><?= e($l['details']) ?></td>
                    <td><small class="muted"><?= e($l['ip_address']) ?></small></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$logs): ?><tr><td colspan="5" class="muted center">No activity yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
