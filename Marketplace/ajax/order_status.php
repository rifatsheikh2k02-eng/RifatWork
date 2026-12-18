<?php
/** POST order_id, status, note: change an order status (role rules enforced in OrderModel). */
require_once __DIR__ . '/../config/bootstrap.php';
try {
    (new OrderController())->apiStatus();
} catch (Throwable $e) {
    json_error(APP_DEBUG ? $e->getMessage() : 'Could not update the order.', 500);
}
