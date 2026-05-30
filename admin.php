<?php
require __DIR__ . '/includes/bootstrap.php';

requireAdmin();

$totalEarnings = (float) db()->query('SELECT COALESCE(SUM(total), 0) FROM orders')->fetchColumn();
$orderCount = (int) db()->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$userCount = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

$orders = db()->query("
    SELECT orders.*, users.name, users.email
    FROM orders
    JOIN users ON users.id = orders.user_id
    ORDER BY orders.created_at DESC
")->fetchAll();

pageHeader('Admin Dashboard', 'admin');
?>

<main class="stats-page">
  <h1>Admin Dashboard</h1>

  <div class="stats-grid">
    <section class="stats-container">
      <h2>Total Earnings</h2>
      <p class="earnings-total"><?= money($totalEarnings) ?></p>
    </section>
    <section class="stats-container">
      <h2>Orders</h2>
      <p class="earnings-total"><?= $orderCount ?></p>
    </section>
    <section class="stats-container">
      <h2>Customers</h2>
      <p class="earnings-total"><?= $userCount ?></p>
    </section>
  </div>

  <section class="stats-container admin-history">
    <h2>All Transactions</h2>
    <?php if (!$orders): ?>
      <p class="muted">No completed orders yet.</p>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Date</th>
            <th>Customer</th>
            <th>Subtotal</th>
            <th>Discount</th>
            <th>Total</th>
            <th>Receipt</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $order): ?>
            <tr>
              <td><?= e(date('M j, Y g:i A', strtotime($order['created_at']))) ?></td>
              <td><?= e($order['name']) ?><br><span class="muted"><?= e($order['email']) ?></span></td>
              <td><?= money((float) $order['subtotal']) ?></td>
              <td><?= number_format((float) $order['discount_rate'] * 100) ?>%</td>
              <td><?= money((float) $order['total']) ?></td>
              <td><a class="text-link" href="receipt.php?id=<?= (int) $order['id'] ?>">View</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>
</main>

<?php pageFooter(); ?>
