<section class="auth-wrap">
    <div class="auth-card">
        <div class="auth-side">
            <h2>Welcome back to <?= e(APP_NAME) ?></h2>
            <p>Buy textbooks for half the price, sell the gadgets you no longer need, and trade safely with students from your campus.</p>
            <ul class="auth-points">
                <li><?= icon('shield', 18) ?> Verified student community</li>
                <li><?= icon('cash', 18) ?> Cash on Delivery checkout</li>
                <li><?= icon('truck', 18) ?> Track every order</li>
            </ul>
        </div>
        <div class="auth-form">
            <h1>Log in</h1>
            <p class="muted">Use your marketplace account to continue.</p>
            <form method="post" action="<?= url('login') ?>" data-validate novalidate>
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email" placeholder="you@university.edu">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-with-btn">
                        <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Your password">
                        <button type="button" class="link-btn" data-toggle-password="password">Show</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Log in</button>
            </form>
            <p class="auth-switch">New here? <a href="<?= url('register') ?>">Create an account</a></p>

            <div class="demo-box">
                <strong>Demo accounts</strong> <small class="muted">(click to fill)</small>
                <div class="demo-grid">
                    <button type="button" data-demo-login="admin@marketplace.test|Admin@123">Admin</button>
                    <button type="button" data-demo-login="seller@marketplace.test|Seller@123">Seller</button>
                    <button type="button" data-demo-login="buyer@marketplace.test|Buyer@123">Buyer</button>
                </div>
            </div>
        </div>
    </div>
</section>
