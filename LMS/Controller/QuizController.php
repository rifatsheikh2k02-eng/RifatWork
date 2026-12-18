<?php
/**
 * Quizzes: MCQ builder (teacher/admin), timed attempts with AJAX (student),
 * automatic scoring, result review and per-quiz results.
 */
defined('LMS_APP') or exit('No direct script access.');

class QuizController extends BaseController
{
    /** Seconds of grace after the timer ends, to absorb network delay on submit. */
    public const GRACE_SECONDS = 30;

    public function __construct()
    {
        require_login();
        parent::__construct();
    }

    public function index(): void
    {
        if (has_role('student')) {
            $list = $this->quizzes->forStudent((int) $this->studentId());
        } else {
            $list = $this->quizzes->forOwner(has_role('admin') ? null : $this->teacherId());
        }
        view('quizzes/index', ['pageTitle' => 'Quizzes', 'quizzes' => $list]);
    }

    public function view(): void
    {
        $quiz = $this->accessibleQuiz(input_int('id'));
        $course = $this->courses->find((int) $quiz['course_id']);
        $canManage = $this->canManageCourse($course);
        $data = ['pageTitle' => $quiz['title'], 'quiz' => $quiz, 'course' => $course, 'canManage' => $canManage];
        if ($canManage) {
            $data['questions'] = $this->quizzes->questions((int) $quiz['id'], true);
            $data['results'] = $this->quizzes->results((int) $quiz['id']);
        } else {
            $data['attempts'] = $this->quizzes->studentAttempts((int) $quiz['id'], (int) $this->studentId());
            $data['availability'] = self::availability($quiz);
        }
        view('quizzes/view', $data);
    }

    public function create(): void
    {
        require_role('admin', 'teacher');
        $quiz = ['course_id' => input_int('course_id'), 'duration_minutes' => 15, 'max_attempts' => 1, 'is_published' => 1];
        $questions = [];
        $errors = [];
        if (is_post()) {
            verify_csrf();
            [$quiz, $questions, $errors] = $this->validateQuiz(true);
            if (!$errors) {
                $quiz['created_by'] = user_id();
                $id = $this->quizzes->create($quiz, $questions);
                $course = $this->courses->find((int) $quiz['course_id']);
                if ($quiz['is_published']) {
                    $this->notifyStudents($course, $quiz['title'], $id);
                }
                log_activity('quiz.create', "Created quiz \"{$quiz['title']}\" with " . count($questions) . " questions in {$course['code']}");
                flash('success', 'Quiz created with ' . count($questions) . ' questions.');
                redirect('quiz/view', ['id' => $id]);
            }
        }
        $this->form($quiz, $questions, $errors, false, false);
    }

    public function edit(): void
    {
        require_role('admin', 'teacher');
        $existing = $this->manageable(input_int('id'));
        $locked = $this->quizzes->hasAttempts((int) $existing['id']);
        $quiz = $existing;
        $questions = $this->questionsForForm((int) $existing['id']);
        $errors = [];
        if (is_post()) {
            verify_csrf();
            [$quiz, $newQuestions, $errors] = $this->validateQuiz(!$locked);
            if (!$errors) {
                $this->quizzes->update((int) $existing['id'], $quiz, $locked ? null : $newQuestions);
                if (!$existing['is_published'] && $quiz['is_published']) {
                    $this->notifyStudents($this->courses->find((int) $quiz['course_id']), $quiz['title'], (int) $existing['id']);
                }
                log_activity('quiz.update', "Updated quiz \"{$quiz['title']}\"");
                flash('success', 'Quiz updated.');
                redirect('quiz/view', ['id' => $existing['id']]);
            }
            $quiz['id'] = $existing['id'];
            if (!$locked) {
                $questions = $newQuestions;
            }
        }
        $this->form($quiz, $questions, $errors, true, $locked);
    }

