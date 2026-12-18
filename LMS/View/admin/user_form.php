<?php defined('LMS_APP') or exit('No direct script access.');
$v = fn($k, $d = '') => $user[$k] ?? $d;
$action = $isEdit ? url('admin/userEdit', ['id' => $user['id']]) : url('admin/userCreate', ['role' => $role]); ?>
<div class="page-head">
    <div><a class="back-link" href="<?= url($role === 'student' ? 'admin/students' : 'admin/teachers') ?>"><?= icon('arrow-left') ?> Back to <?= $role ?>s</a>
        <h2><?= $isEdit ? 'Edit ' . e($v('name')) : 'Add a new ' . $role ?></h2></div>
</div>
<form class="card form form-narrow" method="post" action="<?= $action ?>" data-validate novalidate>
    <div class="card-body">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group">
                <label for="name">Full name</label>
                <input class="form-control<?= invalid($errors, 'name') ?>" id="name" name="name" value="<?= e($v('name')) ?>" required minlength="3" maxlength="100">
                <?= field_error($errors, 'name') ?>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input class="form-control<?= invalid($errors, 'email') ?>" type="email" id="email" name="email" value="<?= e($v('email')) ?>" required>
                <?= field_error($errors, 'email') ?>
            </div>
            <div class="form-group">
                <label for="department">Department</label>
                <input class="form-control<?= invalid($errors, 'department') ?>" id="department" name="department" value="<?= e($v('department', 'Computer Science & Engineering')) ?>" required>
                <?= field_error($errors, 'department') ?>
            </div>
            <div class="form-group">
                <label for="phone">Phone</label>
                <input class="form-control" id="phone" name="phone" value="<?= e($v('phone')) ?>" maxlength="30">
            </div>
            <?php if ($role === 'student'): ?>
                <div class="form-group">
                    <label for="student_no">Student ID</label>
                    <input class="form-control<?= invalid($errors, 'student_no') ?>" id="student_no" name="student_no" value="<?= e($v('student_no')) ?>" placeholder="Generated if empty">
                    <?= field_error($errors, 'student_no') ?>
                </div>
                <div class="form-group">
                    <label for="semester">Semester</label>
                    <select class="form-control<?= invalid($errors, 'semester') ?>" id="semester" name="semester">
                        <option value="">—</option>
                        <?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>"<?= selected($v('semester'), $i) ?>><?= $i ?></option><?php endfor; ?>
                    </select>
                    <?= field_error($errors, 'semester') ?>
                </div>
                <div class="form-group">
                    <label for="program">Program</label>
                    <input class="form-control" id="program" name="program" value="<?= e($v('program')) ?>">
                </div>
            <?php else: ?>
                <div class="form-group">
                    <label for="designation">Designation</label>
                    <input class="form-control" id="designation" name="designation" value="<?= e($v('designation')) ?>">
                </div>
                <div class="form-group">
                    <label for="qualification">Qualification</label>
                    <input class="form-control" id="qualification" name="qualification" value="<?= e($v('qualification')) ?>">
                </div>
            <?php endif; ?>
            <div class="form-group">
                <label for="status">Account status</label>
                <select class="form-control" id="status" name="status">
                    <?php foreach (($role === 'teacher' ? ['active', 'pending', 'suspended'] : ['active', 'suspended']) as $st): ?>
                        <option value="<?= $st ?>"<?= selected($v('status', 'active'), $st) ?>><?= ucfirst($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <h4 class="form-section"><?= $isEdit ? 'Reset password (leave empty to keep the current one)' : 'Password' ?></h4>
        <div class="form-grid">
            <div class="form-group">
                <label for="password">Password</label>
                <input class="form-control<?= invalid($errors, 'password') ?>" type="password" id="password" name="password" <?= $isEdit ? '' : 'required' ?> minlength="8" data-password-strength autocomplete="new-password">
                <div class="strength"><span class="strength-bar"></span></div>
                <?= field_error($errors, 'password') ?>
            </div>
            <div class="form-group">
                <label for="password_confirm">Confirm password</label>
                <input class="form-control<?= invalid($errors, 'password_confirm') ?>" type="password" id="password_confirm" name="password_confirm" data-match="password" autocomplete="new-password">
                <?= field_error($errors, 'password_confirm') ?>
            </div>
        </div>
    </div>
    <div class="card-footer">
        <a class="btn btn-light" href="<?= url($role === 'student' ? 'admin/students' : 'admin/teachers') ?>">Cancel</a>
        <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= $isEdit ? 'Save changes' : 'Create account' ?></button>
    </div>
</form>
