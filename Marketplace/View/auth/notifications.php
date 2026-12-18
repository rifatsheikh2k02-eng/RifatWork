<div class="card">
    <?php if (!$items): ?>
        <div class="empty-state"><?= icon('bell', 40) ?><h3>No notifications yet</h3><p class="muted">Order updates, approvals and reviews will appear here.</p></div>
    <?php else: ?>
        <ul class="notif-page-list">
            <?php foreach ($items as $n): ?>
                <li class="<?= $n['is_read'] ? '' : 'unread' ?>">
                    <span class="notif-dot notif-<?= e($n['type']) ?>"></span>
                    <div>
                        <?php if ($n['link']): ?>
                            <a href="<?= e(BASE_URL . '/' . ltrim($n['link'], '/')) ?>"><?= e($n['message']) ?></a>
                        <?php else: ?>
                            <?= e($n['message']) ?>
                        <?php endif; ?>
                        <small class="muted"><?= e(time_ago($n['created_at'])) ?></small>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
