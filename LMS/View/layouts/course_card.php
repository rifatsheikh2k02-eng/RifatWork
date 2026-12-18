<?php
/** Course card used on dashboards. Expects $c (course row). */
defined('LMS_APP') or exit('No direct script access.');
$img = course_image_url($c['image'] ?? null);
?>
<a class="course-card" href="<?= url('course/view', ['id' => $c['id']]) ?>">
    <div class="course-cover" style="background: <?= e(course_gradient((int) $c['id'])) ?>">
        <?php if ($img): ?><img src="<?= e($img) ?>" alt="" loading="lazy"><?php else: ?><span class="course-initials"><?= e(initials($c['title'])) ?></span><?php endif; ?>
        <span class="course-code"><?= e($c['code']) ?></span>
    </div>
    <div class="course-body">
        <span class="course-category"><?= e($c['category_name'] ?? 'General') ?></span>
        <h4><?= e($c['title']) ?></h4>
        <p class="course-teacher"><?= icon('user', 'icon-sm') ?> <?= e($c['teacher_name'] ?? 'Unassigned') ?></p>
        <div class="course-meta">
            <span><?= icon('users', 'icon-sm') ?> <?= (int) $c['enrolled_count'] ?> students</span>
            <span><?= icon('folder', 'icon-sm') ?> <?= (int) $c['material_count'] ?> files</span>
        </div>
    </div>
</a>
