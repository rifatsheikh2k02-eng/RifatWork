<?php
/**
 * Front controller.
 * Every page is reached through index.php?r=controller/action (e.g. index.php?r=course/view&id=1).
 */
require __DIR__ . '/config/bootstrap.php';

$routes = [
    'auth'         => 'AuthController',
    'admin'        => 'AdminController',
    'student'      => 'StudentController',
    'teacher'      => 'TeacherController',
    'course'       => 'CourseController',
    'assignment'   => 'AssignmentController',
    'quiz'         => 'QuizController',
    'result'       => 'ResultController',
    'announcement' => 'AnnouncementController',
];

$route = trim((string) ($_GET['r'] ?? ''), '/');
if ($route === '') {
    redirect(current_user() ? home_route() : 'auth/login');
}

[$name, $action] = array_pad(explode('/', $route, 2), 2, 'index');

if (!isset($routes[$name]) || !preg_match('/^[a-zA-Z]+$/', $action)) {
    abort(404, 'The page you requested does not exist.');
}

$class = $routes[$name];
$method = new ReflectionMethod($class, method_exists($class, $action) ? $action : '__construct');
// Only public, non-static actions declared on the controller itself can be called from a URL.
if ($method->getName() !== $action || !$method->isPublic() || $method->isStatic()
    || $method->getDeclaringClass()->getName() !== $class) {
    abort(404, 'The page you requested does not exist.');
}

try {
    (new $class())->$action();
} catch (PDOException $e) {
    error_log('Database error: ' . $e->getMessage());
    abort(500, 'A database error occurred. Please try again.');
}
