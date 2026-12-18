<?php
class OrderModel extends BaseModel
{
    public const STATUSES = ['Pending', 'Confirmed', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
    public const PAYMENT_METHODS = ['cod' => 'Cash on Delivery', 'campus_pickup' => 'Pay at Campus Meetup'];

    /** Which statuses each role may move an order to, from its current status. */
    public static function allowedNext(string $current, string $role): array
    {
        if (in_array($current, ['Delivered', 'Cancelled'], true)) {
            return [];
        }
        if ($role === 'admin') {
            return array_values(array_diff(self::STATUSES, [$current]));
        }
        if ($role === 'buyer') {
            return $current === 'Pending' ? ['Cancelled'] : [];
        }
        $flow = [
            'Pending'    => ['Confirmed', 'Cancelled'],
            'Confirmed'  => ['Processing', 'Cancelled'],
            'Processing' => ['Shipped', 'Cancelled'],
            'Shipped'    => ['Delivered'],
        ];
        return $flow[$current] ?? [];
    }

    private function generateOrderNumber(): string
    {
        $check = $this->db->prepare('SELECT COUNT(*) FROM orders WHERE order_number = ?');
        do {
            $number = 'SBM-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $check->execute([$number]);
        } while ((int)$check->fetchColumn() > 0);
        return $number;
    }

    /**
     * Create orders from the buyer's cart inside ONE database transaction.
     * Prices and stock are read (and locked) from the database; nothing from the browser is trusted.
     * A cart with items from several sellers becomes one order per seller.
     *
     * @return array list of ['id' => .., 'order_number' => .., 'seller_id' => .., 'total' => ..]
     * @throws RuntimeException with a user-friendly message on validation problems
     */
    public function placeFromCart(int $buyerId, array $shipping): array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT ci.product_id, ci.quantity, p.name, p.price, p.stock, p.is_available, p.approval_status, p.seller_id, u.status AS seller_status
                 FROM carts c
                 JOIN cart_items ci ON ci.cart_id = c.id
                 JOIN products p ON p.id = ci.product_id
                 JOIN users u ON u.id = p.seller_id
                 WHERE c.user_id = ?
                 ORDER BY p.id
                 FOR UPDATE"
            );
            $stmt->execute([$buyerId]);
            $lines = $stmt->fetchAll();
            if (!$lines) {
                throw new RuntimeException('Your cart is empty.');
            }

            $bySeller = [];
            foreach ($lines as $l) {
                if (!CartModel::isPurchasable($l)) {
                    throw new RuntimeException('"' . $l['name'] . '" is no longer available. Please remove it from your cart.');
                }
                if ((int)$l['quantity'] > (int)$l['stock']) {
                    throw new RuntimeException('Only ' . (int)$l['stock'] . ' of "' . $l['name'] . '" left in stock. Please update your cart.');
                }
                if ((int)$l['seller_id'] === $buyerId) {
                    throw new RuntimeException('You cannot buy your own product "' . $l['name'] . '".');
                }
                $bySeller[(int)$l['seller_id']][] = $l;
            }

            $insOrder = $this->db->prepare(
                "INSERT INTO orders (order_number, buyer_id, seller_id, total_amount, payment_method, payment_status, status, shipping_name, shipping_phone, shipping_address, notes)
                 VALUES (?, ?, ?, ?, ?, 'unpaid', 'Pending', ?, ?, ?, ?)"
            );
            $insItem = $this->db->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $decStock = $this->db->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
            $history = $this->db->prepare("INSERT INTO order_status_history (order_id, status, changed_by, note) VALUES (?, 'Pending', ?, 'Order placed')");

            $created = [];
            foreach ($bySeller as $sellerId => $items) {
                $total = 0.0;
                foreach ($items as $it) {
                    $total += round((float)$it['price'] * (int)$it['quantity'], 2);
                }
                $number = $this->generateOrderNumber();
                $insOrder->execute([
                    $number, $buyerId, $sellerId, round($total, 2), $shipping['payment_method'],
                    $shipping['name'], $shipping['phone'], $shipping['address'], $shipping['notes'] ?: null,
                ]);
                $orderId = (int)$this->db->lastInsertId();
                foreach ($items as $it) {
                    $sub = round((float)$it['price'] * (int)$it['quantity'], 2);
                    $insItem->execute([$orderId, $it['product_id'], $it['name'], $it['price'], $it['quantity'], $sub]);
                    $decStock->execute([$it['quantity'], $it['product_id'], $it['quantity']]);
                    if ($decStock->rowCount() !== 1) {
                        throw new RuntimeException('Stock changed for "' . $it['name'] . '". Please try again.');
                    }
                }
                $history->execute([$orderId, $buyerId]);
                $created[] = ['id' => $orderId, 'order_number' => $number, 'seller_id' => $sellerId, 'total' => round($total, 2)];
            }

