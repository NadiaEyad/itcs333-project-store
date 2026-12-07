<?php
declare(strict_types=1);

/**
 * ITCS333 Project starter — m2_catalog handler (module under construction).
 * Implement the endpoints in contracts/ for your module.
 * The routing context is in $GLOBALS['__route'] ('area', 'rest', 'uri').
 * Use db() from src/db.php and the helpers in src/http.php.
 */

$rest = trim((string) ($GLOBALS['__route']['rest'] ?? ''), '/');

/** Cast a DB row to the contract's "Product shape". */
function catalog_product(array $row): array
{
    return [
        'id'          => (int) $row['id'],
        'category_id' => (int) $row['category_id'],
        'name'        => (string) $row['name'],
        'price'       => (float) $row['price'],
        'stock'       => (int) $row['stock'],
    ];
}

// Read-only for shoppers; writes happen via M5 admin.
if (http_method() !== 'GET') {
    send_error(405, 'METHOD_NOT_ALLOWED');
}

$pdo = db();

// GET /api/catalog/categories
if ($rest === 'categories') {
    $rows = $pdo->query('SELECT id, name FROM categories ORDER BY id')->fetchAll();
    $data = array_map(
        fn(array $r) => ['id' => (int) $r['id'], 'name' => (string) $r['name']],
        $rows
    );
    send_json(200, ['data' => $data]);
}

// GET /api/catalog/products  (?category_id=N, ?q=search)
if ($rest === 'products') {
    $sql    = 'SELECT id, category_id, name, price, stock FROM products WHERE 1 = 1';
    $params = [];

    if (isset($_GET['category_id']) && $_GET['category_id'] !== '') {
        $cid = param_id((string) $_GET['category_id']);
        if ($cid === null) {
            send_error(400, 'BAD_REQUEST', ['field' => 'category_id']);
        }
        $sql .= ' AND category_id = :category_id';
        $params[':category_id'] = $cid;
    }

    $q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
    if ($q !== '') {
        $sql .= ' AND LOWER(name) LIKE :q';
        $params[':q'] = '%' . strtolower($q) . '%';
    }

    $sql .= ' ORDER BY id';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    send_json(200, ['data' => array_map('catalog_product', $stmt->fetchAll())]);
}

// GET /api/catalog/products/{id}
if (preg_match('#^products/([^/]+)$#', $rest, $m)) {
    $id = param_id($m[1]);
    if ($id === null) {
        send_error(404, 'NOT_FOUND');
    }

    $stmt = $pdo->prepare(
        'SELECT id, category_id, name, price, stock FROM products WHERE id = :id'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    if ($row === false) {
        send_error(404, 'NOT_FOUND');
    }
    send_json(200, catalog_product($row));
}


send_error(501, 'NOT_IMPLEMENTED', ['module' => 'm2_catalog', 'rest' => $rest]);
