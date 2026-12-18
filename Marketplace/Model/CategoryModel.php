<?php
/**
 * Categories are stored in MySQL and mirrored to categories.xml.
 * Every create/update/delete re-exports the XML file, and the admin can
 * also import categories from the XML file (see importFromXml()).
 */
class CategoryModel extends BaseModel
{
    public function all(bool $activeOnly = false): array
    {
        $sql = "SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.approval_status = 'approved') AS product_count
                FROM categories c" . ($activeOnly ? " WHERE c.status = 'active'" : '') . ' ORDER BY c.name';
        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM categories WHERE slug = ?');
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public function nameExists(string $name, int $exceptId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM categories WHERE name = ? AND id <> ?');
        $stmt->execute([$name, $exceptId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public static function slugify(string $text): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));
        return $slug ?: 'category-' . bin2hex(random_bytes(3));
    }

    private function uniqueSlug(string $name, int $exceptId = 0): string
    {
        $base = self::slugify($name);
        $slug = $base;
        $i = 2;
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM categories WHERE slug = ? AND id <> ?');
        while (true) {
            $stmt->execute([$slug, $exceptId]);
            if ((int)$stmt->fetchColumn() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }

    public function create(array $d): int
    {
        $stmt = $this->db->prepare('INSERT INTO categories (name, slug, description, icon, status) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$d['name'], $this->uniqueSlug($d['name']), $d['description'] ?: null, $d['icon'] ?: null, $d['status']]);
        $id = (int)$this->db->lastInsertId();
        $this->exportToXml();
        return $id;
    }

    public function update(int $id, array $d): bool
    {
        $stmt = $this->db->prepare('UPDATE categories SET name = ?, slug = ?, description = ?, icon = ?, status = ? WHERE id = ?');
        $ok = $stmt->execute([$d['name'], $this->uniqueSlug($d['name'], $id), $d['description'] ?: null, $d['icon'] ?: null, $d['status'], $id]);
        $this->exportToXml();
        return $ok;
    }

    public function productCount(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn();
    }

    /** Categories that still have products cannot be deleted (FK RESTRICT). */
    public function delete(int $id): bool
    {
        if ($this->productCount($id) > 0) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        $this->exportToXml();
        return $stmt->rowCount() > 0;
    }

    // ------------------------------------------------------------------
    // XML features
    // ------------------------------------------------------------------

    /** Write all categories from the database to categories.xml using DOMDocument. */
    public function exportToXml(): bool
    {
        $rows = $this->all();
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;
        $root = $dom->createElement('marketplace');
        $root->setAttribute('name', APP_NAME);
        $root->setAttribute('generated', date('c'));
        $dom->appendChild($root);
        $list = $dom->createElement('categories');
        $list->setAttribute('count', (string)count($rows));
        $root->appendChild($list);

        foreach ($rows as $r) {
            $cat = $dom->createElement('category');
            $cat->setAttribute('id', (string)$r['id']);
            $cat->setAttribute('status', $r['status']);
            foreach (['name' => $r['name'], 'slug' => $r['slug'], 'description' => (string)$r['description'], 'icon' => (string)$r['icon'], 'productCount' => (string)$r['product_count']] as $tag => $val) {
                $el = $dom->createElement($tag);
                $el->appendChild($dom->createTextNode($val));
                $cat->appendChild($el);
            }
            $list->appendChild($cat);
        }
        return @$dom->save(CATEGORIES_XML) !== false;
    }

    /**
     * Parse categories.xml with SimpleXML and return an array of categories.
     * Returns ['ok' => bool, 'error' => string, 'categories' => [...], 'generated' => string]
     */
    public static function parseXml(?string $file = null, bool $activeOnly = false): array
    {
        $file = $file ?? CATEGORIES_XML;
        if (!is_file($file)) {
            return ['ok' => false, 'error' => 'categories.xml was not found.', 'categories' => [], 'generated' => ''];
        }
        libxml_use_internal_errors(true);
        $xml = simplexml_load_file($file, 'SimpleXMLElement', LIBXML_NONET);
        if ($xml === false) {
            $err = libxml_get_errors()[0]->message ?? 'Invalid XML';
            libxml_clear_errors();
            return ['ok' => false, 'error' => 'categories.xml is not valid XML: ' . trim($err), 'categories' => [], 'generated' => ''];
        }
        $out = [];
        foreach ($xml->categories->category ?? [] as $c) {
            $item = [
                'id'           => (int)$c['id'],
                'status'       => (string)$c['status'] ?: 'active',
                'name'         => trim((string)$c->name),
                'slug'         => trim((string)$c->slug),
                'description'  => trim((string)$c->description),
                'icon'         => trim((string)$c->icon),
                'productCount' => (int)$c->productCount,
            ];
            if ($item['name'] === '' || ($activeOnly && $item['status'] !== 'active')) {
                continue;
            }
            $out[] = $item;
        }
        return ['ok' => true, 'error' => '', 'categories' => $out, 'generated' => (string)$xml['generated']];
    }

    /**
     * Import categories from categories.xml into MySQL.
     * New names are inserted, existing names have description/icon/status updated.
     */
    public function importFromXml(): array
    {
        $parsed = self::parseXml();
        if (!$parsed['ok']) {
            return ['ok' => false, 'message' => $parsed['error']];
        }
        $added = $updated = 0;
        $this->db->beginTransaction();
        try {
            $find = $this->db->prepare('SELECT id FROM categories WHERE name = ?');
            $upd  = $this->db->prepare('UPDATE categories SET description = ?, icon = ?, status = ? WHERE id = ?');
            $ins  = $this->db->prepare('INSERT INTO categories (name, slug, description, icon, status) VALUES (?, ?, ?, ?, ?)');
            foreach ($parsed['categories'] as $c) {
                $status = in_array($c['status'], ['active', 'inactive'], true) ? $c['status'] : 'active';
                $name = mb_substr($c['name'], 0, 100);
                $find->execute([$name]);
                $id = $find->fetchColumn();
                if ($id) {
                    $upd->execute([$c['description'] ?: null, mb_substr($c['icon'], 0, 10) ?: null, $status, $id]);
                    $updated += $upd->rowCount();
                } else {
                    $ins->execute([$name, $this->uniqueSlug($c['slug'] ?: $name), $c['description'] ?: null, mb_substr($c['icon'], 0, 10) ?: null, $status]);
                    $added++;
                }
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ['ok' => false, 'message' => 'Import failed: ' . $e->getMessage()];
        }
        $this->exportToXml();
        return ['ok' => true, 'message' => "XML import finished: $added added, $updated updated."];
    }
}
