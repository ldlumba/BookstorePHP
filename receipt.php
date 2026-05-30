<?php
require __DIR__ . '/includes/bootstrap.php';

$user = requireLogin();
$orderId = (int) ($_GET['id'] ?? 0);

$stmt = db()->prepare("
    SELECT orders.*, users.name, users.email
    FROM orders
    JOIN users ON users.id = orders.user_id
    WHERE orders.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order || ((int) $order['user_id'] !== (int) $user['id'] && $user['role'] !== 'admin')) {
    http_response_code(404);
    exit('Receipt not found.');
}

$itemStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
$itemStmt->execute([$orderId]);
$items = $itemStmt->fetchAll();

pageHeader('Receipt', 'history');
?>

<main class="narrow-page">
  <div class="receipt-card">
    <h1>Book Haven Receipt</h1>
    <p class="muted"><?= e(date('F j, Y g:i A', strtotime($order['created_at']))) ?></p>
    <p><strong>Customer:</strong> <?= e($order['name']) ?> / <?= e($order['email']) ?></p>

    <table>
      <thead>
        <tr>
          <th>Book</th>
          <th>Qty</th>
          <th>Price</th>
          <th>Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td><?= e($item['title']) ?></td>
            <td><?= (int) $item['quantity'] ?></td>
            <td><?= money((float) $item['unit_price']) ?></td>
            <td><?= money((float) $item['line_total']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="receipt-totals">
      <p>Subtotal: <strong><?= money((float) $order['subtotal']) ?></strong></p>
      <p>Discount: <strong><?= number_format((float) $order['discount_rate'] * 100) ?>%</strong></p>
      <p>Total: <strong><?= money((float) $order['total']) ?></strong></p>
      <p>Payment: <strong><?= money((float) $order['payment']) ?></strong></p>
      <p>Change: <strong><?= money((float) $order['change_due']) ?></strong></p>
    </div>

    <div class="actions-row">
      <a class="button-link" href="shop.php">Continue Shopping</a>
      <a class="button-link secondary" href="history.php">View Transactions</a>
      <a class="button-link print-link" href="print_receipt.php?id=<?= (int) $order['id'] ?>" target="_blank">Print Receipt</a>
    </div>
  </div>
</main>

<?php pageFooter(); ?>
