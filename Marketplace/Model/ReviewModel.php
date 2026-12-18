<?php
class ReviewModel extends BaseModel
{
    public function forProduct(int $productId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, u.full_name AS buyer_name FROM reviews r JOIN users u ON u.id = r.buyer_id
             WHERE r.product_id = ? ORDER BY r.created_at DESC'
        );
        $stmt->execute([$productId]);
        return $stmt->fetchAll();
    }

    /** Rating summary: average, count and how many of each star. */
    public function summary(int $productId): array
    {
        $stmt = $this->db->prepare('SELECT rating, COUNT(*) c FROM reviews WHERE product_id = ? GROUP BY rating');
        $stmt->execute([$productId]);
        $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $sum = $count = 0;
        foreach ($stmt->fetchAll() as $r) {
            $dist[(int)$r['rating']] = (int)$r['c'];
            $sum += (int)$r['rating'] * (int)$r['c'];
            $count += (int)$r['c'];
        }
        return ['average' => $count ? round($sum / $count, 1) : 0, 'count' => $count, 'distribution' => $dist];
    }

    /**
     * The order item a buyer may review: belongs to the buyer, order delivered, not reviewed yet.
     */
    public function reviewableItem(int $orderItemId, int $buyerId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT oi.*, o.buyer_id, o.status, r.id AS review_id
             FROM order_items oi JOIN orders o ON o.id = oi.order_id
             LEFT JOIN reviews r ON r.order_item_id = oi.id
             WHERE oi.id = ? AND o.buyer_id = ?"
        );
        $stmt->execute([$orderItemId, $buyerId]);
        return $stmt->fetch() ?: null;
    }

    public function create(int $productId, int $buyerId, int $orderItemId, int $rating, string $comment): int
    {
        $stmt = $this->db->prepare('INSERT INTO reviews (product_id, buyer_id, order_item_id, rating, comment) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$productId, $buyerId, $orderItemId, $rating, $comment !== '' ? $comment : null]);
        return (int)$this->db->lastInsertId();
    }

    /** Delivered items the buyer has not reviewed yet. */
    public function pendingForBuyer(int $buyerId): array
    {
        $stmt = $this->db->prepare(
            "SELECT oi.id AS order_item_id, oi.product_id, oi.product_name, o.order_number, o.id AS order_id, o.updated_at,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = oi.product_id ORDER BY pi.sort_order, pi.id LIMIT 1) AS image
             FROM order_items oi JOIN orders o ON o.id = oi.order_id
             LEFT JOIN reviews r ON r.order_item_id = oi.id
             WHERE o.buyer_id = ? AND o.status = 'Delivered' AND r.id IS NULL AND oi.product_id IS NOT NULL
             ORDER BY o.updated_at DESC"
        );
        $stmt->execute([$buyerId]);
        return $stmt->fetchAll();
    }

    public function byBuyer(int $buyerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, p.name AS product_name FROM reviews r JOIN products p ON p.id = r.product_id WHERE r.buyer_id = ? ORDER BY r.created_at DESC'
        );
        $stmt->execute([$buyerId]);
        return $stmt->fetchAll();
    }

    public function forSeller(int $sellerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, p.name AS product_name, u.full_name AS buyer_name
             FROM reviews r JOIN products p ON p.id = r.product_id JOIN users u ON u.id = r.buyer_id
             WHERE p.seller_id = ? ORDER BY r.created_at DESC'
        );
        $stmt->execute([$sellerId]);
        return $stmt->fetchAll();
    }

    public function all(int $rating = 0, string $search = ''): array
    {
        $sql = 'SELECT r.*, p.name AS product_name, u.full_name AS buyer_name, s.full_name AS seller_name
                FROM reviews r JOIN products p ON p.id = r.product_id JOIN users u ON u.id = r.buyer_id JOIN users s ON s.id = p.seller_id
                WHERE 1=1';
        $params = [];
        if ($rating >= 1 && $rating <= 5) {
            $sql .= ' AND r.rating = ?';
            $params[] = $rating;
        }
        if ($search !== '') {
            $sql .= ' AND (p.name LIKE ? OR u.full_name LIKE ? OR r.comment LIKE ?)';
            array_push($params, "%$search%", "%$search%", "%$search%");
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY r.created_at DESC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM reviews WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function sellerAverage(int $sellerId): array
    {
        $stmt = $this->db->prepare('SELECT COALESCE(ROUND(AVG(r.rating),1),0) avg, COUNT(*) c FROM reviews r JOIN products p ON p.id = r.product_id WHERE p.seller_id = ?');
        $stmt->execute([$sellerId]);
        $r = $stmt->fetch();
        return ['average' => (float)$r['avg'], 'count' => (int)$r['c']];
    }

    public function count(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM reviews')->fetchColumn();
    }
}