    public function delete(): void
    {
        require_role('admin', 'teacher');
        if (!is_post()) {
            abort(405, 'Method not allowed.');
        }
        verify_csrf();
        $quiz = $this->manageable(input_int('id'));
        $this->quizzes->delete((int) $quiz['id']);
        $this->results->recalculateCourse((int) $quiz['course_id']);
        log_activity('quiz.delete', "Deleted quiz \"{$quiz['title']}\"");
        flash('success', 'Quiz deleted.');
        redirect('quiz/index');
    }

    public function publish(): void
    {
        require_role('admin', 'teacher');
        if (!is_post()) {
            abort(405, 'Method not allowed.');
        }
        verify_csrf();
        $quiz = $this->manageable(input_int('id'));
        $publish = !$quiz['is_published'];
        if ($publish && (int) $quiz['question_count'] === 0) {
            flash('error', 'Add at least one question before publishing.');
            redirect('quiz/view', ['id' => $quiz['id']]);
        }
        $this->quizzes->setPublished((int) $quiz['id'], $publish);
        if ($publish) {
            $this->notifyStudents($this->courses->find((int) $quiz['course_id']), $quiz['title'], (int) $quiz['id']);
        }
        log_activity('quiz.' . ($publish ? 'publish' : 'unpublish'), "\"{$quiz['title']}\"");
        flash('success', $publish ? 'Quiz published. Students can now attempt it.' : 'Quiz unpublished.');
        redirect('quiz/view', ['id' => $quiz['id']]);
    }

    /** Quiz player page. Questions are loaded with AJAX by JS/quiz.js. */
    public function attempt(): void
    {
        require_role('student');
        $quiz = $this->accessibleQuiz(input_int('id'));
        $availability = self::availability($quiz);
        $active = $this->quizzes->activeAttempt((int) $quiz['id'], (int) $this->studentId());
        $used = $this->quizzes->submittedAttemptCount((int) $quiz['id'], (int) $this->studentId());
        if (!$active && ($availability !== null || $used >= (int) $quiz['max_attempts'])) {
            flash('error', $availability ?? 'You have used all attempts for this quiz.');
            redirect('quiz/view', ['id' => $quiz['id']]);
        }
        view('quizzes/attempt', ['pageTitle' => $quiz['title'], 'quiz' => $quiz]);
    }

    /** Review a submitted attempt: score plus correct/incorrect answers. */
    public function result(): void
    {
        $attempt = $this->quizzes->findAttempt(input_int('attempt'));
        if (!$attempt || $attempt['status'] !== 'submitted') {
            abort(404, 'Result not found.');
        }
        $isOwner = has_role('student') && (int) $attempt['student_id'] === (int) $this->studentId();
        $isManager = has_role('admin') || (has_role('teacher') && (int) $attempt['teacher_id'] === (int) $this->teacherId());
        if (!$isOwner && !$isManager) {
            abort(403, 'You cannot view this result.');
        }
        view('quizzes/result', [
            'pageTitle' => 'Quiz result',
            'attempt'   => $attempt,
            'review'    => $this->quizzes->review((int) $attempt['id'], (int) $attempt['quiz_id']),
        ]);
    }

    // ------------------------------------------------------- AJAX attempt API
    // Called from ajax/quiz.php. Each returns an array that is sent as JSON.

