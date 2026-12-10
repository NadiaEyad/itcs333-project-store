<?php
declare(strict_types=1);

$rest = $GLOBALS['__route']['rest'] ?? '';
$method = http_method();
$pdo = db();

$parts = explode('/', trim($rest, '/'));
$part1 = $parts[0] ?? '';
$part2 = $parts[1] ?? '';

function check_admin($pdo)
{
    if (!isset($_SESSION['user_id'])) {
        send_error(401, 'AUTH_REQUIRED');
    }

    $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $row = $stmt->fetch();

    if (!$row || $row['is_admin'] != 1) {
        send_error(403, 'FORBIDDEN');
    }

    return (int) $_SESSION['user_id'];
}

function write_log($pdo, $admin_id, $action)
{
    $stmt = $pdo->prepare("INSERT INTO admin_log (admin_id, action, created_at) VALUES (?, ?, ?)");
    $stmt->execute([$admin_id, $action, date('c')]);
}

function check_product($data)
{
    $errors = [];

    if (trim((string) ($data['name'] ?? '')) === '') {
        $errors['name'] = 'required';
    }
    if (!isset($data['price']) || !is_numeric($data['price']) || $data['price'] < 0) {
        $errors['price'] = 'must be >= 0';
    }
    if (isset($data['stock']) && (!is_numeric($data['stock']) || $data['stock'] < 0)) {
        $errors['stock'] = 'must be >= 0';
    }
    if (empty($data['category_id']) || !is_numeric($data['category_id'])) {
        $errors['category_id'] = 'required';
    }

    return $errors;
}

if ($method == 'POST' && $rest == '/products') {
    $admin_id = check_admin($pdo);
    $data = json_body();

    $errors = check_product($data);
    if (count($errors) > 0) {
        send_error(422, 'VALIDATION', ['fields' => $errors]);
    }

    $category_id = (int) $data['category_id'];
    $name = trim((string) $data['name']);
    $price = (float) $data['price'];
    $stock = isset($data['stock']) ? (int) $data['stock'] : 0;

    $id = db_insert_and_get_id($pdo, 'products', [
        'category_id' => $category_id,
        'name' => $name,
        'price' => $price,
        'stock' => $stock,
    ]);

    write_log($pdo, $admin_id, 'create_product:' . $id);

    send_json(201, [
        'id' => $id,
        'category_id' => $category_id,
        'name' => $name,
        'price' => $price,
        'stock' => $stock,
    ]);
}

elseif ($method == 'PUT' && $part1 == 'products' && count($parts) == 2 && ctype_digit($part2)) {
    $admin_id = check_admin($pdo);
    $id = (int) $part2;

    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        send_error(404, 'NOT_FOUND');
    }

    $data = json_body();
    $errors = check_product($data);
    if (count($errors) > 0) {
        send_error(422, 'VALIDATION', ['fields' => $errors]);
    }

    $category_id = (int) $data['category_id'];
    $name = trim((string) $data['name']);
    $price = (float) $data['price'];
    $stock = isset($data['stock']) ? (int) $data['stock'] : 0;

    $stmt = $pdo->prepare("UPDATE products SET category_id = ?, name = ?, price = ?, stock = ? WHERE id = ?");
    $stmt->execute([$category_id, $name, $price, $stock, $id]);

    write_log($pdo, $admin_id, 'update_product:' . $id);

    send_json(200, [
        'id' => $id,
        'category_id' => $category_id,
        'name' => $name,
        'price' => $price,
        'stock' => $stock,
    ]);
}

elseif ($method == 'DELETE' && $part1 == 'products' && count($parts) == 2 && ctype_digit($part2)) {
    $admin_id = check_admin($pdo);
    $id = (int) $part2;

    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() == 0) {
        send_error(404, 'NOT_FOUND');
    }

    write_log($pdo, $admin_id, 'delete_product:' . $id);

    send_json(200, ['deleted' => true]);
}

elseif ($method == 'GET' && $rest == '/reports/sales') {
    check_admin($pdo);

    $stmt = $pdo->prepare("SELECT order_id, user_id, total, created_at FROM v_sales ORDER BY order_id");
    $stmt->execute();

    $data = [];
    $revenue = 0;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $data[] = [
            'order_id' => (int) $row['order_id'],
            'user_id' => (int) $row['user_id'],
            'total' => (float) $row['total'],
            'created_at' => $row['created_at'],
        ];
        $revenue = $revenue + (float) $row['total'];
    }

    send_json(200, ['data' => $data, 'revenue' => round($revenue, 2)]);
}

else {
    send_error(404, 'NOT_FOUND');
}