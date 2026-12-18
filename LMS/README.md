# EduSphere LMS: Student Learning Management System

A complete Learning Management System for a Web Technologies course. It is built with **core PHP 8 (MVC style), MySQL/MariaDB, HTML5, CSS3, vanilla JavaScript, AJAX (Fetch API) and XML**. It uses no frameworks.

There are three roles (**Admin, Teacher, Student**). Each role has its own dashboard, and the system covers courses, enrollment with approval, study materials, assignments with grading, timed MCQ quizzes with automatic scoring, results, announcements, notifications, an activity log and an XML academic calendar.

---

## 1. Demo accounts

| Role    | Email             | Password     |
|---------|-------------------|--------------|
| Admin   | admin@lms.edu     | Admin@123    |
| Teacher | teacher@lms.edu   | Teacher@123  |
| Teacher | mchen@lms.edu     | Teacher@123  |
| Student | student@lms.edu   | Student@123  |
| Student | nadia@lms.edu     | Student@123  |
| Student | daniel@lms.edu    | Student@123  |

`jwilson@lms.edu` is a teacher registration that is **waiting for approval**, so you can demonstrate the approval flow. On the sign-in page you can click **Admin / Teacher / Student** to fill in the details.

---

## 2. Installation on Windows with XAMPP (step by step)

### Step 1: Install XAMPP
1. Download XAMPP for Windows from https://www.apachefriends.org (choose a version with **PHP 8.0 or newer**).
2. Run the installer and keep the default folder `C:\xampp`. Make sure **Apache**, **MySQL**, **PHP** and **phpMyAdmin** are ticked.

### Step 2: Start Apache and MySQL
1. Open **XAMPP Control Panel** (Start menu → XAMPP Control Panel).
2. Click **Start** next to **Apache** and next to **MySQL**. Both should turn green.
   *If Apache does not start, another program (often Skype or IIS) is using port 80. Close it, or change Apache's port in XAMPP's Config.*

### Step 3: Copy the project
1. Unzip `LMS.zip`.
2. Copy the **`LMS`** folder into `C:\xampp\htdocs\`, so you get `C:\xampp\htdocs\LMS\index.php`.

### Step 4: Create the database
1. Open http://localhost/phpmyadmin in your browser.
2. Click the **Import** tab at the top.
3. Click **Choose File** and select `C:\xampp\htdocs\LMS\database\lms_database.sql`.
4. Click **Import** (or **Go**) at the bottom of the page.
   The script creates the database **`lms_db`** with all 18 tables and the demo data.
   *(It starts with `DROP DATABASE IF EXISTS lms_db`, so importing it again resets everything to the demo state.)*

### Step 5: Check the configuration (usually nothing to change)
Open `C:\xampp\htdocs\LMS\config\config.php` in Notepad or VS Code:
```php
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default: empty password
define('APP_TIMEZONE', 'Asia/Dhaka');   // change to your time zone
```
* If you set a MySQL root password, put it in `DB_PASS`.
* Set `APP_TIMEZONE` to your own time zone (for example `Europe/London` or `America/New_York`) so that deadlines and quiz timers match your clock.

### Step 6: Open the LMS
Go to **http://localhost/LMS/** and sign in with one of the demo accounts.

### Optional: bigger uploads
The LMS accepts files up to **10 MB**. The XAMPP default (`upload_max_filesize = 40M`) already allows this. If you changed `php.ini`, make sure `upload_max_filesize` and `post_max_size` are at least `12M` and restart Apache.

### Troubleshooting
| Problem | Fix |
|---|---|
| "Cannot connect to the database" | MySQL is not started in XAMPP, or the SQL file was not imported. |
| 404 at `http://localhost/LMS/` | The folder must be exactly `C:\xampp\htdocs\LMS`. |
| "Your form expired…" | You were idle longer than 30 minutes or reopened an old tab. Reload the page. |
| Uploads fail | Make sure the `uploads` folder and its subfolders exist and are writable. |

---

## 3. Features by role

### Admin
* Dashboard with live statistics (refresh through AJAX), an enrollment chart, pending approvals, recent activity, newest accounts and the XML events calendar
* Manage **students** (add, edit, reset password, suspend or activate, delete) and **teachers** (approve or reject registrations, edit, suspend, delete)
* Create, edit and delete **any course**, assign the teacher, upload a cover image
* Approve or reject **enrollment requests**
* Manage all assignments and quizzes, view **all student results** and student-wise details
* Publish **global announcements** for everyone, students only or teachers only
* View the **system activity log** with search and role filter
* Manage **academic events** stored in `events.xml` (add and delete)

