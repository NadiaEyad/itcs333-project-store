<?php
declare(strict_types=1);

$rest = $GLOBALS['__route']['rest'] ?? '';
$method = http_method();
$pdo = db();

if (empty($_SESSION['user_id'])) {
    send_error(401, 'AUTH_REQUIRED');
}
$userId = (int) $_SESSION['user_id'];

function m4_load_items(PDO $pdo, int $orderId): array
{
    $stmt = $pdo->prepare('SELECT product_id, qty, unit_price FROM order_items WHERE order_id = ? ORDER BY id');
    $stmt->execute([$orderId]);
    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $items[] = [
            'product_id' => (int) $row['product_id'],
            'qty' => (int) $row['qty'],
            'unit_price' => (float) $row['unit_price'],
        ];
    }
    return $items;
}

function m4_format_order(PDO $pdo, array $order): array
{
    return [
        'id' => (int) $order['id'],
        'user_id' => (int) $order['user_id'],
        'total' => (float) $order['total'],
        'created_at' => $order['created_at'],
        'items' => m4_load_items($pdo, (int) $order['id']),
    ];
}

function m4_checkout(PDO $pdo, int $userId): void
{
    $stmt = $pdo->prepare(
        'SELECT c.product_id, c.qty, p.price, p.stock
         FROM cart_items c JOIN products p ON p.id = c.product_id
         WHERE c.user_id = ? ORDER BY c.id'
    );
    $stmt->execute([$userId]);
    $lines = $stmt->fetchAll();

    if (empty($lines)) {
        send_error(400, 'CART_EMPTY');
    }

    $total = 0.0;
    foreach ($lines as $line) {
        if ((int) $line['qty'] > (int) $line['stock']) {
            send_error(409, 'INSUFFICIENT_STOCK', ['product_id' => (int) $line['product_id']]);
        }
        $total += (float) $line['price'] * (int) $line['qty'];
    }
    $total = round($total, 2);

    $createdAt = gmdate('Y-m-d\TH:i:s\Z');
    $orderId = db_insert_and_get_id($pdo, 'orders', [
        'user_id' => $userId,
        'total' => $total,
        'created_at' => $createdAt,
    ]);

    $addItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, qty, unit_price) VALUES (?, ?, ?, ?)');
    $cutStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
    foreach ($lines as $line) {
        $addItem->execute([$orderId, $line['product_id'], $line['qty'], $line['price']]);
        $cutStock->execute([$line['qty'], $line['product_id']]);
    }

    $clearCart = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
    $clearCart->execute([$userId]);

    $order = [
        'id' => $orderId,
        'user_id' => $userId,
        'total' => $total,
        'created_at' => $createdAt,
    ];
    send_json(201, m4_format_order($pdo, $order));
}

function m4_list_orders(PDO $pdo, int $userId): void
{
    $stmt = $pdo->prepare('SELECT id, total, created_at FROM orders WHERE user_id = ? ORDER BY id');
    $stmt->execute([$userId]);
    $data = [];
    foreach ($stmt->fetchAll() as $row) {
        $data[] = [
            'id' => (int) $row['id'],
            'total' => (float) $row['total'],
            'created_at' => $row['created_at'],
        ];
    }
    send_json(200, ['data' => $data]);
}

function m4_show_order(PDO $pdo, int $orderId, int $userId): void
{
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if ($order === false) {
        send_error(404, 'NOT_FOUND');
    }

    $stmt = $pdo->prepare('SELECT is_admin FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    $isAdmin = $user !== false && (int) $user['is_admin'] === 1;

    if ((int) $order['user_id'] !== $userId && !$isAdmin) {
        send_error(403, 'FORBIDDEN');
    }
    send_json(200, m4_format_order($pdo, $order));
}

try {
    if ($method === 'POST' && $rest === '') {
        m4_checkout($pdo, $userId);
    }
    if ($method === 'GET' && $rest === '') {
        m4_list_orders($pdo, $userId);
    }
    if ($method === 'GET' && preg_match('#^/(\d+)$#', $rest, $matches)) {
        m4_show_order($pdo, (int) $matches[1], $userId);
    }
    send_error(404, 'NOT_FOUND');
} catch (Exception $e) {
    send_error(500, 'SERVER_ERROR');
}
