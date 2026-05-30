<?php
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('shop.php');
}

$action = $_POST['action'] ?? '';
$bookId = (int) ($_POST['book_id'] ?? 0);
$quantity = max(1, (int) ($_POST['quantity'] ?? 1));
$returnTo = safeRedirectTarget($_POST['return_to'] ?? null);

if ($bookId <= 0) {
    flash('Please choose a valid book.');
    redirect($returnTo);
}

$stmt = db()->prepare('SELECT id FROM books WHERE id = ?');
$stmt->execute([$bookId]);
if (!$stmt->fetch()) {
    flash('That book is no longer available.');
    redirect($returnTo);
}

$_SESSION['cart'] ??= [];

if ($action === 'add') {
    $_SESSION['cart'][$bookId] = (int) ($_SESSION['cart'][$bookId] ?? 0) + $quantity;
    flash('Book added to cart.');
} elseif ($action === 'update') {
    $_SESSION['cart'][$bookId] = $quantity;
    flash('Cart quantity updated.');
} elseif ($action === 'remove') {
    unset($_SESSION['cart'][$bookId]);
    flash('Book removed from cart.');
}

redirect($returnTo);
