<?php
class ReviewController
{
    private ReviewModel $reviews;

    public function __construct()
    {
        $this->reviews = new ReviewModel();
    }

    /** Buyer submits a review for a delivered order item. */
    public function store(): void
    {
        require_role('buyer');
        verify_csrf();
        $itemId = input_int('order_item_id');
        $rating = input_int('rating');
        $comment = mb_substr(input('comment'), 0, 1000);

        $item = $this->reviews->reviewableItem($itemId, user_id());
        if (!$item) {
            flash('error', 'You can only review products you bought.');
            redirect('orders');
        }
        if ($item['status'] !== 'Delivered') {
            flash('error', 'You can review this product after the order is delivered.');
            redirect('order', ['id' => $item['order_id']]);
        }
        if ($item['review_id']) {
            flash('warning', 'You already reviewed this purchase.');
            redirect('order', ['id' => $item['order_id']]);
        }
        if (!$item['product_id']) {
            flash('error', 'This product no longer exists, so it cannot be reviewed.');
            redirect('order', ['id' => $item['order_id']]);
        }
        if ($rating < 1 || $rating > 5) {
            flash('error', 'Please choose a rating from 1 to 5 stars.');
            redirect('order', ['id' => $item['order_id']]);
        }
        try {
            $this->reviews->create((int)$item['product_id'], user_id(), $itemId, $rating, $comment);
        } catch (PDOException $e) {
            // The UNIQUE(order_item_id) constraint also blocks duplicates at database level.
            flash('warning', 'You already reviewed this purchase.');
            redirect('order', ['id' => $item['order_id']]);
        }
        $product = (new ProductModel())->find((int)$item['product_id']);
        if ($product) {
            notify((int)$product['seller_id'], 'review', current_user()['full_name'] . " rated \"{$product['name']}\" $rating/5.", 'index.php?page=seller-reviews');
        }
        log_activity('review', "Review ($rating/5) for {$item['product_name']}");
        flash('success', 'Thank you! Your review was posted.');
        redirect('product', ['id' => $item['product_id']]);
    }

    public function adminIndex(): void
    {
        require_role('admin');
        $rating = input_int('rating');
        $search = input('q');
        view('admin/reviews', ['title' => 'Product reviews', 'reviews' => $this->reviews->all($rating, $search), 'rating' => $rating, 'search' => $search], 'dashboard');
    }

    public function adminDelete(): void
    {
        require_role('admin');
        verify_csrf();
        if ($this->reviews->delete(input_int('id'))) {
            log_activity('review_delete', 'Admin removed review #' . input_int('id'));
            flash('success', 'Review removed.');
        } else {
            flash('error', 'Review not found.');
        }
        redirect('admin-reviews');
    }

    public function sellerIndex(): void
    {
        require_role('seller');
        view('seller/reviews', [
            'title'   => 'Product reviews',
            'reviews' => $this->reviews->forSeller(user_id()),
            'average' => $this->reviews->sellerAverage(user_id()),
        ], 'dashboard');
    }
}
