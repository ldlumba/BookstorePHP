<?php
require __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    apiError('POST required.', 405);
}

$user = requireApiUser();
$input = jsonInput();
$itemsInput = $input['items'] ?? [];
$payment = (float) ($input['payment'] ?? 0);

if (!is_array($itemsInput) || count($itemsInput) === 0) {
    apiError('Cart is empty.');
}

$cart = [];
foreach ($itemsInput as $item) {
    $bookId = (int) ($item['bookId'] ?? 0);
    $quantity = max(1, (int) ($item['quantity'] ?? 1));
    if ($bookId > 0) {
        $cart[$bookId] = ($cart[$bookId] ?? 0) + $quantity;
    }
}

if (!$cart) {
    apiError('Cart is empty.');
}

$ids = array_keys($cart);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$bookStmt = db()->prepare("SELECT * FROM books WHERE id IN ($placeholders)");
$bookStmt->execute($ids);
$books = $bookStmt->fetchAll();

if (count($books) !== count($ids)) {
    apiError('One or more books are unavailable.');
}

$orderItems = [];
$subtotal = 0.0;
foreach ($books as $book) {
    $quantity = $cart[(int) $book['id']];
    $lineTotal = (float) $book['price'] * $quantity;
    $subtotal += $lineTotal;
    $orderItems[] = [
        'book' => $book,
        'quantity' => $quantity,
        'lineTotal' => $lineTotal,
    ];
}

$discountRate = chosenDiscountRate($user);
$total = $subtotal - ($subtotal * $discountRate);

if ($payment < $total) {
    apiError('Payment is insufficient.');
}

$change = $payment - $total;
$pdo = db();
$pdo->beginTransaction();

try {
    $driver = appConfig()['database']['driver'] ?? 'sqlite';

    if ($driver === 'pgsql') {
        $stmt = $pdo->prepare("
            INSERT INTO orders (user_id, subtotal, discount_rate, total, payment, change_due)
            VALUES (?, ?, ?, ?, ?, ?)
            RETURNING id
        ");
        $stmt->execute([(int) $user['id'], $subtotal, $discountRate, $total, $payment, $change]);
        $orderId = (int) $stmt->fetchColumn();
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO orders (user_id, subtotal, discount_rate, total, payment, change_due)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([(int) $user['id'], $subtotal, $discountRate, $total, $payment, $change]);
        $orderId = (int) $pdo->lastInsertId();
    }

    $itemStmt = $pdo->prepare("
        INSERT INTO order_items (order_id, book_id, title, quantity, unit_price, line_total)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($orderItems as $item) {
        $itemStmt->execute([
            $orderId,
            (int) $item['book']['id'],
            $item['book']['title'],
            (int) $item['quantity'],
            (float) $item['book']['price'],
            (float) $item['lineTotal'],
        ]);
    }

    $pdo->commit();
    jsonResponse([
        'ok' => true,
        'orderId' => $orderId,
        'receipt' => [
            'id' => $orderId,
            'subtotal' => $subtotal,
            'discountRate' => $discountRate,
            'total' => $total,
            'payment' => $payment,
            'changeDue' => $change,
        ],
    ], 201);
} catch (Throwable $error) {
    $pdo->rollBack();
    apiError('Checkout failed.', 500);
}
