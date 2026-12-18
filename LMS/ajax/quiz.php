<?php
/**
 * AJAX: quiz attempt API used by JS/quiz.js.
 *   GET  action=load&quiz_id=     -> start/resume attempt, questions without answers, remaining seconds
 *   POST action=save              -> attempt_id, question_id, option_id (auto-save)
 *   POST action=submit            -> attempt_id, answers[question_id]=option_id  -> score
 */
require dirname(__DIR__) . '/config/bootstrap.php';

if (!current_user()) {
    json_response(['success' => false, 'message' => 'Please sign in again.'], 401);
}
if (user_role() !== 'student') {
    json_response(['success' => false, 'message' => 'Only students can attempt quizzes.'], 403);
}
$studentId = (int) current_user()['student_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';
$int = fn($v) => filter_var($v, FILTER_VALIDATE_INT) !== false ? (int) $v : 0;

if ($action === 'load' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    $result = QuizController::apiLoad($int($_GET['quiz_id'] ?? 0), $studentId);
    json_response($result, $result['success'] ? 200 : 409);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(['success' => false, 'message' => 'Unknown action.'], 400);
}
verify_csrf();

if ($action === 'save') {
    $option = $int($_POST['option_id'] ?? 0);
    $result = QuizController::apiSave($int($_POST['attempt_id'] ?? 0), $studentId, $int($_POST['question_id'] ?? 0), $option ?: null);
    json_response($result, $result['success'] ? 200 : 409);
}

if ($action === 'submit') {
    $answers = is_array($_POST['answers'] ?? null) ? $_POST['answers'] : [];
    $result = QuizController::apiSubmit($int($_POST['attempt_id'] ?? 0), $studentId, $answers);
    json_response($result, $result['success'] ? 200 : 409);
}

json_response(['success' => false, 'message' => 'Unknown action.'], 400);
