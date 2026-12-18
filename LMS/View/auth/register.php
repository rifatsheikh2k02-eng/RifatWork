<?php defined('LMS_APP') or exit('No direct script access.');
$role = old('role', 'student'); ?>
<div class="auth-heading">
    <h1>Create your account</h1>
    <p class="muted">Students can start right away. Teacher accounts are activated by an administrator.</p>
</div>
<form method="post" action="<?= url('auth/register') ?>" class="form" data-validate novalidate>
    <?= csrf_field() ?>
    <div class="role-switch" role="radiogroup" aria-label="Account type">
        <label class="role-option">
            <input type="radio" name="role" value="student"<?= checked($role === 'student') ?> data-role-radio>
            <span><?= icon('cap') ?> Student</span>
        </label>
        <label class="role-option">
            <input type="radio" name="role" value="teacher"<?= checked($role === 'teacher') ?> data-role-radio>
            <span><?= icon('user-check') ?> Teacher</span>
        </label>
    </div>
    <?= field_error($errors, 'role') ?>

    <div class="form-grid">
        <div class="form-group">
            <label for="name">Full name</label>
            <input class="form-control<?= invalid($errors, 'name') ?>" id="name" name="name" value="<?= e(old('name')) ?>" required minlength="3" maxlength="100">
            <?= field_error($errors, 'name') ?>
        </div>
        <div class="form-group">
            <label for="email">Email address</label>
            <input class="form-control<?= invalid($errors, 'email') ?>" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required maxlength="150">
            <?= field_error($errors, 'email') ?>
        </div>
        <div class="form-group">
            <label for="department">Department</label>
            <input class="form-control<?= invalid($errors, 'department') ?>" id="department" name="department" list="departments"
                   value="<?= e(old('department')) ?>" required maxlength="100">
            <datalist id="departments">
                <option value="Computer Science & Engineering"><option value="Electrical & Electronic Engineering">
                <option value="Business Administration"><option value="Mathematics"><option value="English">
            </datalist>
            <?= field_error($errors, 'department') ?>
        </div>
        <div class="form-group">
            <label for="phone">Phone <span class="muted">(optional)</span></label>
            <input class="form-control<?= invalid($errors, 'phone') ?>" id="phone" name="phone" value="<?= e(old('phone')) ?>" maxlength="30">
            <?= field_error($errors, 'phone') ?>
        </div>

        <div class="form-group" data-role-only="student">
            <label for="student_no">Student ID <span class="muted">(optional)</span></label>
            <input class="form-control<?= invalid($errors, 'student_no') ?>" id="student_no" name="student_no" value="<?= e(old('student_no')) ?>" maxlength="30" placeholder="Generated if left empty">
            <?= field_error($errors, 'student_no') ?>
        </div>
        <div class="form-group" data-role-only="student">
            <label for="semester">Semester</label>
            <select class="form-control<?= invalid($errors, 'semester') ?>" id="semester" name="semester">
                <option value="">Select…</option>
                <?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>"<?= selected(old('semester'), $i) ?>>Semester <?= $i ?></option><?php endfor; ?>
            </select>
            <?= field_error($errors, 'semester') ?>
        </div>
        <div class="form-group full" data-role-only="student">
            <label for="program">Program <span class="muted">(optional)</span></label>
            <input class="form-control" id="program" name="program" value="<?= e(old('program')) ?>" maxlength="100" placeholder="e.g. BSc in CSE">
        </div>

        <div class="form-group" data-role-only="teacher">
            <label for="designation">Designation</label>
            <input class="form-control" id="designation" name="designation" value="<?= e(old('designation')) ?>" maxlength="100" placeholder="e.g. Lecturer">
            <?= field_error($errors, 'designation') ?>
        </div>
        <div class="form-group" data-role-only="teacher">
            <label for="qualification">Qualification</label>
            <input class="form-control" id="qualification" name="qualification" value="<?= e(old('qualification')) ?>" maxlength="150" placeholder="e.g. MSc in CSE">
            <?= field_error($errors, 'qualification') ?>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <div class="input-icon">
                <input class="form-control<?= invalid($errors, 'password') ?>" type="password" id="password" name="password" required
                       minlength="8" data-password-strength autocomplete="new-password">
                <button type="button" class="toggle-password" data-toggle-password="password" aria-label="Show password"><?= icon('eye') ?></button>
            </div>
            <div class="strength"><span class="strength-bar"></span></div>
            <small class="muted strength-text">At least 8 characters with letters and numbers.</small>
            <?= field_error($errors, 'password') ?>
        </div>
        <div class="form-group">
            <label for="password_confirm">Confirm password</label>
            <input class="form-control<?= invalid($errors, 'password_confirm') ?>" type="password" id="password_confirm" name="password_confirm"
                   required data-match="password" autocomplete="new-password">
            <?= field_error($errors, 'password_confirm') ?>
        </div>
    </div>
    <label class="checkbox">
        <input type="checkbox" name="terms" value="1" required> <span>I agree to the academic integrity policy and terms of use.</span>
    </label>
    <?= field_error($errors, 'terms') ?>
    <button type="submit" class="btn btn-primary btn-block btn-lg">Create account</button>
</form>
<p class="auth-switch">Already registered? <a href="<?= url('auth/login') ?>">Sign in</a></p>
