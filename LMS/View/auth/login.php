<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="auth-heading">
    <h1>Welcome back</h1>
    <p class="muted">Sign in to continue to your dashboard.</p>
</div>
<form method="post" action="<?= url('auth/login') ?>" class="form" data-validate novalidate>
    <?= csrf_field() ?>
    <div class="form-group">
        <label for="email">Email address</label>
        <div class="input-icon"><?= icon('mail') ?>
            <input class="form-control<?= invalid($errors, 'email') ?>" type="email" id="email" name="email" value="<?= e(old('email')) ?>"
                   placeholder="you@university.edu" required autocomplete="email" autofocus>
        </div>
        <?= field_error($errors, 'email') ?>
    </div>
    <div class="form-group">
        <label for="password">Password</label>
        <div class="input-icon"><?= icon('lock') ?>
            <input class="form-control<?= invalid($errors, 'password') ?>" type="password" id="password" name="password"
                   placeholder="Your password" required autocomplete="current-password">
            <button type="button" class="toggle-password" data-toggle-password="password" aria-label="Show password"><?= icon('eye') ?></button>
        </div>
        <?= field_error($errors, 'password') ?>
    </div>
    <button type="submit" class="btn btn-primary btn-block btn-lg">Sign in</button>
</form>
<p class="auth-switch">New here? <a href="<?= url('auth/register') ?>">Create an account</a></p>

<div class="demo-box">
    <strong>Demo accounts</strong>
    <div class="demo-grid">
        <button type="button" class="demo-chip" data-demo-email="admin@lms.edu" data-demo-pass="Admin@123"><?= icon('shield') ?> Admin</button>
        <button type="button" class="demo-chip" data-demo-email="teacher@lms.edu" data-demo-pass="Teacher@123"><?= icon('user-check') ?> Teacher</button>
        <button type="button" class="demo-chip" data-demo-email="student@lms.edu" data-demo-pass="Student@123"><?= icon('cap') ?> Student</button>
    </div>
    <small class="muted">Click a role to fill in its sign-in details.</small>
</div>
