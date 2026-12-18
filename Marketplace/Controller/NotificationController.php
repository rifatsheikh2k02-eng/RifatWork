<?php
class NotificationController
{
    public function index(): void
    {
        require_role();
        $model = new NotificationModel();
        $items = $model->latest(user_id(), 50);
        $model->markRead(user_id());
        view('auth/notifications', ['title' => 'Notifications', 'items' => $items], 'dashboard');
    }

    /** AJAX: ajax/notifications.php (GET list, POST mark read) */
    public function api(): void
    {
        ajax_guard([], true);
        $model = new NotificationModel();
        if (is_post()) {
            $model->markRead(user_id(), input_int('id') ?: null);
        }
        $items = array_map(fn($n) => [
            'id'      => (int)$n['id'],
            'type'    => $n['type'],
            'message' => $n['message'],
            'link'    => $n['link'] ? BASE_URL . '/' . ltrim($n['link'], '/') : '',
            'is_read' => (bool)$n['is_read'],
            'time'    => time_ago($n['created_at']),
        ], $model->latest(user_id(), 8));
        json_response(['success' => true, 'unread' => $model->unreadCount(user_id()), 'items' => $items]);
    }
}