    /** Start or resume an attempt and return the questions (without answers) and remaining time. */
    public static function apiLoad(int $quizId, int $studentId): array
    {
        $model = new QuizModel();
        $quiz = $model->find($quizId);
        if (!$quiz || !$quiz['is_published'] || !(new CourseModel())->isEnrolled($studentId, (int) $quiz['course_id'])) {
            return ['success' => false, 'message' => 'Quiz not available.'];
        }
        $attempt = $model->activeAttempt($quizId, $studentId);
        if ($attempt && self::secondsLeft($attempt, $quiz) <= -self::GRACE_SECONDS) {
            $done = $model->finalizeAttempt((int) $attempt['id']);
            (new ResultModel())->recalculate($studentId, (int) $quiz['course_id']);
            return ['success' => false, 'expired' => true, 'message' => 'Time ran out. Your saved answers were submitted.',
                    'result_url' => url('quiz/result', ['attempt' => $done['id']])];
        }
        if (!$attempt) {
            if (($reason = self::availability($quiz)) !== null) {
                return ['success' => false, 'message' => $reason];
            }
            if ($model->submittedAttemptCount($quizId, $studentId) >= (int) $quiz['max_attempts']) {
                return ['success' => false, 'message' => 'You have used all attempts for this quiz.'];
            }
            if ((int) $quiz['question_count'] === 0) {
                return ['success' => false, 'message' => 'This quiz has no questions yet.'];
            }
            $attempt = $model->startAttempt($quizId, $studentId, (float) $quiz['total_marks']);
            log_activity('quiz.start', "Started quiz \"{$quiz['title']}\" (attempt {$attempt['attempt_no']})");
        }
        $questions = array_map(fn($q) => [
            'id'      => (int) $q['id'],
            'text'    => $q['question_text'],
            'marks'   => (float) $q['marks'],
            'options' => array_map(fn($o) => ['id' => (int) $o['id'], 'text' => $o['option_text']], $q['options']),
        ], $model->questions($quizId, false));

        return [
            'success'      => true,
            'attempt_id'   => (int) $attempt['id'],
            'attempt_no'   => (int) $attempt['attempt_no'],
            'title'        => $quiz['title'],
            'total_marks'  => (float) $quiz['total_marks'],
            'seconds_left' => max(0, self::secondsLeft($attempt, $quiz)),
            'questions'    => $questions,
            'answers'      => array_map('intval', $model->answers((int) $attempt['id'])),
        ];
    }

    /** Auto-save one answer while the attempt is running. */
    public static function apiSave(int $attemptId, int $studentId, int $questionId, ?int $optionId): array
    {
        $model = new QuizModel();
        [$attempt, $quiz, $error] = self::ownedRunningAttempt($model, $attemptId, $studentId);
        if ($error) {
            return $error;
        }
        if (self::secondsLeft($attempt, $quiz) < -self::GRACE_SECONDS) {
            return ['success' => false, 'message' => 'Time is up. This answer was not saved.'];
        }
        if (!$model->saveAnswer($attemptId, (int) $quiz['id'], $questionId, $optionId)) {
            return ['success' => false, 'message' => 'Invalid answer.'];
        }
        return ['success' => true, 'saved' => $questionId];
    }

    /** Submit the attempt: save the final answers (if still in time), score it and update results. */
    public static function apiSubmit(int $attemptId, int $studentId, array $answers): array
    {
        $model = new QuizModel();
        [$attempt, $quiz, $error] = self::ownedRunningAttempt($model, $attemptId, $studentId);
        if ($error) {
            return $error;
        }
        $inTime = self::secondsLeft($attempt, $quiz) >= -self::GRACE_SECONDS;
        if ($inTime) {
            foreach ($answers as $questionId => $optionId) {
                if (filter_var($questionId, FILTER_VALIDATE_INT) && filter_var($optionId, FILTER_VALIDATE_INT)) {
                    $model->saveAnswer($attemptId, (int) $quiz['id'], (int) $questionId, (int) $optionId);
                }
            }
        }
        $done = $model->finalizeAttempt($attemptId);
        (new ResultModel())->recalculate($studentId, (int) $quiz['course_id']);
        $percentage = (float) $done['total_marks'] > 0 ? round($done['score'] / $done['total_marks'] * 100, 1) : 0;
        log_activity('quiz.submit', "Submitted quiz \"{$quiz['title']}\" (" . num($done['score']) . '/' . num($done['total_marks']) . ')');
        if ($quiz['teacher_id']) {
            $teacherUser = (new CourseModel())->find((int) $quiz['course_id'])['teacher_user_id'] ?? null;
            if ($teacherUser) {
                notify((int) $teacherUser, current_user()['name'] . " completed \"{$quiz['title']}\": " . num($done['score']) . '/' . num($done['total_marks']),
                    'index.php?r=quiz/view&id=' . $quiz['id']);
            }
        }
        return [
            'success'     => true,
            'late'        => !$inTime,
            'score'       => (float) $done['score'],
            'total_marks' => (float) $done['total_marks'],
            'percentage'  => $percentage,
            'grade'       => grade_for($percentage),
            'result_url'  => url('quiz/result', ['attempt' => $done['id']]),
        ];
    }

