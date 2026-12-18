<?php
/**
 * Courses: catalog, details, CRUD, enrollment, enrollment approval and course materials.
 */
defined('LMS_APP') or exit('No direct script access.');

class CourseController extends BaseController
{
    public function __construct()
    {
        require_login();
        parent::__construct();
    }

    /** Course catalog. The list itself is loaded and filtered with AJAX (ajax/courses.php). */
    public function index(): void
    {
        view('courses/index', [
            'pageTitle'  => 'Course catalog',
            'categories' => $this->courses->categories(),
        ]);
    }

    public function view(): void
    {
        $course = $this->courses->find(input_int('id'));
        if (!$course) {
            abort(404, 'Course not found.');
        }
        $canManage = $this->canManageCourse($course);
        if ($course['status'] !== 'published' && !$canManage) {
            $sid = $this->studentId();
            if (!$sid || !$this->courses->enrollment($sid, (int) $course['id'])) {
                abort(404, 'Course not found.');
            }
        }
        $hasAccess = $this->canAccessCourseContent($course);
        $sid = $this->studentId();
        $data = [
            'pageTitle'  => $course['title'],
            'course'     => $course,
            'canManage'  => $canManage,
            'hasAccess'  => $hasAccess,
            'enrollment' => $sid ? $this->courses->enrollment($sid, (int) $course['id']) : null,
            'materials'  => [], 'assignments' => [], 'quizzes' => [], 'students' => [], 'pending' => [],
            'announcements' => [],
        ];
        if ($hasAccess) {
            $data['materials'] = $this->courses->materials((int) $course['id']);
            $data['announcements'] = $this->announcements->visibleTo(current_user(), 0, (int) $course['id']);
            if (has_role('student')) {
                $data['assignments'] = $this->assignments->forStudent((int) $sid, (int) $course['id']);
                $data['quizzes'] = $this->quizzes->forStudent((int) $sid, (int) $course['id']);
            } else {
                $data['assignments'] = $this->assignments->forCourse((int) $course['id']);
                $data['quizzes'] = $this->quizzes->forCourse((int) $course['id']);
            }
        }
        if ($canManage) {
            $data['students'] = $this->courses->enrolledStudents((int) $course['id']);
            $data['pending'] = $this->courses->enrolledStudents((int) $course['id'], 'pending');
        }
        view('courses/view', $data);
    }

    public function create(): void
    {
        require_role('admin', 'teacher');
        $course = ['status' => 'published', 'credit_hours' => '3', 'capacity' => '60', 'requires_approval' => 0,
                   'teacher_id' => $this->teacherId()];
        $errors = [];
        if (is_post()) {
            verify_csrf();
            [$course, $errors] = $this->validateCourse(0);
            if (!$errors) {
                $id = $this->courses->create($course);
                log_activity('course.create', "Created course {$course['code']} {$course['title']}");
                flash('success', 'Course created. You can now upload materials and add assignments.');
                redirect('course/view', ['id' => $id]);
            }
        }
        $this->form($course, $errors, false);
    }

    public function edit(): void
    {
        require_role('admin', 'teacher');
        $existing = $this->manageableCourse(input_int('id'));
        $course = $existing;
        $errors = [];
        if (is_post()) {
            verify_csrf();
            [$course, $errors] = $this->validateCourse((int) $existing['id'], $existing);
            if (!$errors) {
                $this->courses->update((int) $existing['id'], $course);
                if ($existing['image'] && $course['image'] !== $existing['image']) {
                    delete_upload('courses', $existing['image']);
                }
                log_activity('course.update', "Updated course {$course['code']}");
                flash('success', 'Course updated.');
                redirect('course/view', ['id' => $existing['id']]);
            }
            $course['id'] = $existing['id'];
        }
        $this->form($course, $errors, true);
    }

    public function delete(): void
    {
        require_role('admin', 'teacher');
        if (!is_post()) {
            abort(405, 'Method not allowed.');
        }
        verify_csrf();
        $course = $this->manageableCourse(input_int('id'));
        $files = $this->courses->courseFiles((int) $course['id']);
        $this->courses->delete((int) $course['id']);
        foreach ($files['materials'] as $f) {
            delete_upload('materials', $f);
        }
        foreach ($files['assignments'] as $f) {
            delete_upload('assignments', $f);
        }
        delete_upload('courses', $course['image']);
        log_activity('course.delete', "Deleted course {$course['code']} {$course['title']}");
        flash('success', 'Course "' . $course['title'] . '" was deleted.');
        redirect(has_role('admin') ? 'course/index' : 'teacher/courses');
    }

    // ------------------------------------------------------------- enrollment

