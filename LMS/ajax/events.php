<?php
/**
 * AJAX: academic events parsed from events.xml (SimpleXML) and returned as JSON.
 *   GET type=exam|deadline|...  upcoming=1  limit=5
 */
require dirname(__DIR__) . '/config/bootstrap.php';

if (!current_user()) {
    json_response(['success' => false, 'message' => 'Please sign in again.'], 401);
}
$type = array_key_exists($_GET['type'] ?? '', EventModel::TYPES) ? $_GET['type'] : '';
$upcoming = !empty($_GET['upcoming']);
$limit = max(0, min(50, (int) ($_GET['limit'] ?? 0)));
$audience = match (user_role()) {
    'student' => 'students',
    'teacher' => 'teachers',
    default   => '',
};

$model = new EventModel();
$events = array_map(fn($e) => $e + [
    'date_label' => date('D, M j, Y', strtotime($e['date'])),
    'day'        => date('d', strtotime($e['date'])),
    'month'      => date('M', strtotime($e['date'])),
    'time_label' => $e['time'] ? date('g:i A', strtotime($e['time'])) : '',
], $model->all($type, $upcoming, $limit, $audience));

json_response([
    'success'  => true,
    'semester' => $model->semester(),
    'types'    => EventModel::TYPES,
    'count'    => count($events),
    'events'   => $events,
]);
