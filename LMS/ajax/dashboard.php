<?php
/**
 * AJAX: refresh the statistic cards on the current user's dashboard without reloading the page.
 */
require dirname(__DIR__) . '/config/bootstrap.php';

if (!current_user()) {
    json_response(['success' => false, 'message' => 'Please sign in again.'], 401);
}
$user = current_user();
$stats = match ($user['role']) {
    'admin'   => AdminController::dashboardStats(),
    'teacher' => TeacherController::dashboardStats((int) $user['teacher_id']),
    'student' => StudentController::dashboardStats((int) $user['student_id']),
};
$payload = ['success' => true, 'stats' => $stats, 'updated_at' => date('g:i:s A')];

if ($user['role'] === 'admin') {
    $payload['activity'] = array_map(fn($a) => [
        'user'     => $a['user_name'] ?? 'System',
        'role'     => $a['user_role'] ?? '',
        'action'   => $a['action'],
        'details'  => $a['details'],
        'time_ago' => time_ago($a['created_at']),
    ], (new ActivityModel())->recent(8));
}
json_response($payload);