    /**
     * Shared enrollment logic used by the form fallback and ajax/enroll.php.
     * Returns ['success' => bool, 'message' => string, 'status' => string|null].
     */
    public static function enrollStudent(int $studentId, int $courseId): array
    {
        $courses = new CourseModel();
        $course = $courses->find($courseId);
        if (!$course || $course['status'] !== 'published') {
            return ['success' => false, 'message' => 'This course is not open for enrollment.', 'status' => null];
        }
        $existing = $courses->enrollment($studentId, $courseId);
        if ($existing && $existing['status'] !== 'rejected') {
            return ['success' => false, 'status' => $existing['status'],
                    'message' => $existing['status'] === 'pending' ? 'Your request is already waiting for approval.' : 'You are already enrolled in this course.'];
        }
        if ((int) $course['enrolled_count'] >= (int) $course['capacity']) {
            return ['success' => false, 'message' => 'This course is full.', 'status' => null];
        }
        $status = $course['requires_approval'] ? 'pending' : 'approved';
        $courses->enroll($studentId, $courseId, $status);

        $student = current_user();
        if ($course['teacher_user_id']) {
            notify((int) $course['teacher_user_id'],
                $status === 'pending'
                    ? "{$student['name']} requested to join {$course['code']}"
                    : "{$student['name']} enrolled in {$course['code']}",
                $status === 'pending' ? 'index.php?r=teacher/enrollments' : 'index.php?r=course/view&id=' . $courseId);
        }
        log_activity('enroll', ($status === 'pending' ? 'Requested enrollment in ' : 'Enrolled in ') . $course['code']);
        return [
            'success' => true,
            'status'  => $status,
            'message' => $status === 'pending'
                ? 'Request sent. You will be notified when the teacher or admin approves it.'
                : 'You are now enrolled in ' . $course['title'] . '.',
        ];
    }

    /** Non-JavaScript fallback for the Enroll button. */
    public function enroll(): void
    {
        require_role('student');
        if (!is_post()) {
            abort(405, 'Method not allowed.');
        }
        verify_csrf();
        $result = self::enrollStudent((int) $this->studentId(), input_int('id'));
        flash($result['success'] ? 'success' : 'error', $result['message']);
        redirect('course/view', ['id' => input_int('id')]);
    }

    /** Student leaves a course or cancels a pending request. */
    public function unenroll(): void
    {
        require_role('student');
        if (!is_post()) {
            abort(405, 'Method not allowed.');
        }
        verify_csrf();
        $course = $this->courses->find(input_int('id'));
        if ($course) {
            $this->courses->unenroll((int) $this->studentId(), (int) $course['id']);
            log_activity('unenroll', 'Left course ' . $course['code']);
            flash('success', 'You left ' . $course['title'] . '.');
        }
        redirect('student/courses');
    }

    /** Approve or reject an enrollment request (admin or the course teacher). */
    public function decide(): void
    {
        require_role('admin', 'teacher');
        if (!is_post()) {
            abort(405, 'Method not allowed.');
        }
        verify_csrf();
        $enrollment = $this->courses->findEnrollment(input_int('id'));
        $decision = input('decision');
        if (!$enrollment || !in_array($decision, ['approved', 'rejected'], true)) {
            abort(404, 'Enrollment request not found.');
        }
        $this->manageableCourse((int) $enrollment['course_id']);
        if ($decision === 'approved') {
            $course = $this->courses->find((int) $enrollment['course_id']);
            if ($enrollment['status'] !== 'approved' && (int) $course['enrolled_count'] >= (int) $course['capacity']) {
                flash('error', 'The course is full. Increase the capacity before approving more students.');
                redirect_back(home_route());
            }
        }
        $this->courses->setEnrollmentStatus((int) $enrollment['id'], $decision);
        notify((int) $enrollment['student_user_id'],
            "Your enrollment in {$enrollment['course_code']} was $decision.",
            'index.php?r=course/view&id=' . $enrollment['course_id']);
        log_activity('enroll.' . ($decision === 'approved' ? 'approve' : 'reject'),
            ucfirst($decision) . " {$enrollment['student_name']} for {$enrollment['course_code']}");
        flash('success', "{$enrollment['student_name']} was $decision for {$enrollment['course_code']}.");
        redirect_back(home_route());
    }

    // -------------------------------------------------------------- materials