    // ---------------------------------------------------------------- helpers

    /** Null when the quiz can be attempted now, otherwise the reason it cannot. */
    public static function availability(array $quiz): ?string
    {
        if (!$quiz['is_published']) {
            return 'This quiz is not published yet.';
        }
        if ($quiz['available_from'] && time() < strtotime($quiz['available_from'])) {
            return 'This quiz opens on ' . format_datetime($quiz['available_from']) . '.';
        }
        if ($quiz['available_until'] && time() > strtotime($quiz['available_until'])) {
            return 'This quiz closed on ' . format_datetime($quiz['available_until']) . '.';
        }
        return null;
    }

    private static function secondsLeft(array $attempt, array $quiz): int
    {
        return strtotime($attempt['started_at']) + (int) $quiz['duration_minutes'] * 60 - time();
    }

    private static function ownedRunningAttempt(QuizModel $model, int $attemptId, int $studentId): array
    {
        $attempt = $model->findAttempt($attemptId);
        if (!$attempt || (int) $attempt['student_id'] !== $studentId) {
            return [null, null, ['success' => false, 'message' => 'Attempt not found.']];
        }
        if ($attempt['status'] !== 'in_progress') {
            return [null, null, ['success' => false, 'message' => 'This attempt was already submitted.',
                                 'result_url' => url('quiz/result', ['attempt' => $attemptId])]];
        }
        return [$attempt, $model->find((int) $attempt['quiz_id']), null];
    }

    /** Quiz visible to the user: managers always; students only if enrolled and published. */
    private function accessibleQuiz(int $id): array
    {
        $quiz = $this->quizzes->find($id);
        if (!$quiz) {
            abort(404, 'Quiz not found.');
        }
        $course = $this->courses->find((int) $quiz['course_id']);
        if ($this->canManageCourse($course)) {
            return $quiz;
        }
        if (!has_role('student') || !$quiz['is_published'] || !$this->courses->isEnrolled((int) $this->studentId(), (int) $quiz['course_id'])) {
            abort(403, 'This quiz is not available to you.');
        }
        return $quiz;
    }

    private function manageable(int $id): array
    {
        $quiz = $this->quizzes->find($id);
        if (!$quiz) {
            abort(404, 'Quiz not found.');
        }
        $this->manageableCourse((int) $quiz['course_id']);
        return $quiz;
    }

    private function notifyStudents(array $course, string $title, int $quizId): void
    {
        foreach ($this->courses->studentUserIds((int) $course['id']) as $uid) {
            notify($uid, "New quiz \"$title\" in {$course['code']}", 'index.php?r=quiz/view&id=' . $quizId);
        }
    }

    private function questionsForForm(int $quizId): array
    {
        $out = [];
        foreach ($this->quizzes->questions($quizId, true) as $q) {
            $correct = 0;
            foreach ($q['options'] as $i => $o) {
                if ($o['is_correct']) {
                    $correct = $i;
                }
            }
            $out[] = ['text' => $q['question_text'], 'marks' => num($q['marks']),
                      'options' => array_column($q['options'], 'option_text'), 'correct' => $correct];
        }
        return $out;
    }

