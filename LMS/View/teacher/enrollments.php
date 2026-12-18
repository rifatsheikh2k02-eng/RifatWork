<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="page-head"><div><h2>Enrollment requests</h2><p class="muted">Approve or reject students who asked to join your courses.</p></div></div>
<?php $route = 'teacher/enrollments'; require BASE_PATH . '/View/courses/enrollment_table.php'; ?>
