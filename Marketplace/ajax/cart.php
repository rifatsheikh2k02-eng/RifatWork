<?php
/** GET: cart summary. POST action=add|update|remove, product_id, quantity (buyer only, CSRF protected). */
require_once __DIR__ . '/../config/bootstrap.php';
try {
    (new CartController())->api();
} catch (Throwable $e) {
    json_error(APP_DEBUG ? $e->getMessage() : 'Cart request failed.', 500);
}
