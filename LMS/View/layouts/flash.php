<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<?php foreach (get_flashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>" role="alert" data-autohide>
        <?= icon($f['type'] === 'success' ? 'check' : ($f['type'] === 'error' ? 'alert' : 'bell')) ?>
        <span><?= e($f['message']) ?></span>
        <button type="button" class="alert-close" aria-label="Dismiss" data-dismiss-alert><?= icon('x') ?></button>
    </div>
<?php endforeach; ?>
