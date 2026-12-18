<div class="card">
    <div class="card-head">
        <div class="filter-tabs">
            <a href="<?= url('admin-users') ?>" class="<?= !$role ? 'active' : '' ?>">All (<?= (int)($counts['buyer'] + $counts['seller']) ?>)</a>
            <a href="<?= url('admin-users', ['role' => 'buyer']) ?>" class="<?= $role === 'buyer' ? 'active' : '' ?>">Buyers (<?= (int)$counts['buyer'] ?>)</a>
            <a href="<?= url('admin-users', ['role' => 'seller']) ?>" class="<?= $role === 'seller' ? 'active' : '' ?>">Sellers (<?= (int)$counts['seller'] ?>)</a>
        </div>
        <form method="get" action="<?= url('admin-users') ?>" class="card-tools">
            <input type="hidden" name="page" value="admin-users">
            <?php if ($role): ?><input type="hidden" name="role" value="<?= e($role) ?>"><?php endif; ?>
            <input type="search" name="q" value="<?= e($search) ?>" class="table-search" placeholder="Name, email or student ID" aria-label="Search users" data-table-filter="#users-table">
            <button class="btn btn-ghost btn-sm" type="submit"><?= icon('search', 16) ?></button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="table" id="users-table">
            <thead><tr><th>User</th><th>Role</th><th>University / ID</th><th>Phone</th><th>Products</th><th>Orders</th><th>Status</th><th>Last login</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><div class="table-user"><span class="avatar avatar-sm"><?= e(initials($u['full_name'])) ?></span><div><strong><?= e($u['full_name']) ?></strong><br><small class="muted"><?= e($u['email']) ?></small></div></div></td>
                    <td><span class="role-pill role-<?= e($u['role']) ?>"><?= e(ucfirst($u['role'])) ?></span></td>
                    <td><?= e($u['university'] ?: '—') ?><br><small class="muted"><?= e($u['student_id'] ?: '') ?></small></td>
                    <td><?= e($u['phone'] ?: '—') ?></td>
                    <td><?= (int)$u['product_count'] ?></td>
                    <td><?= (int)$u['order_count'] ?></td>
                    <td><span class="status status-<?= e($u['status']) ?>"><?= e(ucfirst($u['status'])) ?></span></td>
                    <td><small><?= $u['last_login_at'] ? e(time_ago($u['last_login_at'])) : 'Never' ?></small></td>
                    <td class="right nowrap">
                        <form method="post" action="<?= url('admin-user-status') ?>" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                            <?php if ($u['status'] === 'active'): ?>
                                <input type="hidden" name="status" value="suspended">
                                <button type="submit" class="btn btn-ghost btn-sm" data-confirm="Suspend <?= e($u['full_name']) ?>? They will not be able to log in and their listings will be hidden.">Suspend</button>
                            <?php else: ?>
                                <input type="hidden" name="status" value="active">
                                <button type="submit" class="btn btn-success btn-sm">Activate</button>
                            <?php endif; ?>
                        </form>
                        <form method="post" action="<?= url('admin-user-delete') ?>" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="icon-btn danger" title="Delete user" data-confirm="Delete <?= e($u['full_name']) ?> permanently? Users with orders cannot be deleted."><?= icon('trash', 18) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?><tr><td colspan="9" class="muted center">No users found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
