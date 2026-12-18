<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="page-head">
    <div><h2>Academic events</h2>
        <p class="muted">Stored in <code>events.xml</code><?= $semester ? ' · ' . e($semester) : '' ?>. Students and teachers see these on their dashboards.</p></div>
</div>
<div class="grid grid-1-2">
    <form class="card form" method="post" action="<?= url('admin/events') ?>" data-validate novalidate>
        <div class="card-header"><h3><?= icon('plus') ?> Add event</h3></div>
        <div class="card-body">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="title">Title</label>
                <input class="form-control<?= invalid($errors, 'title') ?>" id="title" name="title" value="<?= e($data['title'] ?? '') ?>" required maxlength="150">
                <?= field_error($errors, 'title') ?>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label for="type">Type</label>
                    <select class="form-control" id="type" name="type">
                        <?php foreach ($types as $k => $label): ?><option value="<?= $k ?>"<?= selected($data['type'] ?? '', $k) ?>><?= $label ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="audience">Audience</label>
                    <select class="form-control" id="audience" name="audience">
                        <?php foreach (['all' => 'Everyone', 'students' => 'Students', 'teachers' => 'Teachers'] as $k => $label): ?>
                            <option value="<?= $k ?>"<?= selected($data['audience'] ?? '', $k) ?>><?= $label ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="date">Date</label>
                    <input class="form-control<?= invalid($errors, 'date') ?>" type="date" id="date" name="date" value="<?= e($data['date'] ?? '') ?>" required>
                    <?= field_error($errors, 'date') ?>
                </div>
                <div class="form-group">
                    <label for="time">Time</label>
                    <input class="form-control<?= invalid($errors, 'time') ?>" type="time" id="time" name="time" value="<?= e($data['time'] ?? '') ?>">
                    <?= field_error($errors, 'time') ?>
                </div>
                <div class="form-group">
                    <label for="location">Location</label>
                    <input class="form-control" id="location" name="location" value="<?= e($data['location'] ?? '') ?>" maxlength="150">
                </div>
                <div class="form-group">
                    <label for="course">Course <span class="muted">(optional)</span></label>
                    <select class="form-control" id="course" name="course">
                        <option value="">— None —</option>
                        <?php foreach ($courses as $c): ?><option value="<?= e($c['code']) ?>"<?= selected($data['course'] ?? '', $c['code']) ?>><?= e($c['code'] . ' · ' . $c['title']) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea class="form-control" id="description" name="description" rows="3" maxlength="500"><?= e($data['description'] ?? '') ?></textarea>
            </div>
        </div>
        <div class="card-footer"><button class="btn btn-primary" type="submit"><?= icon('calendar') ?> Save to events.xml</button></div>
    </form>

    <div class="card">
        <div class="table-toolbar">
            <div class="search-box"><?= icon('search') ?><input type="search" class="form-control" placeholder="Search events…" data-table-search="#events-table"></div>
            <select class="form-control" data-table-filter="#events-table" data-filter-key="type">
                <option value="">All types</option>
                <?php foreach ($types as $k => $label): ?><option value="<?= $k ?>"><?= $label ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="table-wrap">
            <table class="table" id="events-table">
                <thead><tr><th>Date</th><th>Event</th><th>Type</th><th>Audience</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($events as $ev): ?>
                    <tr data-type="<?= e($ev['type']) ?>" class="<?= $ev['days_left'] < 0 ? 'row-muted' : '' ?>">
                        <td class="nowrap"><?= format_date($ev['date']) ?><small class="muted d-block"><?= e($ev['time']) ?></small></td>
                        <td><strong><?= e($ev['title']) ?></strong><small class="muted d-block"><?= e($ev['location']) ?><?= $ev['course'] ? ' · ' . e($ev['course']) : '' ?></small></td>
                        <td><span class="badge badge-type-<?= e($ev['type']) ?>"><?= e($ev['type_label']) ?></span></td>
                        <td><?= e(ucfirst($ev['audience'])) ?></td>
                        <td class="text-right">
                            <form method="post" action="<?= url('admin/eventDelete') ?>" data-confirm="Remove “<?= e($ev['title']) ?>” from the calendar?"><?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $ev['id'] ?>">
                                <button class="btn btn-xs btn-danger-soft" title="Delete"><?= icon('trash') ?></button></form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$events): ?><tr><td colspan="5" class="empty-cell">No events in events.xml yet.</td></tr><?php endif; ?>
                <tr class="empty-row" hidden><td colspan="5">No events match.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
