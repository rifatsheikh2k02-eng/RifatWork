<?php
/**
 * AJAX: course search and filtering for the catalog.
 * GET q, category, sort, scope  ->  JSON list of courses (+ the student's enrollment status).
 */
require dirname(__DIR__) . '/config/bootstrap.php';

if (!current_user()) {
    json_response(['success' => false, 'message' => 'Please sign in again.'], 401);
}

$filters = [
    'q'        => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100),
    'category' => filter_var($_GET['category'] ?? 0, FILTER_VALIDATE_INT) ?: 0,
    'sort'     => in_array($_GET['sort'] ?? '', ['newest', 'title', 'popular', 'code'], true) ? $_GET['sort'] : 'newest',
    'scope'    => in_array($_GET['scope'] ?? '', ['all', 'enrolled', 'teaching'], true) ? $_GET['scope'] : 'all',
];
$user = current_user();
if ($user['role'] === 'student') {
    $filters['student_id'] = $user['student_id'];
} elseif ($user['role'] === 'teacher') {
    $filters['teacher_id'] = $user['teacher_id'];
}
$filters['include_drafts'] = $user['role'] === 'admin';

$rows = (new CourseModel())->search($filters);
// Teachers also see their own unpublished courses in the catalog.
if ($user['role'] === 'teacher' && $filters['scope'] === 'all') {
    $own = (new CourseModel())->search(['teacher_id' => $user['teacher_id'], 'scope' => 'teaching'] + $filters);
    $ids = array_column($rows, 'id');
    foreach ($own as $c) {
        if (!in_array($c['id'], $ids)) {
            $rows[] = $c;
        }
    }
}

$courses = array_map(function (array $c) use ($user) {
    $isOwner = $user['role'] === 'admin' || ($user['role'] === 'teacher' && (int) $c['teacher_id'] === (int) $user['teacher_id']);
    return [
        'id'                => (int) $c['id'],
        'code'              => $c['code'],
        'title'             => $c['title'],
        'description'       => mb_strimwidth($c['description'], 0, 140, '…'),
        'category'          => $c['category_name'] ?? 'General',
        'teacher'           => $c['teacher_name'] ?? 'Unassigned',
        'image'             => course_image_url($c['image']),
        'gradient'          => course_gradient((int) $c['id']),
        'initials'          => initials($c['title']),
        'credit_hours'      => num($c['credit_hours']),
        'enrolled'          => (int) $c['enrolled_count'],
        'capacity'          => (int) $c['capacity'],
        'materials'         => (int) $c['material_count'],
        'requires_approval' => (bool) $c['requires_approval'],
        'status'            => $c['status'],
        'enrollment_status' => $c['enrollment_status'] ?? null,
        'can_manage'        => $isOwner,
        'url'               => url('course/view', ['id' => $c['id']]),
        'edit_url'          => $isOwner ? url('course/edit', ['id' => $c['id']]) : null,
    ];
}, $rows);

json_response(['success' => true, 'count' => count($courses), 'courses' => $courses]);
