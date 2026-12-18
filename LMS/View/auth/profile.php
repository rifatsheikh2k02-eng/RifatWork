<?php defined('LMS_APP') or exit('No direct script access.');
$isPasswordForm = input('form') === 'password'; ?>
<div class="profile-header card">
    <div class="avatar avatar-xl"><?= e(initials($user['name'])) ?></div>
    <div>
        <h2><?= e($user['name']) ?></h2>
        <p class="muted"><?= e($user['email']) ?> · <?= status_badge($user['role']) ?> <?= status_badge($user['status']) ?></p>
        <p class="muted small">
            <?php if ($user['role'] === 'student'): ?>Student ID: <?= e($user['student_no']) ?> ·<?php endif; ?>
            <?php if ($user['role'] === 'teacher'): ?>Employee ID: <?= e($user['employee_no']) ?> ·<?php endif; ?>
            Member since <?= format_date($user['created_at']) ?> · Last sign-in <?= e(format_datetime($user['last_login'])) ?>
        </p>
    </div>
</div>

<div class="grid grid-2">
    <form class="card form" method="post" action="<?= url('auth/profile') ?>" data-validate novalidate>
        <div class="card-header"><h3><?= icon('user') ?> Profile details</h3></div>
        <div class="card-body">
            <?= csrf_field() ?>
            <input type="hidden" name="form" value="profile">
            <?php $v = fn($k) => $isPasswordForm || !is_post() ? ($user[$k] ?? '') : ($_POST[$k] ?? ''); ?>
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
                    <label for="phone">Phone</label>
                    <input class="form-control" id="phone" name="phone" value="<?= e($v('phone')) ?>" maxlength="30">
                </div>
                <?php if ($user['role'] !== 'admin'): ?>
                <div class="form-group">
                    <label for="department">Department</label>
                    <input class="form-control<?= invalid($errors, 'department') ?>" id="department" name="department" value="<?= e($v('department')) ?>" required>
                    <?= field_error($errors, 'department') ?>
                </div>
                <?php endif; ?>
                <?php if ($user['role'] === 'student'): ?>
                <div class="form-group">
                    <label for="program">Program</label>
                    <input class="form-control" id="program" name="program" value="<?= e($v('program')) ?>">
                </div>
                <div class="form-group">
                    <label for="semester">Semester</label>
                    <select class="form-control<?= invalid($errors, 'semester') ?>" id="semester" name="semester">
                        <option value="">—</option>
                        <?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>"<?= selected($v('semester'), $i) ?>><?= $i ?></option><?php endfor; ?>
                    </select>
                </div>
                <?php elseif ($user['role'] === 'teacher'): ?>
                <div class="form-group">
                    <label for="designation">Designation</label>
                    <input class="form-control" id="designation" name="designation" value="<?= e($v('designation')) ?>">
                </div>
                <div class="form-group">
                    <label for="qualification">Qualification</label>
                    <input class="form-control" id="qualification" name="qualification" value="<?= e($v('qualification')) ?>">
                </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-footer"><button class="btn btn-primary" type="submit"><?= icon('check') ?> Save changes</button></div>
    </form>

    <form class="card form" method="post" action="<?= url('auth/profile') ?>" data-validate novalidate>
        <div class="card-header"><h3><?= icon('lock') ?> Change password</h3></div>
        <div class="card-body">
            <?= csrf_field() ?>
            <input type="hidden" name="form" value="password">
            <div class="form-group">
                <label for="current_password">Current password</label>
                <input class="form-control<?= invalid($errors, 'current_password') ?>" type="password" id="current_password" name="current_password" required autocomplete="current-password">
                <?= field_error($errors, 'current_password') ?>
            </div>
            <div class="form-group">
                <label for="new_password">New password</label>
                <input class="form-control<?= invalid($errors, 'password') ?>" type="password" id="new_password" name="password" required minlength="8" data-password-strength autocomplete="new-password">
                <div class="strength"><span class="strength-bar"></span></div>
                <?= field_error($errors, 'password') ?>
            </div>
            <div class="form-group">
                <label for="password_confirm">Confirm new password</label>
                <input class="form-control<?= invalid($errors, 'password_confirm') ?>" type="password" id="password_confirm" name="password_confirm" required data-match="new_password" autocomplete="new-password">
                <?= field_error($errors, 'password_confirm') ?>
            </div>
        </div>
        <div class="card-footer"><button class="btn btn-primary" type="submit"><?= icon('lock') ?> Update password</button></div>
    </form>
</div>
