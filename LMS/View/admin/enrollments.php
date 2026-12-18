<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="page-head"><div><h2>Enrollment requests</h2><p class="muted">Courses marked “requires approval” send requests here.</p></div></div>
<?php $route = 'admin/enrollments'; require BASE_PATH . '/View/courses/enrollment_table.php'; ?>
