-- =====================================================================
--  EduSphere LMS - Student Learning Management System
--  Database export for MySQL 5.7+ / MariaDB 10.4+ (XAMPP)
--
--  Import this file in phpMyAdmin (Import tab) or run:
--      mysql -u root < lms_database.sql
--
--  Demo accounts (change these passwords after installing):
--      Admin   : admin@lms.edu     / Admin@123
--      Teacher : teacher@lms.edu   / Teacher@123
--      Student : student@lms.edu   / Student@123
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

DROP DATABASE IF EXISTS lms_db;
CREATE DATABASE lms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lms_db;

-- ---------------------------------------------------------------------
-- 1. users : one row per account (login identity + role)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','teacher','student') NOT NULL,
    status        ENUM('pending','active','suspended') NOT NULL DEFAULT 'active',
    phone         VARCHAR(30)  NULL,
    last_login    DATETIME     NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role_status (role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. students : student profile (1:1 with users)
-- ---------------------------------------------------------------------
CREATE TABLE students (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NOT NULL,
    student_no  VARCHAR(30)  NOT NULL,
    department  VARCHAR(100) NOT NULL,
    program     VARCHAR(100) NULL,
    semester    TINYINT UNSIGNED NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_students_user (user_id),
    UNIQUE KEY uq_students_no (student_no),
    CONSTRAINT fk_students_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. teachers : teacher profile (1:1 with users)
-- ---------------------------------------------------------------------
CREATE TABLE teachers (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED NOT NULL,
    employee_no   VARCHAR(30)  NOT NULL,
    department    VARCHAR(100) NOT NULL,
    designation   VARCHAR(100) NULL,
    qualification VARCHAR(150) NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_teachers_user (user_id),
    UNIQUE KEY uq_teachers_no (employee_no),
    CONSTRAINT fk_teachers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. categories : course categories (normalised lookup)
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. courses
-- ---------------------------------------------------------------------
CREATE TABLE courses (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code              VARCHAR(20)  NOT NULL,
    title             VARCHAR(150) NOT NULL,
    description       TEXT         NOT NULL,
    category_id       INT UNSIGNED NULL,
    teacher_id        INT UNSIGNED NULL,
    image             VARCHAR(255) NULL,
    credit_hours      DECIMAL(3,1) NOT NULL DEFAULT 3.0,
    capacity          INT UNSIGNED NOT NULL DEFAULT 60,
    requires_approval TINYINT(1)   NOT NULL DEFAULT 0,
    status            ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_courses_code (code),
    KEY idx_courses_status (status),
    KEY idx_courses_title (title),
    CONSTRAINT fk_courses_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    CONSTRAINT fk_courses_teacher  FOREIGN KEY (teacher_id)  REFERENCES teachers(id)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. enrollments : student <-> course (M:N) with approval status
-- ---------------------------------------------------------------------
CREATE TABLE enrollments (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id  INT UNSIGNED NOT NULL,
    course_id   INT UNSIGNED NOT NULL,
    status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved',
    enrolled_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at  DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_enrollment (student_id, course_id),
    KEY idx_enrollments_course_status (course_id, status),
    CONSTRAINT fk_enrollments_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_enrollments_course  FOREIGN KEY (course_id)  REFERENCES courses(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. course_materials : uploaded study files
-- ---------------------------------------------------------------------
CREATE TABLE course_materials (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    course_id     INT UNSIGNED NOT NULL,
    uploaded_by   INT UNSIGNED NULL,
    title         VARCHAR(150) NOT NULL,
    description   VARCHAR(500) NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name   VARCHAR(255) NOT NULL,
    mime_type     VARCHAR(120) NOT NULL,
    file_size     INT UNSIGNED NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_materials_stored (stored_name),
    KEY idx_materials_course (course_id),
    CONSTRAINT fk_materials_course FOREIGN KEY (course_id)   REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT fk_materials_user   FOREIGN KEY (uploaded_by) REFERENCES users(id)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. assignments
-- ---------------------------------------------------------------------
CREATE TABLE assignments (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    course_id   INT UNSIGNED NOT NULL,
    created_by  INT UNSIGNED NULL,
    title       VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    due_date    DATETIME NOT NULL,
    max_marks   DECIMAL(6,2) NOT NULL DEFAULT 100,
    allow_late  TINYINT(1) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_assignments_course_due (course_id, due_date),
    CONSTRAINT fk_assignments_course FOREIGN KEY (course_id)  REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT fk_assignments_user   FOREIGN KEY (created_by) REFERENCES users(id)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. assignment_submissions : one submission per student per assignment
-- ---------------------------------------------------------------------
CREATE TABLE assignment_submissions (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    assignment_id INT UNSIGNED NOT NULL,
    student_id    INT UNSIGNED NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name   VARCHAR(255) NOT NULL,
    file_size     INT UNSIGNED NOT NULL,
    comments      TEXT NULL,
    submitted_at  DATETIME NOT NULL,
    is_late       TINYINT(1) NOT NULL DEFAULT 0,
    marks         DECIMAL(6,2) NULL,
    feedback      TEXT NULL,
    graded_by     INT UNSIGNED NULL,
    graded_at     DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_submission (assignment_id, student_id),
    UNIQUE KEY uq_submission_stored (stored_name),
    KEY idx_submissions_student (student_id),
    CONSTRAINT fk_submissions_assignment FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    CONSTRAINT fk_submissions_student    FOREIGN KEY (student_id)    REFERENCES students(id)    ON DELETE CASCADE,
    CONSTRAINT fk_submissions_grader     FOREIGN KEY (graded_by)     REFERENCES users(id)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10. quizzes
-- ---------------------------------------------------------------------
CREATE TABLE quizzes (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    course_id        INT UNSIGNED NOT NULL,
    created_by       INT UNSIGNED NULL,
    title            VARCHAR(150) NOT NULL,
    description      TEXT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    max_attempts     TINYINT UNSIGNED NOT NULL DEFAULT 1,
    is_published     TINYINT(1) NOT NULL DEFAULT 0,
    available_from   DATETIME NULL,
    available_until  DATETIME NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_quizzes_course (course_id, is_published),
    CONSTRAINT fk_quizzes_course FOREIGN KEY (course_id)  REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT fk_quizzes_user   FOREIGN KEY (created_by) REFERENCES users(id)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11. quiz_questions
-- ---------------------------------------------------------------------
CREATE TABLE quiz_questions (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    quiz_id       INT UNSIGNED NOT NULL,
    question_text TEXT NOT NULL,
    marks         DECIMAL(5,2) NOT NULL DEFAULT 1,
    position      SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_questions_quiz (quiz_id, position),
    CONSTRAINT fk_questions_quiz FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12. quiz_options : MCQ choices, one or more flagged correct
-- ---------------------------------------------------------------------
CREATE TABLE quiz_options (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    question_id INT UNSIGNED NOT NULL,
    option_text VARCHAR(500) NOT NULL,
    is_correct  TINYINT(1) NOT NULL DEFAULT 0,
    position    SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_options_question (question_id),
    CONSTRAINT fk_options_question FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 13. quiz_attempts
-- ---------------------------------------------------------------------
CREATE TABLE quiz_attempts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    quiz_id      INT UNSIGNED NOT NULL,
    student_id   INT UNSIGNED NOT NULL,
    attempt_no   TINYINT UNSIGNED NOT NULL DEFAULT 1,
    status       ENUM('in_progress','submitted') NOT NULL DEFAULT 'in_progress',
    started_at   DATETIME NOT NULL,
    submitted_at DATETIME NULL,
    score        DECIMAL(6,2) NOT NULL DEFAULT 0,
    total_marks  DECIMAL(6,2) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_attempt_no (quiz_id, student_id, attempt_no),
    KEY idx_attempts_student (student_id),
    CONSTRAINT fk_attempts_quiz    FOREIGN KEY (quiz_id)    REFERENCES quizzes(id)  ON DELETE CASCADE,
    CONSTRAINT fk_attempts_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 14. quiz_answers : the option chosen for each question in an attempt
-- ---------------------------------------------------------------------
CREATE TABLE quiz_answers (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    attempt_id  INT UNSIGNED NOT NULL,
    question_id INT UNSIGNED NOT NULL,
    option_id   INT UNSIGNED NULL,
    is_correct  TINYINT(1) NOT NULL DEFAULT 0,
    answered_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_answer (attempt_id, question_id),
    CONSTRAINT fk_answers_attempt  FOREIGN KEY (attempt_id)  REFERENCES quiz_attempts(id)  ON DELETE CASCADE,
    CONSTRAINT fk_answers_question FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE,
    CONSTRAINT fk_answers_option   FOREIGN KEY (option_id)   REFERENCES quiz_options(id)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 15. results : per student per course totals (recalculated by the app
--     whenever an assignment is graded or a quiz is submitted)
-- ---------------------------------------------------------------------
CREATE TABLE results (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id        INT UNSIGNED NOT NULL,
    course_id         INT UNSIGNED NOT NULL,
    assignment_marks  DECIMAL(8,2) NOT NULL DEFAULT 0,
    assignment_total  DECIMAL(8,2) NOT NULL DEFAULT 0,
    quiz_marks        DECIMAL(8,2) NOT NULL DEFAULT 0,
    quiz_total        DECIMAL(8,2) NOT NULL DEFAULT 0,
    percentage        DECIMAL(5,2) NOT NULL DEFAULT 0,
    grade             VARCHAR(3)   NOT NULL DEFAULT 'N/A',
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_result (student_id, course_id),
    KEY idx_results_course (course_id),
    CONSTRAINT fk_results_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_results_course  FOREIGN KEY (course_id)  REFERENCES courses(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 16. announcements : global (course_id NULL) or course-specific
-- ---------------------------------------------------------------------
CREATE TABLE announcements (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    author_id  INT UNSIGNED NULL,
    course_id  INT UNSIGNED NULL,
    title      VARCHAR(150) NOT NULL,
    body       TEXT NOT NULL,
    audience   ENUM('all','students','teachers') NOT NULL DEFAULT 'all',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_announcements_course (course_id),
    KEY idx_announcements_created (created_at),
    CONSTRAINT fk_announcements_author FOREIGN KEY (author_id) REFERENCES users(id)   ON DELETE SET NULL,
    CONSTRAINT fk_announcements_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 17. notifications : per-user alerts loaded with AJAX
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    message    VARCHAR(255) NOT NULL,
    link       VARCHAR(255) NULL,
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notifications_user (user_id, is_read),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 18. activity_logs : system activity shown to the admin
-- ---------------------------------------------------------------------
CREATE TABLE activity_logs (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NULL,
    action     VARCHAR(60)  NOT NULL,
    details    VARCHAR(255) NULL,
    ip_address VARCHAR(45)  NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_activity_created (created_at),
    KEY idx_activity_user (user_id),
    CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
--  SAMPLE DATA
-- =====================================================================

-- Passwords: Admin@123 / Teacher@123 / Student@123 (bcrypt hashes)
INSERT INTO users (id, name, email, password_hash, role, status, phone) VALUES
(1, 'System Administrator', 'admin@lms.edu',    '$2y$10$tM3s0Xb.m7RW8bmLtz0g0uLTW.sTe1yCNl7fiusSEM/hcrQepwbzu', 'admin',   'active',  '+1 555 0100'),
(2, 'Dr. Sarah Ahmed',      'teacher@lms.edu',  '$2y$10$9Z3OfMcib8gaXvZ114vt/e5C6Msgdo/578NkxprY7YSXD2l.WBj9y', 'teacher', 'active',  '+1 555 0101'),
(3, 'Prof. Michael Chen',   'mchen@lms.edu',    '$2y$10$9Z3OfMcib8gaXvZ114vt/e5C6Msgdo/578NkxprY7YSXD2l.WBj9y', 'teacher', 'active',  '+1 555 0102'),
(4, 'James Wilson',         'jwilson@lms.edu',  '$2y$10$9Z3OfMcib8gaXvZ114vt/e5C6Msgdo/578NkxprY7YSXD2l.WBj9y', 'teacher', 'pending', NULL),
(5, 'Alex Johnson',         'student@lms.edu',  '$2y$10$ojNNozTU9vYzsRD2//JqZeJzM7hKSxcd9fdk8dXiioFeUmqFTl16W', 'student', 'active',  '+1 555 0200'),
(6, 'Nadia Islam',          'nadia@lms.edu',    '$2y$10$ojNNozTU9vYzsRD2//JqZeJzM7hKSxcd9fdk8dXiioFeUmqFTl16W', 'student', 'active',  NULL),
(7, 'Daniel Smith',         'daniel@lms.edu',   '$2y$10$ojNNozTU9vYzsRD2//JqZeJzM7hKSxcd9fdk8dXiioFeUmqFTl16W', 'student', 'active',  NULL);

INSERT INTO teachers (id, user_id, employee_no, department, designation, qualification) VALUES
(1, 2, 'EMP-1001', 'Computer Science & Engineering', 'Associate Professor', 'PhD in Computer Science'),
(2, 3, 'EMP-1002', 'Computer Science & Engineering', 'Professor', 'PhD in Applied Mathematics'),
(3, 4, 'EMP-1003', 'Computer Science & Engineering', 'Lecturer', 'MSc in Software Engineering');

INSERT INTO students (id, user_id, student_no, department, program, semester) VALUES
(1, 5, 'STU-2023-001', 'Computer Science & Engineering', 'BSc in CSE', 5),
(2, 6, 'STU-2023-002', 'Computer Science & Engineering', 'BSc in CSE', 5),
(3, 7, 'STU-2023-003', 'Computer Science & Engineering', 'BSc in CSE', 3);

INSERT INTO categories (id, name) VALUES
(1, 'Programming'), (2, 'Web Development'), (3, 'Databases'),
(4, 'Mathematics'), (5, 'Networking'), (6, 'Data Science');

INSERT INTO courses (id, code, title, description, category_id, teacher_id, credit_hours, capacity, requires_approval, status) VALUES
(1, 'CSE-310', 'Web Technologies', 'Build modern, responsive and secure web applications with HTML5, CSS3, JavaScript, PHP and MySQL. Covers the HTTP protocol, DOM manipulation, AJAX, XML/JSON, sessions and MVC architecture.', 2, 1, 3.0, 60, 0, 'published'),
(2, 'CSE-220', 'Database Management Systems', 'Relational model, ER modelling, normalisation, SQL, indexing, transactions and query optimisation with hands-on MySQL labs.', 3, 1, 3.0, 50, 1, 'published'),
(3, 'CSE-110', 'Introduction to Programming', 'A first course in programming using Python: variables, control flow, functions, lists, dictionaries, files and basic problem solving.', 1, 2, 3.0, 80, 0, 'published'),
(4, 'MAT-201', 'Discrete Mathematics', 'Logic, sets, relations, functions, combinatorics, graph theory and proof techniques for computer scientists.', 4, 2, 3.0, 70, 1, 'published'),
(5, 'CSE-330', 'Computer Networks', 'OSI and TCP/IP models, routing, switching, transport protocols, network security fundamentals and socket programming.', 5, 2, 3.0, 60, 0, 'published'),
(6, 'CSE-410', 'Machine Learning Fundamentals', 'Supervised and unsupervised learning, model evaluation, regression, classification, clustering and an introduction to neural networks.', 6, 1, 3.0, 40, 0, 'draft');

INSERT INTO enrollments (student_id, course_id, status, decided_at) VALUES
(1, 1, 'approved', NOW()),
(1, 3, 'approved', NOW()),
(1, 2, 'pending',  NULL),
(2, 1, 'approved', NOW()),
(2, 2, 'approved', NOW()),
(3, 1, 'approved', NOW()),
(3, 4, 'pending',  NULL);

INSERT INTO course_materials (id, course_id, uploaded_by, title, description, original_name, stored_name, mime_type, file_size) VALUES
(1, 1, 2, 'Lecture 01 - Introduction to the Web', 'Slides for the first lecture: how the web works, HTTP and the client-server model.', 'Lecture-01-Introduction.pdf', 'seed_material_1.pdf', 'application/pdf', 611);

INSERT INTO assignments (id, course_id, created_by, title, description, due_date, max_marks, allow_late) VALUES
(1, 1, 2, 'Responsive Portfolio Page', 'Build a single-page personal portfolio using semantic HTML5 and CSS3 (Flexbox or Grid). The page must be responsive on mobile, tablet and desktop. Submit a ZIP or PDF report with screenshots.', DATE_ADD(NOW(), INTERVAL 7 DAY), 20, 0),
(2, 1, 2, 'PHP Form Handling', 'Create a registration form with server-side validation in PHP. Use prepared statements to store the data in MySQL. Submit your source code as a PDF or ZIP.', DATE_SUB(NOW(), INTERVAL 3 DAY), 10, 1),
(3, 3, 3, 'Python Basics Exercises', 'Solve the 10 exercises in the worksheet (loops, conditionals, functions). Submit one PDF with your code and outputs.', DATE_ADD(NOW(), INTERVAL 10 DAY), 15, 0);

INSERT INTO assignment_submissions (assignment_id, student_id, original_name, stored_name, file_size, comments, submitted_at, is_late, marks, feedback, graded_by, graded_at) VALUES
(2, 2, 'php-form-nadia.pdf', 'seed_submission_1.pdf', 606, 'Please find my solution attached.', DATE_SUB(NOW(), INTERVAL 4 DAY), 0, 8.00, 'Good use of prepared statements. Add CSRF protection next time.', 2, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 1, 'php-form-alex.pdf',  'seed_submission_2.pdf', 607, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY), 1, NULL, NULL, NULL, NULL);

INSERT INTO quizzes (id, course_id, created_by, title, description, duration_minutes, max_attempts, is_published) VALUES
(1, 1, 2, 'HTML & CSS Fundamentals', 'Five multiple-choice questions on HTML5 semantics and CSS layout. You have 10 minutes and one attempt.', 10, 1, 1),
(2, 3, 3, 'Python Basics Quiz', 'Quick check on Python syntax and data types.', 5, 2, 1);

INSERT INTO quiz_questions (id, quiz_id, question_text, marks, position) VALUES
(1, 1, 'Which HTML5 element represents self-contained content such as a blog post?', 2, 1),
(2, 1, 'Which CSS property is used to create a flex container?', 2, 2),
(3, 1, 'What does the "C" in CSS stand for?', 2, 3),
(4, 1, 'Which attribute makes an input field mandatory in HTML5?', 2, 4),
(5, 1, 'Which unit is relative to the font-size of the root element?', 2, 5),
(6, 2, 'Which keyword defines a function in Python?', 1, 1),
(7, 2, 'What is the output of len([1, 2, 3])?', 1, 2),
(8, 2, 'Which data type is immutable?', 1, 3);

INSERT INTO quiz_options (id, question_id, option_text, is_correct, position) VALUES
(1, 1, '<section>', 0, 1), (2, 1, '<article>', 1, 2), (3, 1, '<div>', 0, 3), (4, 1, '<aside>', 0, 4),
(5, 2, 'display: flex', 1, 1), (6, 2, 'position: flex', 0, 2), (7, 2, 'float: flex', 0, 3), (8, 2, 'layout: flex', 0, 4),
(9, 3, 'Cascading', 1, 1), (10, 3, 'Computer', 0, 2), (11, 3, 'Creative', 0, 3), (12, 3, 'Colorful', 0, 4),
(13, 4, 'validate', 0, 1), (14, 4, 'required', 1, 2), (15, 4, 'mandatory', 0, 3), (16, 4, 'needed', 0, 4),
(17, 5, 'em', 0, 1), (18, 5, 'px', 0, 2), (19, 5, 'rem', 1, 3), (20, 5, 'vh', 0, 4),
(21, 6, 'func', 0, 1), (22, 6, 'def', 1, 2), (23, 6, 'function', 0, 3),
(24, 7, '2', 0, 1), (25, 7, '3', 1, 2), (26, 7, '4', 0, 3),
(27, 8, 'list', 0, 1), (28, 8, 'dict', 0, 2), (29, 8, 'tuple', 1, 3);

INSERT INTO quiz_attempts (id, quiz_id, student_id, attempt_no, status, started_at, submitted_at, score, total_marks) VALUES
(1, 1, 2, 1, 'submitted', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(DATE_SUB(NOW(), INTERVAL 1 DAY), INTERVAL 6 MINUTE), 8.00, 10.00);

INSERT INTO quiz_answers (attempt_id, question_id, option_id, is_correct) VALUES
(1, 1, 2, 1), (1, 2, 5, 1), (1, 3, 9, 1), (1, 4, 13, 0), (1, 5, 19, 1);

INSERT INTO results (student_id, course_id, assignment_marks, assignment_total, quiz_marks, quiz_total, percentage, grade) VALUES
(2, 1, 8.00, 10.00, 8.00, 10.00, 80.00, 'A+');

INSERT INTO announcements (author_id, course_id, title, body, audience, created_at) VALUES
(1, NULL, 'Welcome to the new semester', 'Classes start next Monday. Please complete your course registration from the Course Catalog and check your timetable. Contact the admin office for any account issues.', 'all', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, NULL, 'Faculty meeting on curriculum review', 'All teachers are requested to attend the curriculum review meeting in the Conference Hall on Thursday at 3:00 PM.', 'teachers', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 1, 'Lab session moved to Room 402', 'This week''s Web Technologies lab will take place in Room 402 instead of the usual lab. Bring your laptops.', 'students', NOW());

INSERT INTO notifications (user_id, message, link, is_read) VALUES
(5, 'New assignment "Responsive Portfolio Page" in CSE-310', 'index.php?r=assignment/view&id=1', 0),
(5, 'New announcement in CSE-310: Lab session moved to Room 402', 'index.php?r=announcement/index', 0),
(6, 'Your submission for "PHP Form Handling" was graded: 8/10', 'index.php?r=assignment/view&id=2', 0),
(2, 'Alex Johnson submitted "PHP Form Handling"', 'index.php?r=assignment/view&id=2', 0),
(1, 'New teacher registration awaiting approval: James Wilson', 'index.php?r=admin/teachers', 0);

INSERT INTO activity_logs (user_id, action, details, ip_address, created_at) VALUES
(1, 'login', 'Admin signed in', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(2, 'course.create', 'Created course CSE-310 Web Technologies', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(4, 'register', 'New teacher registration: jwilson@lms.edu', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(6, 'quiz.submit', 'Submitted quiz "HTML & CSS Fundamentals" (8/10)', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 30 MINUTE));