            (new CartModel())->clear($buyerId);
            $this->db->commit();
            return $created;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** Full order with buyer and seller details. */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*, b.full_name AS buyer_name, b.email AS buyer_email, b.phone AS buyer_phone, b.university AS buyer_university,
                    s.full_name AS seller_name, s.email AS seller_email, s.phone AS seller_phone
             FROM orders o JOIN users b ON b.id = o.buyer_id JOIN users s ON s.id = o.seller_id
             WHERE o.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** True if the user may see this order (ownership check). */
    public static function canView(array $order, int $userId, string $role): bool
    {
        return $role === 'admin' || (int)$order['buyer_id'] === $userId || (int)$order['seller_id'] === $userId;
    }

    public function items(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT oi.*, r.id AS review_id, r.rating AS review_rating,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = oi.product_id ORDER BY pi.sort_order, pi.id LIMIT 1) AS image
             FROM order_items oi LEFT JOIN reviews r ON r.order_item_id = oi.id
             WHERE oi.order_id = ? ORDER BY oi.id'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public function history(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT h.*, u.full_name AS changed_by_name, u.role AS changed_by_role
             FROM order_status_history h LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.order_id = ? ORDER BY h.created_at, h.id'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    private function listQuery(string $where, array $params, string $status = '', string $search = ''): array
    {
        if (in_array($status, self::STATUSES, true)) {
            $where .= ' AND o.status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $where .= ' AND (o.order_number LIKE ? OR b.full_name LIKE ? OR s.full_name LIKE ?)';
            array_push($params, "%$search%", "%$search%", "%$search%");
        }
        $stmt = $this->db->prepare(
            "SELECT o.*, b.full_name AS buyer_name, s.full_name AS seller_name,
                    (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count,
                    (SELECT GROUP_CONCAT(oi.product_name SEPARATOR ', ') FROM order_items oi WHERE oi.order_id = o.id) AS product_names
             FROM orders o JOIN users b ON b.id = o.buyer_id JOIN users s ON s.id = o.seller_id
             WHERE $where ORDER BY o.created_at DESC, o.id DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function forBuyer(int $buyerId, string $status = ''): array
    {
        return $this->listQuery('o.buyer_id = ?', [$buyerId], $status);
    }

    public function forSeller(int $sellerId, string $status = '', string $search = ''): array
    {
        return $this->listQuery('o.seller_id = ?', [$sellerId], $status, $search);
    }

    public function all(string $status = '', string $search = ''): array
    {
        return $this->listQuery('1=1', [], $status, $search);
    }

    /**
     * Change the status of an order, with role rules, restock on cancel and history.
     * @throws RuntimeException when the change is not allowed
     */
    public function updateStatus(int $orderId, string $newStatus, int $actorId, string $role, string $note = ''): array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();
            if (!$order || !self::canView($order, $actorId, $role)) {
                throw new RuntimeException('Order not found.');
            }
            if ($role === 'seller' && (int)$order['seller_id'] !== $actorId) {
                throw new RuntimeException('Order not found.');
            }
            if ($role === 'buyer' && (int)$order['buyer_id'] !== $actorId) {
                throw new RuntimeException('Order not found.');
            }
            if (!in_array($newStatus, self::allowedNext($order['status'], $role), true)) {
                throw new RuntimeException("You cannot change this order from {$order['status']} to $newStatus.");
            }

            if ($newStatus === 'Cancelled') {
                // Put the items back in stock
                $this->db->prepare(
                    'UPDATE products p JOIN order_items oi ON oi.product_id = p.id SET p.stock = p.stock + oi.quantity WHERE oi.order_id = ?'
                )->execute([$orderId]);
            }
            $payment = $newStatus === 'Delivered' ? 'paid' : $order['payment_status'];
            $this->db->prepare('UPDATE orders SET status = ?, payment_status = ? WHERE id = ?')->execute([$newStatus, $payment, $orderId]);
            $this->db->prepare('INSERT INTO order_status_history (order_id, status, changed_by, note) VALUES (?, ?, ?, ?)')
                ->execute([$orderId, $newStatus, $actorId, $note !== '' ? mb_substr($note, 0, 255) : null]);
            $this->db->commit();
            $order['old_status'] = $order['status'];
            $order['status'] = $newStatus;
            return $order;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // ---------------- Statistics & reports ----------------

    public function stats(?int $sellerId = null, ?int $buyerId = null): array
    {
        $where = '1=1';
        $params = [];
        if ($sellerId) { $where = 'seller_id = ?'; $params[] = $sellerId; }
        if ($buyerId)  { $where = 'buyer_id = ?';  $params[] = $buyerId; }
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) total,
                    SUM(status = 'Pending') pending,
                    SUM(status IN ('Confirmed','Processing','Shipped')) active,
                    SUM(status = 'Delivered') delivered,
                    SUM(status = 'Cancelled') cancelled,
                    COALESCE(SUM(CASE WHEN status = 'Delivered' THEN total_amount END), 0) revenue,
                    COALESCE(SUM(CASE WHEN status <> 'Cancelled' THEN total_amount END), 0) gross
             FROM orders WHERE $where"
        );
        $stmt->execute($params);
        $r = $stmt->fetch();
        return [
            'total' => (int)$r['total'], 'pending' => (int)$r['pending'], 'active' => (int)$r['active'],
            'delivered' => (int)$r['delivered'], 'cancelled' => (int)$r['cancelled'],
            'revenue' => (float)$r['revenue'], 'gross' => (float)$r['gross'],
        ];
    }

    /** Non-cancelled sales per day for the last $days days (for the dashboard chart). */
    public function salesByDay(int $days = 7, ?int $sellerId = null): array
    {
        $sql = "SELECT DATE(created_at) d, COUNT(*) orders, SUM(total_amount) amount
                FROM orders WHERE status <> 'Cancelled' AND created_at >= CURDATE() - INTERVAL ? DAY"
             . ($sellerId ? ' AND seller_id = ?' : '') . ' GROUP BY DATE(created_at)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($sellerId ? [$days - 1, $sellerId] : [$days - 1]);
        $map = [];
        foreach ($stmt->fetchAll() as $r) {
            $map[$r['d']] = $r;
        }
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i day"));
            $out[] = ['date' => $d, 'label' => date('D', strtotime($d)), 'orders' => (int)($map[$d]['orders'] ?? 0), 'amount' => (float)($map[$d]['amount'] ?? 0)];
        }
        return $out;
    }

