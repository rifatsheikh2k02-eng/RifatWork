<?php
/**
 * AJAX: notifications.
 *   GET                 -> unread count + latest notifications
 *   POST action=read    -> mark one (id) or all as read
 */
require dirname(__DIR__) . '/config/bootstrap.php';

if (!current_user()) {
    json_response(['success' => false, 'message' => 'Please sign in again.'], 401);
}
$model = new AnnouncementModel();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: null;
    $model->markRead(user_id(), $id);
    json_response(['success' => true, 'unread' => $model->unreadCount(user_id())]);
}

$items = array_map(fn($n) => [
    'id'       => (int) $n['id'],
    'message'  => $n['message'],
    'link'     => $n['link'] ? BASE_URL . '/' . ltrim($n['link'], '/') : null,
    'is_read'  => (bool) $n['is_read'],
    'time_ago' => time_ago($n['created_at']),
], $model->notifications(user_id(), 10));

json_response(['success' => true, 'unread' => $model->unreadCount(user_id()), 'items' => $items]);
