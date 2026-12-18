<?php
class UserModel extends BaseModel
{
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([strtolower($email)]);
        return $stmt->fetch() ?: null;
    }

    public function emailExists(string $email, int $exceptId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
        $stmt->execute([strtolower($email), $exceptId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function create(array $d): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (full_name, email, password_hash, role, phone, university, student_id, address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $d['full_name'], strtolower($d['email']), password_hash($d['password'], PASSWORD_DEFAULT),
            $d['role'], $d['phone'] ?: null, $d['university'] ?: null, $d['student_id'] ?: null, $d['address'] ?: null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateProfile(int $id, array $d): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET full_name = ?, email = ?, phone = ?, university = ?, student_id = ?, address = ? WHERE id = ?'
        );
        return $stmt->execute([
            $d['full_name'], strtolower($d['email']), $d['phone'] ?: null, $d['university'] ?: null,
            $d['student_id'] ?: null, $d['address'] ?: null, $id,
        ]);
    }

    public function updatePassword(int $id, string $password): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        return $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public function touchLogin(int $id): void
    {
        $this->db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$id]);
    }

    /** Users list for the admin, with optional role and text search. */
    public function all(?string $role = null, string $search = ''): array
    {
        $sql = "SELECT u.*,
                   (SELECT COUNT(*) FROM products p WHERE p.seller_id = u.id) AS product_count,
                   (SELECT COUNT(*) FROM orders o WHERE o.buyer_id = u.id OR o.seller_id = u.id) AS order_count
                FROM users u WHERE u.role <> 'admin'";
        $params = [];
        if ($role) {
            $sql .= ' AND u.role = ?';
            $params[] = $role;
        }
        if ($search !== '') {
            $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR u.student_id LIKE ?)';
            array_push($params, "%$search%", "%$search%", "%$search%");
        }
        $sql .= ' ORDER BY u.created_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function setStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET status = ? WHERE id = ? AND role <> 'admin'");
        $stmt->execute([$status, $id]);
        return $stmt->rowCount() > 0;
    }

    /** Delete a non-admin user. Fails (returns false) if the user has orders. */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM orders WHERE buyer_id = ? OR seller_id = ?');
        $stmt->execute([$id, $id]);
        if ((int)$stmt->fetchColumn() > 0) {
            return false;
        }
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = ? AND role <> 'admin'");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function countByRole(): array
    {
        $rows = $this->db->query('SELECT role, COUNT(*) c FROM users GROUP BY role')->fetchAll();
        $out = ['admin' => 0, 'seller' => 0, 'buyer' => 0];
        foreach ($rows as $r) {
            $out[$r['role']] = (int)$r['c'];
        }
        return $out;
    }

    public function latest(int $limit = 5): array
    {
        $stmt = $this->db->prepare("SELECT id, full_name, email, role, status, created_at FROM users WHERE role <> 'admin' ORDER BY created_at DESC LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
