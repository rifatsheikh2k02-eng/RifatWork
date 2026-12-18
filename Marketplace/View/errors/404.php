<section class="container error-page">
    <div class="error-code">404</div>
    <h1><?= e($title ?? 'Page not found') ?></h1>
    <p class="muted">The page you are looking for does not exist, was removed, or is not available to you.</p>
    <div class="btn-row center">
        <a href="<?= url() ?>" class="btn btn-primary">Go to homepage</a>
        <a href="<?= url('products') ?>" class="btn btn-ghost">Browse products</a>
    </div>
</section>
