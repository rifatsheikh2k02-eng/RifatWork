<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="error-page">
    <div class="error-code"><?= (int) $code ?></div>
    <h2><?= e($title) ?></h2>
    <p><?= e($message ?: 'Something went wrong.') ?></p>
    <div class="error-actions">
        <a class="btn btn-light" href="javascript:history.back()"><?= icon('arrow-left') ?> Go back</a>
        <a class="btn btn-primary" href="<?= url(current_user() ? home_route() : 'auth/login') ?>"><?= icon('home') ?> <?= current_user() ? 'Dashboard' : 'Sign in' ?></a>
    </div>
</div>
