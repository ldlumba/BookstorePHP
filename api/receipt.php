<?php
require __DIR__ . '/_bootstrap.php';

$user = requireApiUser();
$orderId = (int) ($_GET['id'] ?? 0);

if ($orderId <= 0) {
    apiError('Order id is required.');
}

$stmt = db()->prepare("
    SELECT orders.*, users.name, users.email
    FROM orders
    JOIN users ON users.id = orders.user_id
    WHERE orders.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order || ((int) $order['user_id'] !== (int) $user['id'] && $user['role'] !== 'admin')) {
    apiError('Receipt not found.', 404);
}

$itemStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
$itemStmt->execute([$orderId]);
$items = array_map(function (array $item): array {
    return [
        'id' => (int) $item['id'],
        'bookId' => (int) $item['book_id'],
        'title' => $item['title'],
        'quantity' => (int) $item['quantity'],
        'unitPrice' => (float) $item['unit_price'],
        'lineTotal' => (float) $item['line_total'],
    ];
}, $itemStmt->fetchAll());

jsonResponse([
    'ok' => true,
    'order' => publicOrder($order),
    'items' => $items,
]);
