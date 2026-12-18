<?php
/** POST product_id, available=1|0: seller shows/hides one of their own listings. */
require_once __DIR__ . '/../config/bootstrap.php';
try {
    (new SellerController())->apiAvailability();
} catch (Throwable $e) {
    json_error(APP_DEBUG ? $e->getMessage() : 'Could not update the product.', 500);
}
