<?php
/**
 * Announcements: admins publish to everyone / students / teachers, teachers publish to their courses.
 */
defined('LMS_APP') or exit('No direct script access.');

class AnnouncementController extends BaseController
{
    public function __construct()
    {
        require_login();
        parent::__construct();
    }

    public function index(): void
    {
        $courses = has_role('student')
            ? $this->courses->studentCourses((int) $this->studentId())
            : $this->ownedCourses();
        $courseId = input_int('course_id');
        view('announcements/index', [
            'pageTitle'     => 'Announcements',
            'announcements' => $this->announcements->visibleTo(current_user(), 0, $courseId ?: null),
            'courses'       => $courses,
            'courseId'      => $courseId,
        ]);
    }

    public function create(): void
    {
        require_role('admin', 'teacher');
        $data = ['course_id' => input_int('course_id') ?: '', 'audience' => 'all'];
        $errors = [];
        if (is_post()) {
            verify_csrf();
            foreach (['course_id', 'title', 'body', 'audience'] as $f) {
                $data[$f] = trim((string) ($_POST[$f] ?? ''));
            }
            $errors = validate($data, ['title' => 'required|min:3|max:150', 'body' => 'required|min:5|max:5000',
                                       'audience' => 'required|in:all,students,teachers', 'course_id' => 'integer']);
            $course = null;
            if ($data['course_id'] !== '') {
                $course = $this->courses->find((int) $data['course_id']);
                if (!$this->canManageCourse($course)) {
                    $errors['course_id'] = 'Choose one of your own courses.';
                }
                $data['audience'] = 'students';
            } elseif (!has_role('admin')) {
                $errors['course_id'] = 'Teachers publish announcements to one of their courses.';
            }
            if (!$errors) {
                $data['author_id'] = user_id();
                $this->announcements->create($data);
                $recipients = $course
                    ? $this->courses->studentUserIds((int) $course['id'])
                    : $this->announcements->audienceUserIds($data['audience'], user_id());
                $prefix = $course ? "New announcement in {$course['code']}: " : 'New announcement: ';
                foreach ($recipients as $uid) {
                    notify($uid, $prefix . $data['title'], 'index.php?r=announcement/index');
                }
                log_activity('announcement.create', 'Published "' . $data['title'] . '"' . ($course ? ' in ' . $course['code'] : ''));
                flash('success', 'Announcement published to ' . count($recipients) . ' ' . (count($recipients) === 1 ? 'person.' : 'people.'));
                redirect('announcement/index');
            }
        }
        view('announcements/form', [
            'pageTitle' => 'New announcement',
            'data'      => $data,
            'errors'    => $errors,
            'courses'   => $this->ownedCourses(),
        ]);
    }

    public function delete(): void
    {
        require_role('admin', 'teacher');
        if (!is_post()) {
            abort(405, 'Method not allowed.');
        }
        verify_csrf();
        $a = $this->announcements->find(input_int('id'));
        if (!$a) {
            abort(404, 'Announcement not found.');
        }
        if (!has_role('admin') && (int) $a['author_id'] !== user_id()) {
            abort(403, 'You can only delete your own announcements.');
        }
        $this->announcements->delete((int) $a['id']);
        log_activity('announcement.delete', 'Deleted "' . $a['title'] . '"');
        flash('success', 'Announcement deleted.');
        redirect('announcement/index');
    }
}
