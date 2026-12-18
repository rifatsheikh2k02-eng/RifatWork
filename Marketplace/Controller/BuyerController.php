<?php
class BuyerController
{
    public function dashboard(): void
    {
        require_role('buyer');
        $orders = new OrderModel();
        view('buyer/dashboard', [
            'title'    => 'My dashboard',
            'stats'    => $orders->stats(null, user_id()),
            'recent'   => array_slice($orders->forBuyer(user_id()), 0, 5),
            'toReview' => (new ReviewModel())->pendingForBuyer(user_id()),
            'wishlistCount' => (new WishlistModel())->count(user_id()),
            'cartCount' => (new CartModel())->count(user_id()),
            'suggested' => (new ProductModel())->latest(4),
        ], 'dashboard');
    }

    public function wishlist(): void
    {
        require_role('buyer');
        view('buyer/wishlist', ['title' => 'My wishlist', 'items' => (new WishlistModel())->items(user_id())], 'dashboard');
    }

    public function reviews(): void
    {
        require_role('buyer');
        $r = new ReviewModel();
        view('buyer/reviews', ['title' => 'My reviews', 'pending' => $r->pendingForBuyer(user_id()), 'mine' => $r->byBuyer(user_id())], 'dashboard');
    }

    private function toggle(int $productId, ?string $force = null): array
    {
        $w = new WishlistModel();
        $product = (new ProductModel())->find($productId);
        if (!$product) {
            return [false, 'Product not found.', false];
        }
        $has = $w->has(user_id(), $productId);
        if ($force === 'remove' || ($force === null && $has)) {
            $w->remove(user_id(), $productId);
            return [true, 'Removed from your wishlist.', false];
        }
        $w->add(user_id(), $productId);
        return [true, 'Saved to your wishlist.', true];
    }

    /** Form fallback */
    public function wishlistAction(): void
    {
        require_role('buyer');
        verify_csrf();
        [$ok, $msg] = $this->toggle(input_int('product_id'), in_array(input('action'), ['add', 'remove'], true) ? input('action') : null);
        flash($ok ? 'success' : 'error', $msg);
        redirect_back('wishlist');
    }

    /** AJAX: ajax/wishlist.php */
    public function apiWishlist(): void
    {
        if (!is_logged_in()) {
            json_error('Log in as a buyer to save products.', 401, ['redirect' => url('login')]);
        }
        ajax_guard(['buyer']);
        if (!is_post()) {
            json_error('Use POST.', 405);
        }
        [$ok, $msg, $saved] = $this->toggle(input_int('product_id'), in_array(input('action'), ['add', 'remove'], true) ? input('action') : null);
        json_response(['success' => $ok, 'message' => $msg, 'saved' => $saved, 'count' => (new WishlistModel())->count(user_id())], $ok ? 200 : 404);
    }

    public function apiStats(): array
    {
        $s = (new OrderModel())->stats(null, user_id());
        return [
            'orders'    => $s['total'],
            'active'    => $s['pending'] + $s['active'],
            'delivered' => $s['delivered'],
            'spent'     => money($s['gross']),
            'wishlist'  => (new WishlistModel())->count(user_id()),
            'cart'      => (new CartModel())->count(user_id()),
            'to_review' => count((new ReviewModel())->pendingForBuyer(user_id())),
        ];
    }
}
