<?php
/** POST id, decision=approved|rejected|pending, reason: admin moderates a listing. */
require_once __DIR__ . '/../config/bootstrap.php';
try {
    (new AdminController())->apiApproval();
} catch (Throwable $e) {
    json_error(APP_DEBUG ? $e->getMessage() : 'Could not update the listing.', 500);
}
