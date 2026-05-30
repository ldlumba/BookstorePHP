<?php
require __DIR__ . '/includes/bootstrap.php';

$user = requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('shop.php');
}

$cart = cartDetails();
if (!$cart['items']) {
    flash('Your cart is empty.');
    redirect('shop.php');
}

$discountRate = chosenDiscountRate($user, $_POST['discount_rate'] ?? null);
$subtotal = (float) $cart['subtotal'];
$total = $subtotal - ($subtotal * $discountRate);
$payment = (float) ($_POST['payment'] ?? 0);

if ($payment < $total) {
    flash('Payment is insufficient for the current total.');
    redirect('shop.php');
}

$change = $payment - $total;
$pdo = db();
$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare("
        INSERT INTO orders (user_id, subtotal, discount_rate, total, payment, change_due)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        (int) $user['id'],
        $subtotal,
        $discountRate,
        $total,
        $payment,
        $change,
    ]);

    $orderId = (int) $pdo->lastInsertId();

    $itemStmt = $pdo->prepare("
        INSERT INTO order_items (order_id, book_id, title, quantity, unit_price, line_total)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($cart['items'] as $item) {
        $itemStmt->execute([
            $orderId,
            (int) $item['book']['id'],
            $item['book']['title'],
            (int) $item['quantity'],
            (float) $item['book']['price'],
            (float) $item['line_total'],
        ]);
    }

    $pdo->commit();
    unset($_SESSION['cart']);
    redirect('receipt.php?id=' . $orderId);
} catch (Throwable $error) {
    $pdo->rollBack();
    flash('Checkout failed. Please try again.');
    redirect('shop.php');
}
