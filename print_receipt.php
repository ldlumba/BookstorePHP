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
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Receipt #<?= (int) $order['id'] ?> | Book Haven</title>
  <style>
    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      background: #f4f1eb;
      color: #111;
      font-family: "Courier New", monospace;
    }

    .receipt-paper {
      width: 320px;
      max-width: calc(100vw - 24px);
      margin: 24px auto;
      padding: 18px;
      background: #fff;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.16);
    }

    h1,
    p {
      margin: 0;
    }

    h1 {
      text-align: center;
      font-size: 22px;
      letter-spacing: 1px;
    }

    .center {
      text-align: center;
    }

    .muted {
      margin-top: 4px;
      font-size: 12px;
    }

    .rule {
      border-top: 1px dashed #111;
      margin: 12px 0;
    }

    .row {
      display: flex;
      justify-content: space-between;
      gap: 12px;
      margin: 6px 0;
      font-size: 13px;
    }

    .item {
      margin-bottom: 10px;
    }

    .item-title {
      font-weight: 700;
      font-size: 13px;
    }

    .total {
      font-size: 15px;
      font-weight: 700;
    }

    .print-actions {
      width: 320px;
      max-width: calc(100vw - 24px);
      margin: 0 auto 24px;
      display: flex;
      gap: 8px;
    }

    button,
    a {
      flex: 1;
      padding: 10px;
      border: 0;
      border-radius: 6px;
      background: #315f72;
      color: #fff;
      text-align: center;
      text-decoration: none;
      font-family: "Segoe UI", Arial, sans-serif;
      font-weight: 700;
      cursor: pointer;
    }

    @media print {
      @page {
        size: 80mm auto;
        margin: 4mm;
      }

      body {
        background: #fff;
      }

      .receipt-paper {
        width: 72mm;
        max-width: none;
        margin: 0;
        padding: 0;
        box-shadow: none;
      }

      .print-actions {
        display: none;
      }
    }
  </style>
</head>
<body>
  <main class="receipt-paper">
    <h1>BOOK HAVEN</h1>
    <p class="center muted">Official Receipt</p>
    <p class="center muted">Order #<?= (int) $order['id'] ?></p>
    <div class="rule"></div>

    <p class="muted"><?= e(date('Y-m-d h:i A', strtotime($order['created_at']))) ?></p>
    <p class="muted"><?= e($order['name']) ?></p>
    <p class="muted"><?= e($order['email']) ?></p>
    <div class="rule"></div>

    <?php foreach ($items as $item): ?>
      <div class="item">
        <p class="item-title"><?= e($item['title']) ?></p>
        <div class="row">
          <span><?= (int) $item['quantity'] ?> x <?= money((float) $item['unit_price']) ?></span>
          <span><?= money((float) $item['line_total']) ?></span>
        </div>
      </div>
    <?php endforeach; ?>

    <div class="rule"></div>
    <div class="row"><span>Subtotal</span><span><?= money((float) $order['subtotal']) ?></span></div>
    <div class="row"><span>Discount</span><span><?= number_format((float) $order['discount_rate'] * 100) ?>%</span></div>
    <div class="row total"><span>Total</span><span><?= money((float) $order['total']) ?></span></div>
    <div class="row"><span>Payment</span><span><?= money((float) $order['payment']) ?></span></div>
    <div class="row"><span>Change</span><span><?= money((float) $order['change_due']) ?></span></div>
    <div class="rule"></div>

    <p class="center muted">Thank you for shopping with us.</p>
  </main>

  <div class="print-actions">
    <button type="button" onclick="window.print()">Print Again</button>
    <a href="receipt.php?id=<?= (int) $order['id'] ?>">Back</a>
  </div>

  <script>
    window.addEventListener("load", function () {
      window.print();
    });
  </script>
</body>
</html>
