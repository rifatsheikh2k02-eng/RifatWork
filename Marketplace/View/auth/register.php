<?php $role = old('role', in_array($_GET['role'] ?? '', ['buyer', 'seller'], true) ? $_GET['role'] : 'buyer'); ?>
<section class="auth-wrap">
    <div class="auth-card auth-card-wide">
        <div class="auth-side">
            <h2>Join your campus marketplace</h2>
            <p>One account for everything: shop as a buyer, or open your own mini store as a seller.</p>
            <ul class="auth-points">
                <li><?= icon('book', 18) ?> Save money on textbooks</li>
                <li><?= icon('tag', 18) ?> Turn unused items into cash</li>
                <li><?= icon('lock', 18) ?> Passwords stored securely (hashed)</li>
            </ul>
        </div>
        <div class="auth-form">
            <h1>Create account</h1>
            <form method="post" action="<?= url('register') ?>" data-validate novalidate>
                <?= csrf_field() ?>
                <div class="role-picker">
                    <label class="role-option">
                        <input type="radio" name="role" value="buyer" <?= $role === 'buyer' ? 'checked' : '' ?> required>
                        <span><?= icon('cart', 22) ?><strong>I want to buy</strong><small>Browse, order and review</small></span>
                    </label>
                    <label class="role-option">
                        <input type="radio" name="role" value="seller" <?= $role === 'seller' ? 'checked' : '' ?>>
                        <span><?= icon('store', 22) ?><strong>I want to sell</strong><small>List products and get orders</small></span>
                    </label>
                </div>
                <?= field_error('role') ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="full_name">Full name *</label>
                        <input type="text" id="full_name" name="full_name" value="<?= e(old('full_name')) ?>" class="<?= has_error('full_name') ?>" required minlength="3" maxlength="100">
                        <?= field_error('full_name') ?>
                    </div>
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" class="<?= has_error('email') ?>" required maxlength="150">
                        <?= field_error('email') ?>
                    </div>
                    <div class="form-group">
                        <label for="password">Password *</label>
                        <input type="password" id="password" name="password" class="<?= has_error('password') ?>" required minlength="8" data-password-strength autocomplete="new-password">
                        <div class="strength"><span data-strength-bar></span></div>
                        <?= field_error('password') ?>
                    </div>
                    <div class="form-group">
                        <label for="password_confirm">Confirm password *</label>
                        <input type="password" id="password_confirm" name="password_confirm" class="<?= has_error('password_confirm') ?>" required data-match="password" autocomplete="new-password">
                        <?= field_error('password_confirm') ?>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone *</label>
                        <input type="tel" id="phone" name="phone" value="<?= e(old('phone')) ?>" class="<?= has_error('phone') ?>" required pattern="\+?[0-9\s\-]{7,20}">
                        <?= field_error('phone') ?>
                    </div>
                    <div class="form-group">
                        <label for="student_id">Student ID</label>
                        <input type="text" id="student_id" name="student_id" value="<?= e(old('student_id')) ?>" class="<?= has_error('student_id') ?>" maxlength="30">
                        <?= field_error('student_id') ?>
                    </div>
                    <div class="form-group">
                        <label for="university">University</label>
                        <input type="text" id="university" name="university" value="<?= e(old('university')) ?>" class="<?= has_error('university') ?>" maxlength="150">
                        <?= field_error('university') ?>
                    </div>
                    <div class="form-group">
                        <label for="address">Hall / address</label>
                        <input type="text" id="address" name="address" value="<?= e(old('address')) ?>" class="<?= has_error('address') ?>" maxlength="255">
                        <?= field_error('address') ?>
                    </div>
                </div>
                <label class="checkbox">
                    <input type="checkbox" name="terms" value="1" required>
                    <span>I agree to trade honestly and follow the marketplace rules.</span>
                </label>
                <?= field_error('terms') ?>
                <button type="submit" class="btn btn-primary btn-block">Create my account</button>
            </form>
            <p class="auth-switch">Already registered? <a href="<?= url('login') ?>">Log in</a></p>
        </div>
    </div>
</section>
