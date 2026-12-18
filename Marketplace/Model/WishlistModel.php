<?php
class WishlistModel extends BaseModel
{
    public function items(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT w.created_at AS saved_at, p.*, c.name AS category_name, u.full_name AS seller_name,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order, pi.id LIMIT 1) AS image
             FROM wishlists w JOIN products p ON p.id = w.product_id
             JOIN categories c ON c.id = p.category_id JOIN users u ON u.id = p.seller_id
             WHERE w.user_id = ? ORDER BY w.created_at DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function productIds(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT product_id FROM wishlists WHERE user_id = ?');
        $stmt->execute([$userId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function has(int $userId, int $productId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM wishlists WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$userId, $productId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function add(int $userId, int $productId): void
    {
        $this->db->prepare('INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (?, ?)')->execute([$userId, $productId]);
    }

    public function remove(int $userId, int $productId): void
    {
        $this->db->prepare('DELETE FROM wishlists WHERE user_id = ? AND product_id = ?')->execute([$userId, $productId]);
    }

    public function count(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM wishlists WHERE user_id = ?');
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }
}
