<?php
/** GET: dashboard statistics for the logged-in user's role. */
require_once __DIR__ . '/../config/bootstrap.php';
try {
    ajax_guard([], false);
    $stats = match (user_role()) {
        'admin'  => (new AdminController())->apiStats(),
        'seller' => (new SellerController())->apiStats(),
        default  => (new BuyerController())->apiStats(),
    };
    json_response(['success' => true, 'role' => user_role(), 'stats' => $stats, 'updated' => date('H:i:s')]);
} catch (Throwable $e) {
    json_error(APP_DEBUG ? $e->getMessage() : 'Could not load statistics.', 500);
}
