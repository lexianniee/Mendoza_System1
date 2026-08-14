<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

/** All product SQL. Prepared statements everywhere. */
final class ProductRepository
{
    /**
     * @param string $q          search text on product_name
     * @param string $categoryId filter by category id ('' = all)
     * @param string $status     filter by status ('' = all)
     * @return array<int,array<string,mixed>>
     */
    public function search(string $q = '', string $categoryId = '', string $status = ''): array
    {
        $sql    = 'SELECT * FROM products WHERE 1=1';
        $params = [];

        if ($q !== '') {
            $sql     .= ' AND product_name LIKE ?';
            $params[] = '%' . $q . '%';
        }
        if ($categoryId !== '' && ctype_digit($categoryId)) {
            $sql     .= ' AND category_id = ?';
            $params[] = (int) $categoryId;
        }
        if (in_array($status, ['active', 'inactive'], true)) {
            $sql     .= ' AND status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY id DESC';

        $st = Database::conn()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = Database::conn()->prepare('SELECT * FROM products WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function create(array $d): int
    {
        $st = Database::conn()->prepare(
            'INSERT INTO products (product_name, description, category_id, category_name, quantity, unit_price, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $d['product_name'], $d['description'], $d['category_id'], $d['category_name'],
            $d['quantity'], $d['unit_price'], $d['status'],
        ]);
        return (int) Database::conn()->lastInsertId();
    }

    public function update(int $id, array $d): bool
    {
        $st = Database::conn()->prepare(
            'UPDATE products SET product_name = ?, description = ?, category_id = ?, category_name = ?,
                    quantity = ?, unit_price = ?, status = ? WHERE id = ?'
        );
        return $st->execute([
            $d['product_name'], $d['description'], $d['category_id'], $d['category_name'],
            $d['quantity'], $d['unit_price'], $d['status'], $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $st = Database::conn()->prepare('DELETE FROM products WHERE id = ?');
        return $st->execute([$id]);
    }

    /** Dashboard numbers. */
    public function stats(): array
    {
        $pdo = Database::conn();
        return [
            'total'      => (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
            'active'     => (int) $pdo->query("SELECT COUNT(*) FROM products WHERE status='active'")->fetchColumn(),
            'categories' => (int) $pdo->query('SELECT COUNT(DISTINCT category_id) FROM products')->fetchColumn(),
            'value'      => (float) $pdo->query('SELECT COALESCE(SUM(quantity * unit_price),0) FROM products')->fetchColumn(),
            'lowstock'   => (int) $pdo->query('SELECT COUNT(*) FROM products WHERE quantity < 10')->fetchColumn(),
        ];
    }

    public function sanitize(array $raw): array
    {
        return [
            'product_name' => trim((string) ($raw['product_name'] ?? '')),
            'description'  => trim((string) ($raw['description'] ?? '')),
            'category_id'  => trim((string) ($raw['category_id'] ?? '')),
            'quantity'     => trim((string) ($raw['quantity'] ?? '')),
            'unit_price'   => trim((string) ($raw['unit_price'] ?? '')),
            'status'       => (string) ($raw['status'] ?? 'active'),
        ];
    }

    /** @return array<int,string> */
    public function validate(array $d): array
    {
        $errors = [];

        if ($d['product_name'] === '') {
            $errors[] = 'Product name is required.';
        } elseif (mb_strlen($d['product_name']) > 150) {
            $errors[] = 'Product name must be 150 characters or less.';
        }

        if (mb_strlen($d['description']) > 2000) {
            $errors[] = 'Description must be 2000 characters or less.';
        }

        if ($d['category_id'] === '' || !ctype_digit($d['category_id']) || (int) $d['category_id'] < 1) {
            $errors[] = 'Please choose a category from the list.';
        }

        if ($d['quantity'] === '' || !preg_match('/^\d+$/', $d['quantity'])) {
            $errors[] = 'Quantity must be a whole number of 0 or more.';
        }

        if ($d['unit_price'] === '' || !is_numeric($d['unit_price']) || (float) $d['unit_price'] < 0) {
            $errors[] = 'Unit price must be a number of 0 or more.';
        }

        if (!in_array($d['status'], ['active', 'inactive'], true)) {
            $errors[] = 'Status must be active or inactive.';
        }

        return $errors;
    }
}
