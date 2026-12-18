<?php
class OrderController
{
    private OrderModel $orders;

    public function __construct()
    {
        $this->orders = new OrderModel();
    }

    public function checkout(): void
    {
        require_role('buyer');
        $cartModel = new CartModel();
        $cart = $cartModel->summary(user_id());
        if (!$cart['items']) {
            flash('info', 'Your cart is empty. Add some products first.');
            redirect('products');
        }
        if (!is_post()) {
            view('cart/checkout', ['title' => 'Checkout', 'cart' => $cart, 'user' => current_user()]);
            return;
        }
        verify_csrf();
        $data = [
            'name'    => input('name'),
            'phone'   => input('phone'),
            'address' => input('address'),
            'notes'   => input('notes'),
            'payment_method' => input('payment_method'),
        ];
        $v = new Validator($data);
        $v->required('name', 'Full name')->length('name', 'Full name', 3, 100)
          ->required('phone', 'Phone')->phone('phone')
          ->required('address', 'Delivery address')->length('address', 'Delivery address', 5, 255)
          ->length('notes', 'Notes', 0, 255)
          ->in('payment_method', array_keys(OrderModel::PAYMENT_METHODS), 'Choose a payment method.');
        if ($v->fails()) {
            keep_old($data);
            $v->flashErrors();
            redirect('checkout');
        }
        if ($cart['has_problems']) {
            flash('error', 'Some items in your cart are unavailable or exceed the stock. Please review your cart.');
            redirect('cart');
        }

        try {
            $created = $this->orders->placeFromCart(user_id(), $data);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('cart');
        }

        $buyer = current_user();
        foreach ($created as $o) {
            notify($o['seller_id'], 'order', "New order {$o['order_number']} received from {$buyer['full_name']} (" . money($o['total']) . ').', 'index.php?page=seller-order&id=' . $o['id']);
            log_activity('order_placed', "Order {$o['order_number']} placed by {$buyer['full_name']} for " . money($o['total']));
        }
        notify(user_id(), 'order', 'Your order was placed successfully (' . implode(', ', array_column($created, 'order_number')) . ').', 'index.php?page=orders');
        $_SESSION['last_orders'] = array_column($created, 'id');
        redirect('order-success');
    }

    public function success(): void
    {
        require_role('buyer');
        $ids = $_SESSION['last_orders'] ?? [];
        $orders = [];
        foreach ($ids as $id) {
            $o = $this->orders->find((int)$id);
            if ($o && (int)$o['buyer_id'] === user_id()) {
                $o['items'] = $this->orders->items((int)$id);
                $orders[] = $o;
            }
        }
        if (!$orders) {
            redirect('orders');
        }
        view('orders/success', ['title' => 'Order placed', 'orders' => $orders], 'main');
    }

    /** Buyer order history. */
    public function history(): void
    {
        require_role('buyer');
        $status = input('status');
        view('orders/index', [
            'title'  => 'My orders',
            'orders' => $this->orders->forBuyer(user_id(), $status),
            'status' => $status,
            'stats'  => $this->orders->stats(null, user_id()),
        ], 'dashboard');
    }

    /** Order details + tracking for buyer, seller (owner) or admin. */
    public function show(): void
    {
        require_role('buyer', 'seller', 'admin');
        $order = $this->orders->find(input_int('id'));
        if (!$order || !OrderModel::canView($order, user_id(), user_role())) {
            http_response_code(404);
            view('errors/404', ['title' => 'Order not found']);
            return;
        }
        // A seller who is also... sellers only see orders they sold; buyers only their purchases.
        $role = user_role();
        view('orders/show', [
            'title'   => 'Order ' . $order['order_number'],
            'order'   => $order,
            'items'   => $this->orders->items((int)$order['id']),
            'history' => $this->orders->history((int)$order['id']),
            'next'    => OrderModel::allowedNext($order['status'], $role),
            'role'    => $role,
        ], 'dashboard');
    }

    /** Shared by the AJAX endpoint and the form fallback. */
    private function changeStatus(int $orderId, string $status, string $note): array
    {
        try {
            $order = $this->orders->updateStatus($orderId, $status, user_id(), user_role(), $note);
        } catch (RuntimeException $e) {
            return [false, $e->getMessage(), null];
        }
        $label = $status === 'Cancelled' && user_role() === 'buyer' ? 'was cancelled by the buyer' : "is now $status";
        $msg = "Order {$order['order_number']} $label." . ($note !== '' ? " Note: $note" : '');
        if (user_role() !== 'buyer') {
            notify((int)$order['buyer_id'], 'order', $msg, 'index.php?page=order&id=' . $orderId);
        }
        if (user_role() !== 'seller') {
            notify((int)$order['seller_id'], 'order', $msg, 'index.php?page=seller-order&id=' . $orderId);
        }
        log_activity('order_status', "Order {$order['order_number']}: {$order['old_status']} → $status");
        return [true, "Order status changed to $status.", $order];
    }

    /** Form fallback: POST page=order-status */
    public function updateStatus(): void
    {
        require_role('buyer', 'seller', 'admin');
        verify_csrf();
        [$ok, $msg] = $this->changeStatus(input_int('order_id'), input('status'), mb_substr(input('note'), 0, 255));
        flash($ok ? 'success' : 'error', $msg);
        redirect_back('home');
    }

    /** AJAX: ajax/order_status.php */
    public function apiStatus(): void
    {
        ajax_guard(['buyer', 'seller', 'admin']);
        if (!is_post()) {
            json_error('Use POST.', 405);
        }
        [$ok, $msg, $order] = $this->changeStatus(input_int('order_id'), input('status'), mb_substr(input('note'), 0, 255));
        if (!$ok) {
            json_error($msg, 422);
        }
        json_response([
            'success' => true,
            'message' => $msg,
            'status'  => $order['status'],
            'status_class' => status_class($order['status']),
            'next'    => OrderModel::allowedNext($order['status'], user_role()),
        ]);
    }
}
