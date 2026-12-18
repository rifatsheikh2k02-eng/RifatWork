<?php $tab = ($_GET['tab'] ?? '') === 'password' ? 'password' : 'details'; ?>
<div class="profile-layout">
    <aside class="card profile-card">
        <div class="avatar avatar-xl"><?= e(initials($user['full_name'])) ?></div>
        <h2><?= e($user['full_name']) ?></h2>
        <span class="role-pill role-<?= e($user['role']) ?>"><?= e(ucfirst($user['role'])) ?></span>
        <ul class="profile-facts">
            <li><?= icon('mail', 16) ?> <?= e($user['email']) ?></li>
            <?php if ($user['phone']): ?><li><?= icon('phone', 16) ?> <?= e($user['phone']) ?></li><?php endif; ?>
            <?php if ($user['university']): ?><li><?= icon('book', 16) ?> <?= e($user['university']) ?></li><?php endif; ?>
            <?php if ($user['address']): ?><li><?= icon('map', 16) ?> <?= e($user['address']) ?></li><?php endif; ?>
            <li><?= icon('clock', 16) ?> Member since <?= e(date('M Y', strtotime($user['created_at']))) ?></li>
        </ul>
        <?php if ($stats): ?>
        <div class="profile-stats">
            <div><strong><?= (int)$stats['total'] ?></strong><span>Orders</span></div>
            <div><strong><?= (int)$stats['delivered'] ?></strong><span>Delivered</span></div>
            <div><strong><?= money($user['role'] === 'seller' ? $stats['revenue'] : $stats['gross']) ?></strong><span><?= $user['role'] === 'seller' ? 'Earned' : 'Spent' ?></span></div>
        </div>
        <?php endif; ?>
    </aside>

    <section class="card">
        <div class="tabs" data-tabs>
            <button type="button" class="tab <?= $tab === 'details' ? 'active' : '' ?>" data-tab="details">Personal details</button>
            <button type="button" class="tab <?= $tab === 'password' ? 'active' : '' ?>" data-tab="password">Change password</button>
        </div>

        <div class="tab-panel" data-tab-panel="details" <?= $tab === 'details' ? '' : 'hidden' ?>>
            <form method="post" action="<?= url('profile') ?>" data-validate novalidate>
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="full_name">Full name *</label>
                        <input type="text" id="full_name" name="full_name" value="<?= e(old('full_name', $user['full_name'])) ?>" class="<?= has_error('full_name') ?>" required minlength="3" maxlength="100">
                        <?= field_error('full_name') ?>
                    </div>
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" value="<?= e(old('email', $user['email'])) ?>" class="<?= has_error('email') ?>" required>
                        <?= field_error('email') ?>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone *</label>
                        <input type="tel" id="phone" name="phone" value="<?= e(old('phone', $user['phone'])) ?>" class="<?= has_error('phone') ?>" required pattern="\+?[0-9\s\-]{7,20}">
                        <?= field_error('phone') ?>
                    </div>
                    <div class="form-group">
                        <label for="student_id">Student ID</label>
                        <input type="text" id="student_id" name="student_id" value="<?= e(old('student_id', $user['student_id'])) ?>" maxlength="30">
                        <?= field_error('student_id') ?>
                    </div>
                    <div class="form-group">
                        <label for="university">University</label>
                        <input type="text" id="university" name="university" value="<?= e(old('university', $user['university'])) ?>" maxlength="150">
                        <?= field_error('university') ?>
                    </div>
                    <div class="form-group">
                        <label for="address">Hall / delivery address</label>
                        <input type="text" id="address" name="address" value="<?= e(old('address', $user['address'])) ?>" maxlength="255">
                        <?= field_error('address') ?>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </form>
        </div>

        <div class="tab-panel" data-tab-panel="password" <?= $tab === 'password' ? '' : 'hidden' ?>>
            <form method="post" action="<?= url('password') ?>" data-validate novalidate class="narrow-form">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="current_password">Current password *</label>
                    <input type="password" id="current_password" name="current_password" class="<?= has_error('current_password') ?>" required autocomplete="current-password">
                    <?= field_error('current_password') ?>
                </div>
                <div class="form-group">
                    <label for="new_password">New password *</label>
                    <input type="password" id="new_password" name="password" class="<?= has_error('password') ?>" required minlength="8" data-password-strength autocomplete="new-password">
                    <div class="strength"><span data-strength-bar></span></div>
                    <?= field_error('password') ?>
                </div>
                <div class="form-group">
                    <label for="password_confirm">Confirm new password *</label>
                    <input type="password" id="password_confirm" name="password_confirm" class="<?= has_error('password_confirm') ?>" required data-match="new_password" autocomplete="new-password">
                    <?= field_error('password_confirm') ?>
                </div>
                <button type="submit" class="btn btn-primary">Update password</button>
            </form>
        </div>
    </section>
</div>
