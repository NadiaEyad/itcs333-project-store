<?php
declare(strict_types=1);

// Get request information
$rest = $GLOBALS['__route']['rest'] ?? '';
$method = http_method();

// Connect to database
$pdo = db();

// Check if user is logged in
function m3_cart_require_user(): int
{
    if (empty($_SESSION['user_id'])) {
        send_error(401, 'AUTH_REQUIRED');
    }

    return (int) $_SESSION['user_id'];
}

// Format cart item
function m3_cart_format_line(array $row): array
{
    $unitPrice = (float) $row['price'];
    $qty = (int) $row['qty'];

    return [
        'id' => (int) $row['id'],
        'product_id' => (int) $row['product_id'],
        'qty' => $qty,
        'unit_price' => $unitPrice,
        'subtotal' => round($unitPrice * $qty, 2)
    ];
}

// Handle API requests
switch (true) {

    // GET: Display current user's cart
    case $method === 'GET' && $rest === '':

        $userId = m3_cart_require_user();

        $stmt = $pdo->prepare(
            'SELECT c.id, c.product_id, c.qty, p.price
             FROM cart_items c
             JOIN products p ON p.id = c.product_id
             WHERE c.user_id = ?
             ORDER BY c.id'
        );

        $stmt->execute([$userId]);

        $lines = array_map(
            'm3_cart_format_line',
            $stmt->fetchAll()
        );

        $total = round(
            array_sum(array_column($lines, 'subtotal')),
            2
        );

        send_json(200, [
            'data' => $lines,
            'total' => $total
        ]);


    // POST: Add product to cart
    case $method === 'POST' && $rest === '':

        $userId = m3_cart_require_user();

        $body = json_body();

        $productId = param_id(
            isset($body['product_id'])
                ? (string) $body['product_id']
                : null
        );

        if (!$productId) {
            send_error(422, 'VALIDATION', [
                'fields' => ['product_id' => 'required']
            ]);
        }

        $qty = isset($body['qty']) ? (int) $body['qty'] : 0;

        if ($qty < 1) {
            send_error(422, 'VALIDATION', [
                'fields' => ['qty' => 'must be >= 1']
            ]);
        }

        $stmt = $pdo->prepare(
            'SELECT id, price FROM products WHERE id = ?'
        );

        $stmt->execute([$productId]);

        $product = $stmt->fetch();

        if (!$product) {
            send_error(404, 'PRODUCT_NOT_FOUND');
        }

        $newId = db_insert_and_get_id(
            $pdo,
            'cart_items',
            [
                'user_id' => $userId,
                'product_id' => $productId,
                'qty' => $qty
            ]
        );

        send_json(201, m3_cart_format_line([
            'id' => $newId,
            'product_id' => $productId,
            'qty' => $qty,
            'price' => $product['price']
        ]));


    // PATCH: Update cart item quantity
    case $method === 'PATCH'
        && preg_match('#^/(\d+)$#', $rest, $matches):

        $userId = m3_cart_require_user();

        $cartId = (int) $matches[1];

        $body = json_body();

        $qty = isset($body['qty']) ? (int) $body['qty'] : 0;

        if ($qty < 1) {
            send_error(422, 'VALIDATION', [
                'fields' => ['qty' => 'must be >= 1']
            ]);
        }

        $stmt = $pdo->prepare(
            'SELECT c.id, c.product_id, p.price
             FROM cart_items c
             JOIN products p ON p.id = c.product_id
             WHERE c.id = ? AND c.user_id = ?'
        );

        $stmt->execute([$cartId, $userId]);

        $item = $stmt->fetch();

        if (!$item) {
            send_error(404, 'NOT_FOUND');
        }

        $stmt = $pdo->prepare(
            'UPDATE cart_items
             SET qty = ?
             WHERE id = ? AND user_id = ?'
        );

        $stmt->execute([$qty, $cartId, $userId]);

        send_json(200, m3_cart_format_line([
            'id' => $cartId,
            'product_id' => $item['product_id'],
            'qty' => $qty,
            'price' => $item['price']
        ]));


    // DELETE: Remove item from cart
    case $method === 'DELETE'
        && preg_match('#^/(\d+)$#', $rest, $matches):

        $userId = m3_cart_require_user();

        $cartId = (int) $matches[1];

        $stmt = $pdo->prepare(
            'DELETE FROM cart_items
             WHERE id = ? AND user_id = ?'
        );

        $stmt->execute([$cartId, $userId]);

        if ($stmt->rowCount() === 0) {
            send_error(404, 'NOT_FOUND');
        }

        send_json(200, [
            'deleted' => true
        ]);


    // Unknown request
    default:
        send_error(404, 'NOT_FOUND');
}
