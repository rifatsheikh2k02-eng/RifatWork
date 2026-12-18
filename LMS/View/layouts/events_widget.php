<?php
/** Academic events card. Data is parsed from events.xml and loaded with AJAX by JS/dashboard.js. */
defined('LMS_APP') or exit('No direct script access.');
?>
<div class="card" data-events-widget data-limit="<?= (int) ($eventsLimit ?? 5) ?>">
    <div class="card-header">
        <div>
            <h3><?= icon('calendar') ?> Academic calendar</h3>
            <p class="muted small" data-events-semester>Loaded from events.xml</p>
        </div>
        <select class="form-control form-control-sm" data-events-filter aria-label="Filter events">
            <option value="">All types</option>
            <?php foreach (EventModel::TYPES as $k => $label): ?>
                <option value="<?= e($k) ?>"><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="card-body event-list" data-events-list>
        <div class="loader-row"><span class="spinner"></span> Loading events…</div>
    </div>
</div>
