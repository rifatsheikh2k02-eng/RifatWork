<?php
class ProductModel extends BaseModel
{
    public const CONDITIONS = ['New', 'Like New', 'Good', 'Used'];
    public const SORTS = [
        'newest'     => 'p.created_at DESC, p.id DESC',
        'price_asc'  => 'p.price ASC, p.id DESC',
        'price_desc' => 'p.price DESC, p.id DESC',
        'popular'    => 'p.views DESC, p.id DESC',
        'rating'     => 'avg_rating DESC, review_count DESC, p.id DESC',
    ];

    /** Columns shared by every product query. */
    private function baseSelect(): string
    {
        return "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                   u.full_name AS seller_name, u.university AS seller_university,
                   (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order, pi.id LIMIT 1) AS image,
                   COALESCE((SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = p.id), 0) AS avg_rating,
                   (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS review_count
                FROM products p
                JOIN categories c ON c.id = p.category_id
                JOIN users u ON u.id = p.seller_id";
    }

    /**
     * Public search used by the product listing page and the AJAX search.
     * Only approved, available products from active sellers in active categories.
     */
    public function search(array $f): array
    {
        $where = ["p.approval_status = 'approved'", 'p.is_available = 1', "u.status = 'active'", "c.status = 'active'"];
        $params = [];

        $q = trim($f['q'] ?? '');
        if ($q !== '') {
            // Every keyword must appear in the name, description or category.
            foreach (array_slice(preg_split('/\s+/', $q), 0, 6) as $word) {
                $where[] = '(p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)';
                array_push($params, "%$word%", "%$word%", "%$word%");
            }
        }
        if (!empty($f['category'])) {
            $where[] = 'p.category_id = ?';
            $params[] = (int)$f['category'];
        }
        if (isset($f['min']) && $f['min'] !== '' && is_numeric($f['min'])) {
            $where[] = 'p.price >= ?';
            $params[] = (float)$f['min'];
        }
        if (isset($f['max']) && $f['max'] !== '' && is_numeric($f['max'])) {
            $where[] = 'p.price <= ?';
            $params[] = (float)$f['max'];
        }
        $conditions = array_values(array_intersect((array)($f['condition'] ?? []), self::CONDITIONS));
        if ($conditions) {
            $where[] = 'p.item_condition IN (' . implode(',', array_fill(0, count($conditions), '?')) . ')';
            $params = array_merge($params, $conditions);
        }
        if (!empty($f['in_stock'])) {
            $where[] = 'p.stock > 0';
        }
        if (!empty($f['exclude'])) {
            $where[] = 'p.id <> ?';
            $params[] = (int)$f['exclude'];
        }

        $whereSql = ' WHERE ' . implode(' AND ', $where);
        $from = ' FROM products p JOIN categories c ON c.id = p.category_id JOIN users u ON u.id = p.seller_id';

        $count = $this->db->prepare('SELECT COUNT(*)' . $from . $whereSql);
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $perPage = max(1, min(48, (int)($f['per_page'] ?? PRODUCTS_PER_PAGE)));
        $pages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($pages, (int)($f['p'] ?? 1)));
        $order = self::SORTS[$f['sort'] ?? 'newest'] ?? self::SORTS['newest'];

        $stmt = $this->db->prepare($this->baseSelect() . $whereSql . " ORDER BY $order LIMIT $perPage OFFSET " . (($page - 1) * $perPage));
        $stmt->execute($params);

        return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage];
    }

    /** Quick suggestions for the live search box. */
    public function suggest(string $q, int $limit = 6): array
    {
        $stmt = $this->db->prepare($this->baseSelect() . "
            WHERE p.approval_status = 'approved' AND p.is_available = 1 AND u.status = 'active' AND c.status = 'active'
              AND (p.name LIKE ? OR c.name LIKE ?)
            ORDER BY p.name LIKE ? DESC, p.created_at DESC LIMIT $limit");
        $stmt->execute(["%$q%", "%$q%", "$q%"]);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare($this->baseSelect() . ' WHERE p.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Product visible to the public (approved, seller active). */
    public function findPublic(int $id): ?array
    {
        $stmt = $this->db->prepare($this->baseSelect() . " WHERE p.id = ? AND p.approval_status = 'approved' AND u.status = 'active'");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Product owned by the given seller (ownership check). */
    public function findForSeller(int $id, int $sellerId): ?array
    {
        $stmt = $this->db->prepare($this->baseSelect() . ' WHERE p.id = ? AND p.seller_id = ?');
        $stmt->execute([$id, $sellerId]);
        return $stmt->fetch() ?: null;
    }

    public function images(int $productId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, id');
        $stmt->execute([$productId]);
        return $stmt->fetchAll();
    }

    public function latest(int $limit = 8): array
    {
        return $this->search(['sort' => 'newest', 'per_page' => $limit])['items'];
    }

    public function popular(int $limit = 4): array
    {
        return $this->search(['sort' => 'popular', 'per_page' => $limit])['items'];
    }

    public function incrementViews(int $id): void
    {
        $this->db->prepare('UPDATE products SET views = views + 1 WHERE id = ?')->execute([$id]);
    }

    // ---------------- Seller CRUD ----------------

    public function forSeller(int $sellerId, string $search = '', string $status = ''): array
    {
        $sql = $this->baseSelect() . ' WHERE p.seller_id = ?';
        $params = [$sellerId];
        if ($search !== '') {
            $sql .= ' AND p.name LIKE ?';
            $params[] = "%$search%";
        }
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $sql .= ' AND p.approval_status = ?';
            $params[] = $status;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY p.created_at DESC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function create(int $sellerId, array $d, array $imagePaths): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO products (seller_id, category_id, name, description, price, item_condition, stock, is_available, approval_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
            );
            $stmt->execute([$sellerId, $d['category_id'], $d['name'], $d['description'], $d['price'], $d['item_condition'], $d['stock'], $d['is_available']]);
            $id = (int)$this->db->lastInsertId();
            $this->addImages($id, $imagePaths);
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Editing sends the listing back to the admin for approval. */
    public function update(int $id, int $sellerId, array $d): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, item_condition = ?, stock = ?, is_available = ?,
                    approval_status = 'pending', rejection_reason = NULL
             WHERE id = ? AND seller_id = ?"
        );
        return $stmt->execute([$d['category_id'], $d['name'], $d['description'], $d['price'], $d['item_condition'], $d['stock'], $d['is_available'], $id, $sellerId]);
    }

    public function addImages(int $productId, array $paths): void
    {
        $stmt = $this->db->prepare('SELECT COALESCE(MAX(sort_order), -1) FROM product_images WHERE product_id = ?');
        $stmt->execute([$productId]);
        $order = (int)$stmt->fetchColumn();
        $ins = $this->db->prepare('INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)');
        foreach ($paths as $path) {
            $ins->execute([$productId, $path, ++$order]);
        }
    }

    public function imageCount(int $productId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM product_images WHERE product_id = ?');
        $stmt->execute([$productId]);
        return (int)$stmt->fetchColumn();
    }

    /** Remove one image of a product owned by the seller; returns the file path or null. */
    public function deleteImage(int $imageId, int $productId): ?string
    {
        $stmt = $this->db->prepare('SELECT image_path FROM product_images WHERE id = ? AND product_id = ?');
        $stmt->execute([$imageId, $productId]);
        $path = $stmt->fetchColumn();
        if (!$path) {
            return null;
        }
        $this->db->prepare('DELETE FROM product_images WHERE id = ?')->execute([$imageId]);
        return $path;
    }

    public function setAvailability(int $id, int $sellerId, bool $available): bool
    {
        $stmt = $this->db->prepare('UPDATE products SET is_available = ? WHERE id = ? AND seller_id = ?');
        $stmt->execute([$available ? 1 : 0, $id, $sellerId]);
        return $stmt->rowCount() >= 0;
    }

    /** Delete a product; $sellerId = null means admin delete. Returns image paths to remove from disk. */
    public function delete(int $id, ?int $sellerId = null): ?array
    {
        $product = $sellerId === null ? $this->find($id) : $this->findForSeller($id, $sellerId);
        if (!$product) {
            return null;
        }
        $paths = array_column($this->images($id), 'image_path');
        $this->db->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        return $paths;
    }

    // ---------------- Admin ----------------

    public function allForAdmin(string $status = '', string $search = ''): array
    {
        $sql = $this->baseSelect() . ' WHERE 1=1';
        $params = [];
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $sql .= ' AND p.approval_status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $sql .= ' AND (p.name LIKE ? OR u.full_name LIKE ?)';
            array_push($params, "%$search%", "%$search%");
        }
        $stmt = $this->db->prepare($sql . " ORDER BY FIELD(p.approval_status, 'pending', 'rejected', 'approved'), p.created_at DESC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function setApproval(int $id, string $status, ?string $reason = null): bool
    {
        $stmt = $this->db->prepare('UPDATE products SET approval_status = ?, rejection_reason = ? WHERE id = ?');
        $stmt->execute([$status, $status === 'rejected' ? $reason : null, $id]);
        return $stmt->rowCount() > 0;
    }

    public function counts(?int $sellerId = null): array
    {
        $sql = "SELECT COUNT(*) total,
                    SUM(approval_status = 'approved') approved,
                    SUM(approval_status = 'pending') pending,
                    SUM(approval_status = 'rejected') rejected,
                    SUM(stock = 0 OR is_available = 0) unavailable
                FROM products" . ($sellerId ? ' WHERE seller_id = ?' : '');
        $stmt = $this->db->prepare($sql);
        $stmt->execute($sellerId ? [$sellerId] : []);
        return array_map('intval', $stmt->fetch());
    }

    public function priceRange(): array
    {
        $r = $this->db->query("SELECT COALESCE(MIN(price),0) mn, COALESCE(MAX(price),0) mx FROM products WHERE approval_status = 'approved'")->fetch();
        return ['min' => (float)$r['mn'], 'max' => (float)$r['mx']];
    }
}
