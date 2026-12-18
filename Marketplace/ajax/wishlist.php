<?php
/** POST product_id (+ optional action=add|remove): toggle a product in the buyer's wishlist. */
require_once __DIR__ . '/../config/bootstrap.php';
try {
    (new BuyerController())->apiWishlist();
} catch (Throwable $e) {
    json_error(APP_DEBUG ? $e->getMessage() : 'Wishlist request failed.', 500);
}
