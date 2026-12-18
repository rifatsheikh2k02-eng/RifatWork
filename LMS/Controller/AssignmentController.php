<?php
/**
 * Assignments: CRUD (teacher/admin), submission upload (student), grading and protected downloads.
 */
defined('LMS_APP') or exit('No direct script access.');

class AssignmentController extends BaseController
{
    public function __construct()
    {
        require_login();
        parent::__construct();
    }

    public function index(): void
    {
        $courseId = input_int('course_id');
        if (has_role('student')) {
            $list = $this->assignments->forStudent((int) $this->studentId(), $courseId ?: null);
            $courses = $this->courses->studentCourses((int) $this->studentId());
        } else {
            $list = $this->assignments->forOwner(has_role('admin') ? null : $this->teacherId(), $courseId ?: null);
            $courses = $this->ownedCourses();
        }
        view('assignments/index', ['pageTitle' => 'Assignments', 'assignments' => $list, 'courses' => $courses, 'courseId' => $courseId]);
    }

    public function view(): void
    {
        $assignment = $this->assignments->find(input_int('id'));
        if (!$assignment) {
            abort(404, 'Assignment not found.');
        }
        $course = $this->courses->find((int) $assignment['course_id']);
        if (!$this->canAccessCourseContent($course)) {
            abort(403, 'You are not enrolled in this course.');
        }
        $canManage = $this->canManageCourse($course);
        view('assignments/view', [
            'pageTitle'   => $assignment['title'],
            'assignment'  => $assignment,
            'course'      => $course,
            'canManage'   => $canManage,
            'submission'  => has_role('student') ? $this->assignments->studentSubmission((int) $assignment['id'], (int) $this->studentId()) : null,
            'submissions' => $canManage ? $this->assignments->submissions((int) $assignment['id']) : [],
            'enrolled'    => $canManage ? count($this->courses->enrolledStudents((int) $course['id'])) : 0,
        ]);
    }

    public function create(): void
    {
        require_role('admin', 'teacher');
        $assignment = ['course_id' => input_int('course_id'), 'max_marks' => '100', 'allow_late' => 0,
                       'due_date' => date('Y-m-d\TH:i', strtotime('+7 days 23:59'))];
        $errors = [];
        if (is_post()) {
            verify_csrf();
            [$assignment, $errors] = $this->validateAssignment();
            if (!$errors) {
                $assignment['created_by'] = user_id();
                $id = $this->assignments->create($assignment);
                $course = $this->courses->find((int) $assignment['course_id']);
                foreach ($this->courses->studentUserIds((int) $course['id']) as $uid) {
                    notify($uid, "New assignment \"{$assignment['title']}\" in {$course['code']}", 'index.php?r=assignment/view&id=' . $id);
                }
                log_activity('assignment.create', "Created assignment \"{$assignment['title']}\" in {$course['code']}");
                flash('success', 'Assignment created and students were notified.');
                redirect('assignment/view', ['id' => $id]);
            }
        }
        $this->form($assignment, $errors, false);
    }

    public function edit(): void
    {
        require_role('admin', 'teacher');
        $existing = $this->manageable(input_int('id'));
        $assignment = $existing;
        $assignment['due_date'] = date('Y-m-d\TH:i', strtotime($existing['due_date']));
        $errors = [];
        if (is_post()) {
            verify_csrf();
            [$assignment, $errors] = $this->validateAssignment();
            if (!$errors) {
                $this->assignments->update((int) $existing['id'], $assignment);
                if ((int) $existing['course_id'] !== (int) $assignment['course_id']) {
                    $this->results->recalculateCourse((int) $existing['course_id']);
                    $this->results->recalculateCourse((int) $assignment['course_id']);
                }
                log_activity('assignment.update', "Updated assignment \"{$assignment['title']}\"");
                flash('success', 'Assignment updated.');
                redirect('assignment/view', ['id' => $existing['id']]);
            }
            $assignment['id'] = $existing['id'];
        }
        $this->form($assignment, $errors, true);
    }

    public function delete(): void
    {
        require_role('admin', 'teacher');
        if (!is_post()) {
            abort(405, 'Method not allowed.');
        }
        verify_csrf();
        $assignment = $this->manageable(input_int('id'));
        $files = $this->assignments->submissionFiles((int) $assignment['id']);
        $this->assignments->delete((int) $assignment['id']);
        foreach ($files as $f) {
            delete_upload('assignments', $f);
        }
        $this->results->recalculateCourse((int) $assignment['course_id']);
        log_activity('assignment.delete', "Deleted assignment \"{$assignment['title']}\"");
        flash('success', 'Assignment deleted.');
        redirect('assignment/index');
    }

