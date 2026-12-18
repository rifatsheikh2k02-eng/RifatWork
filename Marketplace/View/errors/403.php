<section class="container error-page">
    <div class="error-code"><?= icon('lock', 64) ?></div>
    <h1>Access denied</h1>
    <p class="muted">Your account (<?= e(ucfirst(user_role())) ?>) is not allowed to open this page.</p>
    <div class="btn-row center">
        <a href="<?= url(dashboard_page()) ?>" class="btn btn-primary">Go to my dashboard</a>
        <a href="<?= url() ?>" class="btn btn-ghost">Homepage</a>
    </div>
</section>