### Teacher
* Registration (activated by an admin), then a personal dashboard
* Create and manage own courses, with approval-based or open enrollment
* Upload course **materials** (PDF, DOC/DOCX, PPT/PPTX, XLS/XLSX, TXT, ZIP)
* Create **assignments** with deadlines and optional late submission, see submissions, download files, **grade with feedback**
* Build **MCQ quizzes** (any number of questions, 2–6 options each, marks per question, duration, allowed attempts, open and close time), publish or unpublish, see results and the answer key
* View enrolled students, approve or reject requests, see **course performance** (average, highest, lowest, pass rate)
* Publish course announcements, which notify the enrolled students

### Student
* Registration and login, plus a dashboard with deadlines, quizzes, results, announcements and events
* **Browse and search courses** instantly (AJAX), filter by category, sort, and **enroll without a page reload**
* Access materials and **download** them (enrolled students only)
* View and **submit assignments** (drag and drop upload, replace until graded, late flag)
* **Take timed quizzes**: questions load through AJAX, answers auto-save, a countdown runs, the quiz submits automatically when time is up, and the score shows right away with a full answer review
* View **marks and results** per course (assignment and quiz marks, percentage, grade), with print or save as PDF
* Notifications bell (grades, new assignments, quizzes, announcements, enrollment decisions)

---

## 4. Folder structure

```
LMS/
├── Controller/          # MVC controllers (one per module)
│   ├── BaseController.php        shared models + access checks
│   ├── AuthController.php        login, register, logout, profile
│   ├── AdminController.php       admin dashboard, users, enrollments, activity, XML events
│   ├── StudentController.php     student dashboard, my courses
│   ├── TeacherController.php     teacher dashboard, courses, students, requests
│   ├── CourseController.php      catalog, CRUD, enrollment, materials, downloads
│   ├── AssignmentController.php  CRUD, submit, grade, protected downloads
│   ├── QuizController.php        builder, player API, scoring, results
│   ├── ResultController.php      student / course / admin results
│   └── AnnouncementController.php
├── Model/               # Data access (PDO prepared statements only)
│   ├── db.php                    PDO connection + BaseModel
│   ├── UserModel.php  CourseModel.php  AssignmentModel.php  QuizModel.php  ResultModel.php
│   ├── AnnouncementModel.php     announcements + notifications
│   ├── ActivityModel.php         activity log
│   └── EventModel.php            events.xml (SimpleXML read, DOMDocument write)
├── View/                # HTML templates
│   ├── layouts/  auth/  admin/  teacher/  student/
│   ├── courses/  assignments/  quizzes/  results/  announcements/
├── Design/              # style.css, dashboard.css, responsive.css
├── JS/                  # ajax.js, validation.js, dashboard.js, quiz.js
├── ajax/                # JSON endpoints: courses, enroll, notifications, dashboard, quiz, events
├── config/              # config.php, bootstrap.php (session + autoload), helpers.php
├── database/lms_database.sql
├── uploads/             # assignments/, materials/ (protected), courses/ (public images)
├── index.php            # front controller (router)
├── events.xml           # academic calendar (XML)
└── README.md
```

### How a request works (MVC)
`index.php?r=course/view&id=1` → `index.php` loads `config/bootstrap.php` → router creates `CourseController` → `view()` asks `CourseModel` for data → renders `View/courses/view.php` inside `View/layouts/app.php`.

Only public methods declared on the controller can be called from a URL. Every controller checks login and role in its constructor or action.

---

## 5. Database design (normalised, 18 tables)

| Table | Purpose | Key relationships |
|---|---|---|
| users | login identity, role, status | email UNIQUE |
| students / teachers | role profiles (1:1 with users) | user_id UNIQUE FK → users |
| categories | course categories | name UNIQUE |
| courses | courses | FK category, FK teacher; code UNIQUE |
| enrollments | student ↔ course (M:N) + approval status | UNIQUE (student_id, course_id) |
| course_materials | uploaded files | FK course, FK uploader |
| assignments | assignment + deadline | FK course |
| assignment_submissions | file, timestamp, late flag, marks, feedback | UNIQUE (assignment_id, student_id) |
| quizzes | settings (duration, attempts, window) | FK course |
| quiz_questions / quiz_options | MCQ questions and choices | FK quiz / FK question |
| quiz_attempts | attempt number, start/submit time, score | UNIQUE (quiz, student, attempt_no) |
| quiz_answers | chosen option per question | UNIQUE (attempt_id, question_id) |
| results | per student per course totals and grade | UNIQUE (student_id, course_id) |
| announcements | global (course_id NULL) or course | FK author, FK course |
| notifications | per-user alerts | FK user |
| activity_logs | system activity | FK user |

All tables use InnoDB with foreign keys (`ON DELETE CASCADE / SET NULL`), indexes on the columns used for searching, and `created_at` / `updated_at` timestamps.

**Results** are recalculated automatically whenever an assignment is graded, a quiz is submitted, or an assignment or quiz is deleted. Percentage = (graded assignment marks + best attempt of each quiz) ÷ (marks of the items assessed so far). The grade scale is A+ (80%+), A (75), A- (70), B+ (65), B (60), B- (55), C+ (50), C (45), D (40) and F.

