<?php
require __DIR__ . '/_bootstrap.php';

$user = requireApiUser();
$adminView = ($_GET['all'] ?? '') === '1';

if ($adminView) {
    requireApiAdmin();
    $orders = db()->query("
        SELECT orders.*, users.name, users.email
        FROM orders
        JOIN users ON users.id = orders.user_id
        ORDER BY orders.created_at DESC
    ")->fetchAll();
} else {
    $stmt = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->execute([(int) $user['id']]);
    $orders = $stmt->fetchAll();
}

jsonResponse([
    'ok' => true,
    'orders' => array_map('publicOrder', $orders),
]);