    private function form(array $quiz, array $questions, array $errors, bool $isEdit, bool $locked): void
    {
        foreach (['available_from', 'available_until'] as $f) {
            if (!empty($quiz[$f]) && strtotime($quiz[$f])) {
                $quiz[$f] = date('Y-m-d\TH:i', strtotime($quiz[$f]));
            }
        }
        view('quizzes/form', [
            'pageTitle' => $isEdit ? 'Edit quiz' : 'Create quiz',
            'quiz'      => $quiz,
            'questions' => $questions,
            'errors'    => $errors,
            'isEdit'    => $isEdit,
            'locked'    => $locked,
            'courses'   => $this->ownedCourses(),
        ]);
    }

    /** Returns [$quizData, $questions, $errors]. */
    private function validateQuiz(bool $withQuestions): array
    {
        $d = [];
        foreach (['course_id', 'title', 'description', 'duration_minutes', 'max_attempts', 'available_from', 'available_until'] as $f) {
            $d[$f] = trim((string) ($_POST[$f] ?? ''));
        }
        $d['is_published'] = !empty($_POST['is_published']) ? 1 : 0;
        $errors = validate($d, [
            'course_id' => 'required|integer', 'title' => 'required|min:3|max:150', 'description' => 'max:1000',
            'duration_minutes' => 'required|integer|between:1,300', 'max_attempts' => 'required|integer|between:1,10',
            'available_from' => 'datetime', 'available_until' => 'datetime',
        ], ['course_id' => 'Course', 'duration_minutes' => 'Duration', 'max_attempts' => 'Allowed attempts']);
        if (!isset($errors['course_id']) && !$this->canManageCourse($this->courses->find((int) $d['course_id']))) {
            $errors['course_id'] = 'Choose one of your own courses.';
        }
        foreach (['available_from', 'available_until'] as $f) {
            $d[$f] = $d[$f] !== '' && !isset($errors[$f]) ? date('Y-m-d H:i:s', strtotime($d[$f])) : '';
        }
        if ($d['available_from'] && $d['available_until'] && $d['available_until'] <= $d['available_from']) {
            $errors['available_until'] = 'The closing time must be after the opening time.';
        }

        $questions = [];
        if ($withQuestions) {
            $raw = is_array($_POST['questions'] ?? null) ? $_POST['questions'] : [];
            foreach (array_values($raw) as $i => $q) {
                $n = $i + 1;
                $text = trim((string) ($q['text'] ?? ''));
                $marks = trim((string) ($q['marks'] ?? '1'));
                $options = array_values(array_filter(array_map(fn($o) => trim((string) $o), (array) ($q['options'] ?? [])), fn($o) => $o !== ''));
                $correct = filter_var($q['correct'] ?? null, FILTER_VALIDATE_INT);
                // The correct index refers to the original option list; remap it after removing empty options.
                $originalOptions = array_map(fn($o) => trim((string) $o), (array) ($q['options'] ?? []));
                if ($correct !== false && isset($originalOptions[$correct]) && $originalOptions[$correct] !== '') {
                    $correct = array_search($originalOptions[$correct], $options, true);
                } else {
                    $correct = false;
                }
                $questions[] = ['text' => $text, 'marks' => $marks, 'options' => $options, 'correct' => $correct === false ? -1 : $correct];
                if ($text === '') {
                    $errors["question_$n"] = "Question $n: enter the question text.";
                } elseif (!is_numeric($marks) || $marks <= 0 || $marks > 100) {
                    $errors["question_$n"] = "Question $n: marks must be between 0.5 and 100.";
                } elseif (count($options) < 2) {
                    $errors["question_$n"] = "Question $n: add at least two options.";
                } elseif (count($options) > 6) {
                    $errors["question_$n"] = "Question $n: use at most six options.";
                } elseif ($correct === false) {
                    $errors["question_$n"] = "Question $n: mark the correct answer.";
                } elseif (mb_strlen($text) > 2000) {
                    $errors["question_$n"] = "Question $n: the text is too long.";
                }
            }
            if (!$questions) {
                $errors['questions'] = 'Add at least one question.';
            }
        }
        return [$d, $questions, $errors];
    }
}
