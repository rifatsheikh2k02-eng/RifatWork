<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="page-head">
    <div><h2>Announcements</h2><p class="muted">News from the administration and your courses.</p></div>
    <?php if (has_role('admin', 'teacher')): ?><a class="btn btn-primary" href="<?= url('announcement/create') ?>"><?= icon('plus') ?> New announcement</a><?php endif; ?>
</div>
<div class="card filter-bar">
    <form method="get" action="<?= BASE_URL ?>/index.php" class="filter-form">
        <input type="hidden" name="r" value="announcement/index">
        <div class="search-box grow"><?= icon('search') ?><input type="search" class="form-control" placeholder="Search announcements…" data-list-search="#announcement-list"></div>
        <select class="form-control" name="course_id" data-autosubmit>
            <option value="">All announcements</option>
            <?php foreach ($courses as $c): ?><option value="<?= $c['id'] ?>"<?= selected($courseId, $c['id']) ?>><?= e($c['code'] . ' · ' . $c['title']) ?></option><?php endforeach; ?>
        </select>
    </form>
</div>
<div id="announcement-list">
<?php foreach ($announcements as $a): ?>
    <article class="card announcement" data-list-item>
        <div class="card-body">
            <div class="announcement-head">
                <span class="avatar"><?= e(initials($a['author_name'] ?? 'S')) ?></span>
                <div class="grow">
                    <h4><?= e($a['title']) ?></h4>
                    <small class="muted"><?= e($a['author_name'] ?? 'System') ?> (<?= e(ucfirst($a['author_role'] ?? '')) ?>) · <?= format_datetime($a['created_at']) ?> · <?= time_ago($a['created_at']) ?></small>
                </div>
                <span class="badge badge-info"><?= $a['course_code'] ? e($a['course_code']) : 'For ' . e($a['audience'] === 'all' ? 'everyone' : $a['audience']) ?></span>
                <?php if (has_role('admin') || (int) $a['author_id'] === user_id()): ?>
                    <form method="post" action="<?= url('announcement/delete') ?>" data-confirm="Delete this announcement?"><?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="btn btn-xs btn-danger-soft" title="Delete"><?= icon('trash') ?></button></form>
                <?php endif; ?>
            </div>
            <p class="announcement-body"><?= nl2br(e($a['body'])) ?></p>
        </div>
    </article>
<?php endforeach; ?>
<?php if (!$announcements): ?><div class="empty-state"><?= icon('megaphone') ?><h3>No announcements</h3><p>New announcements will show up here.</p></div><?php endif; ?>
<div class="empty-state small" data-list-empty hidden><p>No announcements match your search.</p></div>
</div>
