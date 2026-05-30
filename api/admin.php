<?php
require __DIR__ . '/_bootstrap.php';

requireApiAdmin();

$totalEarnings = (float) db()->query('SELECT COALESCE(SUM(total), 0) FROM orders')->fetchColumn();
$orderCount = (int) db()->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$userCount = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

$orders = db()->query("
    SELECT orders.*, users.name, users.email
    FROM orders
    JOIN users ON users.id = orders.user_id
    ORDER BY orders.created_at DESC
")->fetchAll();

jsonResponse([
    'ok' => true,
    'stats' => [
        'totalEarnings' => $totalEarnings,
        'orderCount' => $orderCount,
        'customerCount' => $userCount,
    ],
    'orders' => array_map('publicOrder', $orders),
]);
