<section class="container error-page">
    <div class="error-code">500</div>
    <h1>Something went wrong</h1>
    <p class="muted">An unexpected error happened. Please try again.</p>
    <?php if (!empty($error)): ?><pre class="error-detail"><?= e($error) ?></pre><?php endif; ?>
    <div class="btn-row center"><a href="<?= url() ?>" class="btn btn-primary">Go to homepage</a></div>
</section>
