<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="page-head">
    <div><h2>Course catalog</h2><p class="muted" data-catalog-count>Search and filter courses instantly.</p></div>
    <?php if (has_role('admin', 'teacher')): ?><a class="btn btn-primary" href="<?= url('course/create') ?>"><?= icon('plus') ?> New course</a><?php endif; ?>
</div>
<div class="card filter-bar" id="catalog-filters">
    <div class="search-box grow"><?= icon('search') ?>
        <input type="search" class="form-control" id="catalog-q" placeholder="Search by title, code, description or teacher…" value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off">
    </div>
    <select class="form-control" id="catalog-category" aria-label="Category">
        <option value="">All categories</option>
        <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
    </select>
    <select class="form-control" id="catalog-sort" aria-label="Sort">
        <option value="newest">Newest first</option>
        <option value="title">Title A–Z</option>
        <option value="code">Course code</option>
        <option value="popular">Most popular</option>
    </select>
    <?php if (has_role('student')): ?>
        <select class="form-control" id="catalog-scope" aria-label="Show">
            <option value="all">All courses</option>
            <option value="enrolled">My enrollments</option>
        </select>
    <?php elseif (has_role('teacher')): ?>
        <select class="form-control" id="catalog-scope" aria-label="Show">
            <option value="all">All courses</option>
            <option value="teaching">Courses I teach</option>
        </select>
    <?php endif; ?>
</div>
<div class="course-grid" id="catalog-grid" data-role="<?= e(user_role()) ?>" aria-live="polite">
    <?php for ($i = 0; $i < 4; $i++): ?><div class="course-card skeleton"><div class="course-cover"></div><div class="course-body"><span></span><span></span><span></span></div></div><?php endfor; ?>
</div>
<div class="empty-state" id="catalog-empty" hidden><?= icon('search') ?><h3>No courses found</h3><p>Try another search term or category.</p></div>