---

## 6. AJAX features (Fetch API, JSON responses)

| Endpoint | Used for |
|---|---|
| `ajax/courses.php` | live course search, category filter, sorting, "my enrollments" |
| `ajax/enroll.php` | enroll / request enrollment without reloading |
| `ajax/notifications.php` | notification bell: unread badge (polled every 60 s), list, mark read |
| `ajax/dashboard.php` | refresh dashboard statistic cards and the admin activity feed |
| `ajax/quiz.php` | load quiz questions (without answers), auto-save answers, submit and score |
| `ajax/events.php` | academic events parsed from `events.xml`, filtered by type |

Every endpoint checks the session and role, checks the CSRF token on POST (`X-CSRF-Token` header), and returns JSON in the form `{ "success": true|false, "message": "...", ... }` with the right HTTP status code. `JS/ajax.js` shows the errors as toast messages.

## 7. XML feature

`events.xml` holds the **academic calendar** (exams, deadlines, holidays, seminars, registration and classes) with attributes and child elements:

```xml
<academicCalendar semester="Spring 2027">
  <event id="6" type="exam">
    <title>Midterm Examinations</title>
    <date>2027-02-15</date> <time>09:00</time>
    <location>Examination Halls 1-4</location>
    <course></course> <audience>all</audience>
    <description>…</description>
  </event>
</academicCalendar>
```

* **PHP reads it** with SimpleXML (`Model/EventModel.php::all()`), then filters by type, audience (students and teachers see only their events) and upcoming date, and sorts by date.
* **PHP writes it** with DOMDocument and a file lock when an admin adds or deletes an event (Admin → Academic events).
* **JavaScript displays it**: the "Academic calendar" card on every dashboard loads `ajax/events.php`, and the type drop-down filter reloads it without refreshing the page.

## 8. Security

* **Passwords**: `password_hash()` / `password_verify()` (bcrypt), automatic rehash, strength rules. No plain-text passwords are stored.
* **SQL injection**: all queries use PDO prepared statements (`EMULATE_PREPARES` off).
* **XSS**: all output goes through `e()` (`htmlspecialchars`). JavaScript escapes data before inserting it into HTML.
* **CSRF**: a per-session token on every POST form and AJAX POST, checked with `hash_equals`.
* **Sessions**: HttpOnly and SameSite=Lax cookie, strict mode, ID regenerated at login, 30-minute inactivity timeout, user-agent binding, and logout only by POST.
* **Brute force**: sign-in locks for 5 minutes after 5 failed attempts.
* **Role-based access control**: on every controller and action, plus ownership checks (a teacher can manage only their own courses).
* **Uploads**: extension whitelist, real MIME check with `finfo`, size limits, and random stored file names. Materials and submissions are served only through `course/download` and `assignment/download` after access checks. `uploads/.htaccess` blocks direct access, and course images allow image files only, with PHP execution disabled.
* `.htaccess` files deny web access to `config/`, `Model/`, `Controller/`, `View/` and `database/`. Security headers are set (X-Frame-Options, nosniff, Referrer-Policy).

## 9. Testing

The project was tested against PHP 8.3 and MariaDB 10.11:
* **361 automated end-to-end checks** (HTTP level) covering registration and validation, login and role redirects, pending and suspended accounts, CSRF rejection, every page for every role, CRUD for users, courses, assignments, quizzes, announcements and events, enrollment (open, approval, capacity, duplicate), uploads (valid, wrong type, disguised PHP, oversize), protected downloads, submission and late rules, grading and results recalculation, the quiz API (no answer leakage, resume, auto-save, scoring, duplicate-attempt prevention, multiple attempts, auto-submit on expiry), notifications, XML parse and write, and logout.
* **Browser tests in Chrome** with no JavaScript errors on any page: client validation, catalog live search and AJAX enroll, the notifications dropdown, stats refresh, the XML events widget, the confirm dialogs, the quiz builder, the full quiz attempt with timer, auto-save and result, and the mobile layout and drawer menu.

## 10. Manual test checklist (for your demonstration)
1. Register a new student → sign in → Browse courses → search "web" → **Enroll** (no page reload).
2. Sign in as **student@lms.edu** → Quizzes → *HTML & CSS Fundamentals* → Start → answer → Submit → see the score → Review answers.
3. Open an assignment → upload a PDF → sign in as **teacher@lms.edu** → open the assignment → enter marks and feedback → the student sees the grade, and Results update.
4. Teacher → Quizzes → Create quiz → add questions → publish → the student gets a notification (bell icon).
5. Admin → Teachers → approve **James Wilson** → he can now sign in.
6. Admin → Academic events → add an event → it appears on every dashboard calendar (read from `events.xml`).
7. Sign out, then open `http://localhost/LMS/index.php?r=admin/dashboard` and you are redirected to sign in.