    /** Student uploads (or replaces) a submission. */
    public function submit(): void
    {
        require_role('student');
        if (!is_post()) {
            abort(405, 'Method not allowed.');
        }
        verify_csrf();
        $assignment = $this->assignments->find(input_int('id'));
        if (!$assignment) {
            abort(404, 'Assignment not found.');
        }
        $sid = (int) $this->studentId();
        if (!$this->courses->isEnrolled($sid, (int) $assignment['course_id'])) {
            abort(403, 'You are not enrolled in this course.');
        }
        $back = ['id' => $assignment['id']];
        $existing = $this->assignments->studentSubmission((int) $assignment['id'], $sid);
        if ($existing && $existing['marks'] !== null) {
            flash('error', 'This submission has already been graded and can no longer be changed.');
            redirect('assignment/view', $back);
        }
        $late = time() > strtotime($assignment['due_date']);
        if ($late && !$assignment['allow_late']) {
            flash('error', 'The deadline has passed and late submissions are not accepted.');
            redirect('assignment/view', $back);
        }
        $comments = input('comments');
        if (mb_strlen($comments) > 2000) {
            flash('error', 'Comments must not exceed 2000 characters.');
            redirect('assignment/view', $back);
        }
        $upload = handle_upload($_FILES['file'] ?? null, 'assignments', SUBMISSION_TYPES, MAX_UPLOAD_SIZE);
        if (!$upload['ok']) {
            flash('error', $upload['error']);
            redirect('assignment/view', $back);
        }
        $old = $this->assignments->saveSubmission((int) $assignment['id'], $sid, $upload, $comments, $late);
        delete_upload('assignments', $old);
        $course = $this->courses->find((int) $assignment['course_id']);
        if ($course['teacher_user_id']) {
            notify((int) $course['teacher_user_id'], current_user()['name'] . " submitted \"{$assignment['title']}\"",
                'index.php?r=assignment/view&id=' . $assignment['id']);
        }
        log_activity('assignment.submit', "Submitted \"{$assignment['title']}\"" . ($late ? ' (late)' : ''));
        flash('success', $old ? 'Your submission was replaced.' : 'Your assignment was submitted' . ($late ? ' (marked as late).' : '.'));
        redirect('assignment/view', $back);
    }

    /** Teacher/admin grades a submission. */
    public function grade(): void
    {
        require_role('admin', 'teacher');
        if (!is_post()) {
            abort(405, 'Method not allowed.');
        }
        verify_csrf();
        $sub = $this->assignments->findSubmission(input_int('submission_id'));
        if (!$sub) {
            abort(404, 'Submission not found.');
        }
        $this->manageableCourse((int) $sub['course_id']);
        $data = ['marks' => input('marks'), 'feedback' => input('feedback')];
        $errors = validate($data, ['marks' => 'required|numeric|between:0,' . (float) $sub['max_marks'], 'feedback' => 'max:2000']);
        if ($errors) {
            flash('error', reset($errors));
            redirect('assignment/view', ['id' => $sub['assignment_id']]);
        }
        $this->assignments->grade((int) $sub['id'], (float) $data['marks'], $data['feedback'], user_id());
        $this->results->recalculate((int) $sub['student_id'], (int) $sub['course_id']);
        notify((int) $sub['student_user_id'],
            "Your submission for \"{$sub['assignment_title']}\" was graded: " . num($data['marks']) . '/' . num($sub['max_marks']),
            'index.php?r=assignment/view&id=' . $sub['assignment_id']);
        log_activity('assignment.grade', "Graded {$sub['student_name']} on \"{$sub['assignment_title']}\": " . num($data['marks']));
        flash('success', 'Grade saved for ' . $sub['student_name'] . '.');
        redirect('assignment/view', ['id' => $sub['assignment_id']]);
    }

    /** Download a submission file: only the owner student, the course teacher or an admin. */
    public function download(): void
    {
        $sub = $this->assignments->findSubmission(input_int('id'));
        if (!$sub) {
            abort(404, 'Submission not found.');
        }
        $isOwner = has_role('student') && (int) $sub['student_id'] === (int) $this->studentId();
        $isManager = has_role('admin') || (has_role('teacher') && (int) $sub['teacher_id'] === (int) $this->teacherId());
        if (!$isOwner && !$isManager) {
            abort(403, 'You cannot download this submission.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file(UPLOAD_PATH . '/assignments/' . basename($sub['stored_name'])) ?: 'application/octet-stream';
        send_file('assignments', $sub['stored_name'], $sub['original_name'], $mime);
    }

    // ---------------------------------------------------------------- helpers

    private function manageable(int $id): array
    {
        $assignment = $this->assignments->find($id);
        if (!$assignment) {
            abort(404, 'Assignment not found.');
        }
        $this->manageableCourse((int) $assignment['course_id']);
        return $assignment;
    }

    private function form(array $assignment, array $errors, bool $isEdit): void
    {
        view('assignments/form', [
            'pageTitle'  => $isEdit ? 'Edit assignment' : 'New assignment',
            'assignment' => $assignment,
            'errors'     => $errors,
            'isEdit'     => $isEdit,
            'courses'    => $this->ownedCourses(),
        ]);
    }

    private function validateAssignment(): array
    {
        $d = [];
        foreach (['course_id', 'title', 'description', 'due_date', 'max_marks'] as $f) {
            $d[$f] = trim((string) ($_POST[$f] ?? ''));
        }
        $d['allow_late'] = !empty($_POST['allow_late']) ? 1 : 0;
        $errors = validate($d, [
            'course_id' => 'required|integer', 'title' => 'required|min:3|max:150', 'description' => 'required|min:10',
            'due_date' => 'required|datetime', 'max_marks' => 'required|numeric|between:1,1000',
        ], ['course_id' => 'Course', 'due_date' => 'Due date', 'max_marks' => 'Maximum marks']);
        if (!isset($errors['course_id']) && !$this->canManageCourse($this->courses->find((int) $d['course_id']))) {
            $errors['course_id'] = 'Choose one of your own courses.';
        }
        if (!isset($errors['due_date'])) {
            $d['due_date'] = date('Y-m-d H:i:s', strtotime($d['due_date']));
        }
        return [$d, $errors];
    }
}