    public function salesByCategory(string $from, string $to): array
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(c.name, 'Deleted products') category, SUM(oi.quantity) units, SUM(oi.subtotal) amount
             FROM order_items oi JOIN orders o ON o.id = oi.order_id
             LEFT JOIN products p ON p.id = oi.product_id LEFT JOIN categories c ON c.id = p.category_id
             WHERE o.status <> 'Cancelled' AND DATE(o.created_at) BETWEEN ? AND ?
             GROUP BY category ORDER BY amount DESC"
        );
        $stmt->execute([$from, $to]);
        return $stmt->fetchAll();
    }

    public function topProducts(string $from, string $to, int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            "SELECT oi.product_name, SUM(oi.quantity) units, SUM(oi.subtotal) amount
             FROM order_items oi JOIN orders o ON o.id = oi.order_id
             WHERE o.status <> 'Cancelled' AND DATE(o.created_at) BETWEEN ? AND ?
             GROUP BY oi.product_name ORDER BY units DESC, amount DESC LIMIT $limit"
        );
        $stmt->execute([$from, $to]);
        return $stmt->fetchAll();
    }

    public function topSellers(string $from, string $to, int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.full_name, u.email, COUNT(o.id) orders, SUM(o.total_amount) amount
             FROM orders o JOIN users u ON u.id = o.seller_id
             WHERE o.status <> 'Cancelled' AND DATE(o.created_at) BETWEEN ? AND ?
             GROUP BY u.id ORDER BY amount DESC LIMIT $limit"
        );
        $stmt->execute([$from, $to]);
        return $stmt->fetchAll();
    }

    public function statusBreakdown(string $from, string $to): array
    {
        $stmt = $this->db->prepare('SELECT status, COUNT(*) c, SUM(total_amount) amount FROM orders WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY status');
        $stmt->execute([$from, $to]);
        $out = array_fill_keys(self::STATUSES, ['c' => 0, 'amount' => 0]);
        foreach ($stmt->fetchAll() as $r) {
            $out[$r['status']] = ['c' => (int)$r['c'], 'amount' => (float)$r['amount']];
        }
        return $out;
    }

    /** Buyers of the seller's orders (customer information relevant to orders). */
    public function sellerCustomers(int $sellerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT b.id, b.full_name, b.email, b.phone, b.university, COUNT(o.id) orders, SUM(o.total_amount) spent, MAX(o.created_at) last_order
             FROM orders o JOIN users b ON b.id = o.buyer_id WHERE o.seller_id = ? GROUP BY b.id ORDER BY last_order DESC'
        );
        $stmt->execute([$sellerId]);
        return $stmt->fetchAll();
    }
}
