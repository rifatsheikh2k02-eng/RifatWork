<?php
/** Flash messages are rendered as toasts by ajax.js; this markup also works without JS. */
$flashes = get_flashes();
if ($flashes): ?>
<div class="flash-stack" id="flash-stack">
    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>" role="alert">
            <span><?= e($f['message']) ?></span>
            <button type="button" class="alert-close" aria-label="Close" data-dismiss>&times;</button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
