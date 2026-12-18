<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="page-head"><div><h2>System activity</h2><p class="muted">Sign-ins, changes and submissions across the LMS (latest 300).</p></div></div>
<div class="card">
    <form class="table-toolbar" method="get" action="<?= BASE_URL ?>/index.php">
        <input type="hidden" name="r" value="admin/activity">
        <div class="search-box"><?= icon('search') ?><input type="search" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search action, details or user…"></div>
        <select class="form-control" name="role" data-autosubmit>
            <option value="">All roles</option>
            <?php foreach (['admin', 'teacher', 'student'] as $r): ?><option value="<?= $r ?>"<?= selected($role, $r) ?>><?= ucfirst($r) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-light" type="submit">Filter</button>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th><th>IP address</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td class="nowrap"><?= format_datetime($l['created_at']) ?><small class="muted d-block"><?= time_ago($l['created_at']) ?></small></td>
                    <td><?= e($l['user_name'] ?? 'Deleted user') ?><small class="muted d-block"><?= e(ucfirst($l['user_role'] ?? '')) ?></small></td>
                    <td><code class="tag"><?= e($l['action']) ?></code></td>
                    <td><?= e($l['details']) ?></td>
                    <td><?= e($l['ip_address']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$logs): ?><tr><td colspan="5" class="empty-cell">No activity found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