    public function uploadMaterial(): void
    {
        require_role('admin', 'teacher');
        if (!is_post()) {
            abort(405, 'Method not allowed.');
        }
        verify_csrf();
        $course = $this->manageableCourse(input_int('course_id'));
        $data = ['title' => input('title'), 'description' => input('description')];
        $errors = validate($data, ['title' => 'required|max:150', 'description' => 'max:500']);
        if ($errors) {
            flash('error', reset($errors));
            redirect('course/view', ['id' => $course['id'], 'tab' => 'materials']);
        }
        $upload = handle_upload($_FILES['file'] ?? null, 'materials', MATERIAL_TYPES, MAX_UPLOAD_SIZE);
        if (!$upload['ok']) {
            flash('error', $upload['error']);
            redirect('course/view', ['id' => $course['id'], 'tab' => 'materials']);
        }
        $this->courses->addMaterial([
            'course_id' => $course['id'], 'uploaded_by' => user_id(), 'title' => $data['title'], 'description' => $data['description'],
            'original_name' => $upload['original'], 'stored_name' => $upload['stored'], 'mime_type' => $upload['mime'], 'file_size' => $upload['size'],
        ]);
        foreach ($this->courses->studentUserIds((int) $course['id']) as $uid) {
            notify($uid, "New material in {$course['code']}: {$data['title']}", 'index.php?r=course/view&id=' . $course['id'] . '&tab=materials');
        }
        log_activity('material.upload', "Uploaded \"{$data['title']}\" to {$course['code']}");
        flash('success', 'Material uploaded.');
        redirect('course/view', ['id' => $course['id'], 'tab' => 'materials']);
    }

    public function deleteMaterial(): void
    {
        require_role('admin', 'teacher');
        if (!is_post()) {
            abort(405, 'Method not allowed.');
        }
        verify_csrf();
        $material = $this->courses->findMaterial(input_int('id'));
        if (!$material) {
            abort(404, 'Material not found.');
        }
        $course = $this->manageableCourse((int) $material['course_id']);
        $this->courses->deleteMaterial((int) $material['id']);
        delete_upload('materials', $material['stored_name']);
        log_activity('material.delete', "Deleted \"{$material['title']}\" from {$course['code']}");
        flash('success', 'Material deleted.');
        redirect('course/view', ['id' => $course['id'], 'tab' => 'materials']);
    }

    /** Download a material: only for enrolled students, the course teacher and admins. */
    public function download(): void
    {
        $material = $this->courses->findMaterial(input_int('id'));
        if (!$material) {
            abort(404, 'Material not found.');
        }
        $course = $this->courses->find((int) $material['course_id']);
        if (!$this->canAccessCourseContent($course)) {
            abort(403, 'Enroll in this course to download its materials.');
        }
        send_file('materials', $material['stored_name'], $material['original_name'], $material['mime_type']);
    }

    // ---------------------------------------------------------------- helpers

    private function form(array $course, array $errors, bool $isEdit): void
    {
        view('courses/form', [
            'pageTitle'  => $isEdit ? 'Edit course' : 'Create course',
            'course'     => $course,
            'errors'     => $errors,
            'isEdit'     => $isEdit,
            'categories' => $this->courses->categories(),
            'teachers'   => has_role('admin') ? $this->users->activeTeachers() : [],
        ]);
    }

    /** Read, validate and (if valid) store the uploaded image. Returns [$data, $errors]. */
    private function validateCourse(int $id, array $existing = []): array
    {
        $d = [];
        foreach (['code', 'title', 'description', 'category_id', 'new_category', 'teacher_id', 'credit_hours', 'capacity', 'status'] as $f) {
            $d[$f] = trim((string) ($_POST[$f] ?? ''));
        }
        $d['requires_approval'] = !empty($_POST['requires_approval']) ? 1 : 0;
        $d['image'] = $existing['image'] ?? null;
        if (!has_role('admin')) {
            $d['teacher_id'] = (string) $this->teacherId();
        }
        $errors = validate($d, [
            'code' => 'required|max:20', 'title' => 'required|min:3|max:150', 'description' => 'required|min:10',
            'category_id' => 'integer', 'new_category' => 'max:80', 'teacher_id' => 'integer',
            'credit_hours' => 'required|numeric|between:0.5,12', 'capacity' => 'required|integer|between:1,1000',
            'status' => 'required|in:draft,published,archived',
        ], ['code' => 'Course code', 'category_id' => 'Category', 'teacher_id' => 'Teacher']);
        if (!isset($errors['code']) && !preg_match('/^[A-Za-z0-9\-]+$/', $d['code'])) {
            $errors['code'] = 'Course code may contain only letters, numbers and dashes.';
        }
        if (!isset($errors['code']) && $this->courses->codeExists($d['code'], $id)) {
            $errors['code'] = 'Another course already uses this code.';
        }
        if (has_role('admin') && $d['teacher_id'] === '') {
            $errors['teacher_id'] = 'Please assign a teacher.';
        }
        if (!$errors && $d['new_category'] !== '') {
            $d['category_id'] = (string) $this->courses->addCategory($d['new_category']);
        }
        if (!$errors && !empty($_FILES['image']['name'])) {
            $upload = handle_upload($_FILES['image'], 'courses', IMAGE_TYPES, MAX_IMAGE_SIZE);
            if ($upload['ok']) {
                $d['image'] = $upload['stored'];
            } else {
                $errors['image'] = $upload['error'];
            }
        }
        if (!empty($_POST['remove_image']) && empty($upload['ok'])) {
            $d['image'] = null;
        }
        return [$d, $errors];
    }
}
