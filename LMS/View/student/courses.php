<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="page-head">
    <div><h2>My courses</h2><p class="muted">Courses you are enrolled in or have requested.</p></div>
    <a class="btn btn-primary" href="<?= url('course/index') ?>"><?= icon('grid') ?> Browse catalog</a>
</div>
<?php if (!$courses): ?>
    <div class="empty-state"><?= icon('book') ?><h3>No courses yet</h3><p>Find a course in the catalog and click Enroll.</p>
        <a class="btn btn-primary" href="<?= url('course/index') ?>">Browse courses</a></div>
<?php else: ?>
<div class="course-grid">
    <?php foreach ($courses as $c): $img = course_image_url($c['image']); ?>
        <div class="course-card">
            <a class="course-cover" href="<?= url('course/view', ['id' => $c['id']]) ?>" style="background: <?= e(course_gradient((int) $c['id'])) ?>">
                <?php if ($img): ?><img src="<?= e($img) ?>" alt="" loading="lazy"><?php else: ?><span class="course-initials"><?= e(initials($c['title'])) ?></span><?php endif; ?>
                <span class="course-code"><?= e($c['code']) ?></span>
            </a>
            <div class="course-body">
                <span class="course-category"><?= e($c['category_name'] ?? 'General') ?></span>
                <h4><a href="<?= url('course/view', ['id' => $c['id']]) ?>"><?= e($c['title']) ?></a></h4>
                <p class="course-teacher"><?= icon('user', 'icon-sm') ?> <?= e($c['teacher_name'] ?? 'Unassigned') ?></p>
                <div class="course-meta"><?= status_badge($c['enrollment_status']) ?><span><?= icon('folder', 'icon-sm') ?> <?= (int) $c['material_count'] ?> files</span></div>
                <div class="course-actions">
                    <a class="btn btn-sm btn-primary" href="<?= url('course/view', ['id' => $c['id']]) ?>"><?= $c['enrollment_status'] === 'approved' ? 'Open course' : 'View' ?></a>
                    <form method="post" action="<?= url('course/unenroll') ?>" data-confirm="<?= $c['enrollment_status'] === 'pending' ? 'Cancel your enrollment request?' : 'Leave this course? Your submissions stay recorded but you lose access.' ?>">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <button class="btn btn-sm btn-light"><?= $c['enrollment_status'] === 'pending' ? 'Cancel request' : 'Leave' ?></button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
