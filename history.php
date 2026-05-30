<?php
require __DIR__ . '/includes/bootstrap.php';

$user = requireLogin();

$stmt = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([(int) $user['id']]);
$orders = $stmt->fetchAll();

pageHeader('My Transactions', 'history');
?>

<main class="stats-page">
  <h1>My Transaction History</h1>

  <?php if (!$orders): ?>
    <div class="stats-container">
      <p class="muted">No transactions yet.</p>
      <a class="button-link" href="shop.php">Start Shopping</a>
    </div>
  <?php else: ?>
    <div class="history-list">
      <?php foreach ($orders as $order): ?>
        <article class="history-item">
          <div>
            <h2>Order #<?= (int) $order['id'] ?></h2>
            <p class="muted"><?= e(date('F j, Y g:i A', strtotime($order['created_at']))) ?></p>
          </div>
          <div class="history-total"><?= money((float) $order['total']) ?></div>
          <a class="button-link secondary" href="receipt.php?id=<?= (int) $order['id'] ?>">Receipt</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<?php pageFooter(); ?>
