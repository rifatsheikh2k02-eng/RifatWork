<?php
/**
 * AJAX: enroll in a course (POST course_id, X-CSRF-Token header) -> JSON.
 */
require dirname(__DIR__) . '/config/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(['success' => false, 'message' => 'Use POST.'], 405);
}
if (!current_user()) {
    json_response(['success' => false, 'message' => 'Please sign in again.'], 401);
}
if (user_role() !== 'student') {
    json_response(['success' => false, 'message' => 'Only students can enroll in courses.'], 403);
}
verify_csrf();

$courseId = filter_var($_POST['course_id'] ?? null, FILTER_VALIDATE_INT);
if (!$courseId) {
    json_response(['success' => false, 'message' => 'Invalid course.'], 422);
}

$result = CourseController::enrollStudent((int) current_user()['student_id'], (int) $courseId);
$course = (new CourseModel())->find((int) $courseId);
$result['enrolled'] = $course ? (int) $course['enrolled_count'] : null;
json_response($result, $result['success'] ? 200 : 409);
