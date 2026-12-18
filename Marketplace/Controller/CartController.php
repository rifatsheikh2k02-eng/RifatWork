<?php
class CartController
{
    private CartModel $cart;

    public function __construct()
    {
        $this->cart = new CartModel();
    }

    public function index(): void
    {
        require_role('buyer');
        view('cart/index', ['title' => 'Shopping cart', 'cart' => $this->cart->summary(user_id())]);
    }

    /**
     * Shared logic for add / update / remove.
     * Returns [success, message]. Stock and availability are always checked here on the server.
     */
    private function perform(string $action, int $productId, int $qty): array
    {
        $uid = user_id();
        if ($action === 'remove') {
            $this->cart->remove($uid, $productId);
            return [true, 'Item removed from your cart.'];
        }
        $product = (new ProductModel())->find($productId);
        if (!$product) {
            return [false, 'Product not found.'];
        }
        $product['seller_status'] = (new UserModel())->findById((int)$product['seller_id'])['status'] ?? 'suspended';
        if (!CartModel::isPurchasable($product)) {
            return [false, 'Sorry, this product is not available right now.'];
        }
        if ((int)$product['seller_id'] === $uid) {
            return [false, 'You cannot buy your own product.'];
        }
        if ($qty < 1 || $qty > 99) {
            return [false, 'Quantity must be between 1 and 99.'];
        }
        $stock = (int)$product['stock'];
        if ($action === 'add') {
            $already = $this->cart->quantityOf($uid, $productId);
            if ($already + $qty > $stock) {
                return [false, $already ? "You already have $already in your cart. Only $stock available." : "Only $stock available."];
            }
            $this->cart->add($uid, $productId, $qty);
            return [true, '"' . $product['name'] . '" added to your cart.'];
        }
        if ($action === 'update') {
            if (!$this->cart->quantityOf($uid, $productId)) {
                return [false, 'This item is not in your cart.'];
            }
            if ($qty > $stock) {
                return [false, "Only $stock available."];
            }
            $this->cart->setQuantity($uid, $productId, $qty);
            return [true, 'Quantity updated.'];
        }
        return [false, 'Unknown cart action.'];
    }

    /** Normal form fallback (works without JavaScript). */
    public function action(): void
    {
        require_role('buyer');
        verify_csrf();
        [$ok, $msg] = $this->perform(input('action'), input_int('product_id'), input_int('quantity', 1));
        flash($ok ? 'success' : 'error', $msg);
        if (input('buy_now') === '1' && $ok) {
            redirect('checkout');
        }
        input('action') === 'add' ? redirect_back('cart') : redirect('cart');
    }

    /** AJAX endpoint: ajax/cart.php */
    public function api(): void
    {
        if (!is_post()) {
            ajax_guard(['buyer'], false);
            json_response(['success' => true] + $this->summaryJson());
        }
        if (!is_logged_in()) {
            json_error('Please log in as a buyer to use the cart.', 401, ['redirect' => url('login')]);
        }
        ajax_guard(['buyer']);
        [$ok, $msg] = $this->perform(input('action'), input_int('product_id'), input_int('quantity', 1));
        json_response(['success' => $ok, 'message' => $msg] + $this->summaryJson(), $ok ? 200 : 422);
    }

    private function summaryJson(): array
    {
        $s = $this->cart->summary(user_id());
        return [
            'count'    => $s['count'],
            'subtotal' => money($s['subtotal']),
            'delivery' => $s['delivery'] > 0 ? money($s['delivery']) : 'Free',
            'total'    => money($s['total']),
            'has_problems' => $s['has_problems'],
            'items'    => array_map(fn($i) => [
                'product_id' => (int)$i['product_id'],
                'quantity'   => (int)$i['quantity'],
                'stock'      => (int)$i['stock'],
                'line_total' => money($i['line_total']),
                'problem'    => $i['problem'],
            ], $s['items']),
        ];
    }
}
