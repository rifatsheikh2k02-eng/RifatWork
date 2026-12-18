<?php
/**
 * Database-backed shopping cart. Prices are never stored in the cart:
 * they are always read from the products table.
 */
class CartModel extends BaseModel
{
    public function cartId(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT id FROM carts WHERE user_id = ?');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        if ($id) {
            return (int)$id;
        }
        $this->db->prepare('INSERT IGNORE INTO carts (user_id) VALUES (?)')->execute([$userId]);
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    /** Cart lines joined with live product data. */
    public function items(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT ci.id AS item_id, ci.quantity, p.id AS product_id, p.name, p.price, p.stock, p.is_available,
                    p.approval_status, p.item_condition, p.seller_id, u.full_name AS seller_name, u.status AS seller_status,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order, pi.id LIMIT 1) AS image
             FROM carts c
             JOIN cart_items ci ON ci.cart_id = c.id
             JOIN products p ON p.id = ci.product_id
             JOIN users u ON u.id = p.seller_id
             WHERE c.user_id = ?
             ORDER BY ci.added_at DESC"
        );
        $stmt->execute([$userId]);
        $items = $stmt->fetchAll();
        foreach ($items as &$it) {
            $it['purchasable'] = self::isPurchasable($it);
            $it['line_total'] = round((float)$it['price'] * (int)$it['quantity'], 2);
            $it['problem'] = $it['purchasable'] ? ((int)$it['quantity'] > (int)$it['stock'] ? 'Only ' . (int)$it['stock'] . ' left in stock' : '') : 'No longer available';
        }
        return $items;
    }

    public static function isPurchasable(array $p): bool
    {
        return $p['approval_status'] === 'approved' && (int)$p['is_available'] === 1 && (int)$p['stock'] > 0
            && ($p['seller_status'] ?? 'active') === 'active';
    }

    /** Totals of the purchasable lines only. */
    public function summary(int $userId): array
    {
        $items = $this->items($userId);
        $subtotal = 0.0;
        $count = 0;
        foreach ($items as $it) {
            if ($it['purchasable']) {
                $subtotal += $it['line_total'];
            }
            $count += (int)$it['quantity'];
        }
        $delivery = 0.0; // free campus delivery
        return [
            'items' => $items,
            'count' => $count,
            'subtotal' => round($subtotal, 2),
            'delivery' => $delivery,
            'total' => round($subtotal + $delivery, 2),
            'has_problems' => (bool)array_filter($items, fn($i) => $i['problem'] !== ''),
        ];
    }

    public function count(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COALESCE(SUM(ci.quantity),0) FROM carts c JOIN cart_items ci ON ci.cart_id = c.id WHERE c.user_id = ?');
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    public function quantityOf(int $userId, int $productId): int
    {
        $stmt = $this->db->prepare('SELECT ci.quantity FROM carts c JOIN cart_items ci ON ci.cart_id = c.id WHERE c.user_id = ? AND ci.product_id = ?');
        $stmt->execute([$userId, $productId]);
        return (int)$stmt->fetchColumn();
    }

    /** Add (or increase) a product. Caller validates stock first. */
    public function add(int $userId, int $productId, int $qty): void
    {
        $cartId = $this->cartId($userId);
        $stmt = $this->db->prepare(
            'INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)'
        );
        $stmt->execute([$cartId, $productId, $qty]);
    }

    /** Set the quantity of a cart line owned by the user. */
    public function setQuantity(int $userId, int $productId, int $qty): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE cart_items ci JOIN carts c ON c.id = ci.cart_id SET ci.quantity = ? WHERE c.user_id = ? AND ci.product_id = ?'
        );
        $stmt->execute([$qty, $userId, $productId]);
        return $stmt->rowCount() >= 0;
    }

    public function remove(int $userId, int $productId): bool
    {
        $stmt = $this->db->prepare(
            'DELETE ci FROM cart_items ci JOIN carts c ON c.id = ci.cart_id WHERE c.user_id = ? AND ci.product_id = ?'
        );
        $stmt->execute([$userId, $productId]);
        return $stmt->rowCount() > 0;
    }

    public function clear(int $userId): void
    {
        $this->db->prepare('DELETE ci FROM cart_items ci JOIN carts c ON c.id = ci.cart_id WHERE c.user_id = ?')->execute([$userId]);
    }
}
