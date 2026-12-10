<?php
declare(strict_types=1);

/**
 * ITCS333 Project - m2_catalog handler
 * Contract: contracts/catalog.md
 */

$rest = '/' . ltrim((string) ($GLOBALS['__route']['rest'] ?? ''), '/');
$method = http_method();
$pdo = db();

if ($method !== 'GET') {
    send_error(405, 'METHOD_NOT_ALLOWED');
}

// GET /api/catalog/categories
if ($rest === '/categories') {
    $stmt = $pdo->query('SELECT id, name FROM categories ORDER BY id ASC');
    $rows = $stmt->fetchAll();

    $data = array_map(static function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
        ];
    }, $rows);

    send_json(200, ['data' => $data]);
}

// GET /api/catalog/products
if ($rest === '/products') {
    $conditions = [];
    $params = [];

    if (isset($_GET['category_id']) && $_GET['category_id'] !== '') {
        $categoryId = param_id((string) $_GET['category_id']);
        if ($categoryId === null) {
            send_error(400, 'INVALID_CATEGORY_ID');
        }
        $conditions[] = 'category_id = ?';
        $params[] = $categoryId;
    }

    if (isset($_GET['q']) && trim((string) $_GET['q']) !== '') {
        $q = '%' . strtolower(trim((string) $_GET['q'])) . '%';
        $conditions[] = 'LOWER(name) LIKE ?';
        $params[] = $q;
    }

    $sql = 'SELECT id, category_id, name, price, stock FROM products';
    if ($conditions !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= ' ORDER BY id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $data = array_map(static function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'category_id' => (int) $row['category_id'],
            'name' => (string) $row['name'],
            'price' => (float) $row['price'],
            'stock' => (int) $row['stock'],
        ];
    }, $rows);

    send_json(200, ['data' => $data]);
}

// GET /api/catalog/products/{id}
if (preg_match('#^/products/([^/]+)$#', $rest, $matches) === 1) {
    $id = param_id($matches[1]);
    if ($id === null) {
        send_error(404, 'NOT_FOUND');
    }

    $stmt = $pdo->prepare('SELECT id, category_id, name, price, stock FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row) {
        send_error(404, 'NOT_FOUND');
    }

    send_json(200, [
        'id' => (int) $row['id'],
        'category_id' => (int) $row['category_id'],
        'name' => (string) $row['name'],
        'price' => (float) $row['price'],
        'stock' => (int) $row['stock'],
    ]);
}

send_error(404, 'NOT_FOUND');