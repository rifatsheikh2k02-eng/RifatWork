<?php
/** GET: latest notifications + unread count. POST id (optional): mark one / all as read. */
require_once __DIR__ . '/../config/bootstrap.php';
try {
    (new NotificationController())->api();
} catch (Throwable $e) {
    json_error(APP_DEBUG ? $e->getMessage() : 'Could not load notifications.', 500);
}
