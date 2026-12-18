<?php defined('LMS_APP') or exit('No direct script access.');
$isStudent = has_role('student'); ?>
<div class="page-head">
    <div><h2>Assignments</h2><p class="muted"><?= count($assignments) ?> assignments</p></div>
    <?php if (!$isStudent): ?><a class="btn btn-primary" href="<?= url('assignment/create', $courseId ? ['course_id' => $courseId] : []) ?>"><?= icon('plus') ?> New assignment</a><?php endif; ?>
</div>
<div class="card">
    <form class="table-toolbar" method="get" action="<?= BASE_URL ?>/index.php">
        <input type="hidden" name="r" value="assignment/index">
        <div class="search-box"><?= icon('search') ?><input type="search" class="form-control" placeholder="Search assignments…" data-table-search="#assign-table"></div>
        <select class="form-control" name="course_id" data-autosubmit aria-label="Course">
            <option value="">All courses</option>
            <?php foreach ($courses as $c): ?><option value="<?= $c['id'] ?>"<?= selected($courseId, $c['id']) ?>><?= e($c['code'] . ' · ' . $c['title']) ?></option><?php endforeach; ?>
        </select>
        <?php if ($isStudent): ?>
            <select class="form-control" data-table-filter="#assign-table" data-filter-key="state" aria-label="Status">
                <option value="">All statuses</option><option value="todo">To do</option><option value="submitted">Submitted</option><option value="graded">Graded</option><option value="overdue">Overdue</option>
            </select>
        <?php endif; ?>
    </form>
    <div class="table-wrap">
        <table class="table" id="assign-table">
            <thead><tr><th>Assignment</th><th>Course</th><th>Due date</th><th>Marks</th><th><?= $isStudent ? 'Status' : 'Submissions' ?></th><th></th></tr></thead>
            <tbody>
            <?php foreach ($assignments as $a):
                $overdue = strtotime($a['due_date']) < time();
                $state = $isStudent ? ($a['marks'] !== null ? 'graded' : ($a['submission_id'] ? 'submitted' : ($overdue ? 'overdue' : 'todo'))) : ''; ?>
                <tr data-state="<?= $state ?>">
                    <td><a href="<?= url('assignment/view', ['id' => $a['id']]) ?>"><strong><?= e($a['title']) ?></strong></a></td>
                    <td><?= e($a['course_code']) ?><small class="muted d-block"><?= e($a['course_title']) ?></small></td>
                    <td class="nowrap"><?= format_datetime($a['due_date']) ?><small class="muted d-block"><?= $overdue ? 'Closed ' : 'Due ' ?><?= time_ago($a['due_date']) ?></small></td>
                    <td><?php if ($isStudent && $a['marks'] !== null): ?><strong><?= num($a['marks']) ?></strong> / <?= num($a['max_marks']) ?><?php else: ?><?= num($a['max_marks']) ?><?php endif; ?></td>
                    <td><?php if ($isStudent): ?>
                            <?= status_badge($state === 'todo' ? 'pending' : $state) ?> <?= !empty($a['is_late']) ? status_badge('late') : '' ?>
                        <?php else: ?>
                            <?= (int) $a['submission_count'] ?> <?= $a['ungraded_count'] ? '<span class="badge badge-warning">' . (int) $a['ungraded_count'] . ' to grade</span>' : '' ?>
                        <?php endif; ?></td>
                    <td class="text-right"><div class="btn-group">
                        <a class="btn btn-xs btn-light" href="<?= url('assignment/view', ['id' => $a['id']]) ?>"><?= $isStudent && $state === 'todo' ? 'Submit' : 'Open' ?></a>
                        <?php if (!$isStudent): ?>
                            <a class="btn btn-xs btn-light" href="<?= url('assignment/edit', ['id' => $a['id']]) ?>" title="Edit"><?= icon('edit') ?></a>
                            <form method="post" action="<?= url('assignment/delete') ?>" data-confirm="Delete “<?= e($a['title']) ?>” and all its submissions?"><?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="btn btn-xs btn-danger-soft" title="Delete"><?= icon('trash') ?></button></form>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$assignments): ?><tr><td colspan="6" class="empty-cell"><?= $isStudent ? 'No assignments in your courses yet.' : 'No assignments yet. Create one to get started.' ?></td></tr><?php endif; ?>
            <tr class="empty-row" hidden><td colspan="6">No assignments match.</td></tr>
            </tbody>
        </table>
    </div>
</div>
