<?php
require __DIR__ . '/includes/bootstrap.php';

$user = currentUser();
$query = trim($_GET['q'] ?? '');
$params = [];
$currentPath = 'shop.php' . ($query !== '' ? '?q=' . urlencode($query) : '');

$sql = 'SELECT * FROM books';
if ($query !== '') {
    $sql .= ' WHERE title LIKE :query OR author LIKE :query OR category LIKE :query';
    $params['query'] = '%' . $query . '%';
}
$sql .= ' ORDER BY category, title';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$groupedBooks = [];
foreach ($books as $book) {
    $groupedBooks[$book['category']][] = $book;
}

$newReleases = db()->query('SELECT id, title FROM books WHERE is_new_release = 1 ORDER BY title LIMIT 5')->fetchAll();
$bestSellers = db()->query('SELECT id, title FROM books WHERE is_bestseller = 1 ORDER BY title LIMIT 5')->fetchAll();
$cart = cartDetails();
$discountRate = chosenDiscountRate($user, $_POST['discount_rate'] ?? null);
$total = $cart['subtotal'] - ($cart['subtotal'] * $discountRate);

pageHeader('Shop', 'shop');
?>

<div class="layout-container">
  <main class="page-container">
    <div class="page-title-row">
      <div>
        <h1>Welcome to Book Haven</h1>
        <p class="muted">A PHP-powered bookstore demo with server-side cart, login, orders, and admin totals.</p>
      </div>
      <?php if ($user && (int) $user['is_member'] === 1): ?>
        <span class="badge">Member discount active</span>
      <?php endif; ?>
    </div>

    <form class="search-form" method="get" action="shop.php">
      <input type="search" name="q" value="<?= e($query) ?>" placeholder="Search by title, author, or category">
      <button type="submit">Search</button>
      <?php if ($query !== ''): ?>
        <a class="text-link" href="shop.php">Clear</a>
      <?php endif; ?>
    </form>

    <div id="infoContainer">
      <section class="info-section">
        <h2>New Releases</h2>
        <?php foreach ($newReleases as $book): ?>
          <a href="book.php?id=<?= (int) $book['id'] ?>"><?= e($book['title']) ?></a>
        <?php endforeach; ?>
      </section>

      <section class="info-section">
        <h2>Bestsellers</h2>
        <?php foreach ($bestSellers as $book): ?>
          <a href="book.php?id=<?= (int) $book['id'] ?>"><?= e($book['title']) ?></a>
        <?php endforeach; ?>
      </section>
    </div>

    <div class="book-grid">
      <?php if (!$groupedBooks): ?>
        <p>No books matched your search.</p>
      <?php endif; ?>

      <?php foreach ($groupedBooks as $category => $categoryBooks): ?>
        <h2 class="category-title"><?= e($category) ?></h2>
        <?php foreach ($categoryBooks as $book): ?>
          <article class="book-card" id="book-<?= (int) $book['id'] ?>">
            <a href="book.php?id=<?= (int) $book['id'] ?>">
              <img src="<?= e($book['image_url']) ?>" class="book-img" alt="<?= e($book['title']) ?> cover">
            </a>
            <h3><?= e($book['title']) ?></h3>
            <p class="muted"><?= e($book['author']) ?></p>
            <p><strong><?= money((float) $book['price']) ?></strong></p>
            <form method="post" action="cart.php" class="inline-form">
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">
              <input type="hidden" name="return_to" value="<?= e($currentPath . '#book-' . (int) $book['id']) ?>">
              <label>
                Qty
                <input type="number" name="quantity" min="1" value="1">
              </label>
              <button type="submit">Add to Cart</button>
            </form>
          </article>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </div>
  </main>

  <aside id="checkout-area">
    <h2>Cart</h2>

    <?php if (!$cart['items']): ?>
      <p class="muted">Your cart is empty.</p>
    <?php else: ?>
      <div class="cart-list">
        <?php foreach ($cart['items'] as $item): ?>
          <article class="cart-item">
            <div class="cart-item-main">
              <h3><?= e($item['book']['title']) ?></h3>
              <p><?= money((float) $item['book']['price']) ?> each</p>
            </div>
            <div class="cart-item-total">
              <?= money((float) $item['line_total']) ?>
            </div>
            <div class="cart-item-actions">
              <form method="post" action="cart.php" class="quantity-form">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="book_id" value="<?= (int) $item['book']['id'] ?>">
                <input type="hidden" name="return_to" value="<?= e($currentPath . '#checkout-area') ?>">
                <label>
                  Qty
                  <input type="number" name="quantity" min="1" value="<?= (int) $item['quantity'] ?>">
                </label>
                <button type="submit">Update</button>
              </form>
              <form method="post" action="cart.php">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="book_id" value="<?= (int) $item['book']['id'] ?>">
                <input type="hidden" name="return_to" value="<?= e($currentPath . '#checkout-area') ?>">
                <button class="remove-btn" type="submit">Remove</button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <h3>Subtotal: <?= money((float) $cart['subtotal']) ?></h3>

    <form method="post" action="checkout.php" class="checkout-form">
      <h3>Membership Discount</h3>
      <?php if ($user && (int) $user['is_member'] === 1): ?>
        <input type="hidden" name="discount_rate" value="0.15">
        <p class="muted">Your member account receives 15% off this order.</p>
      <?php elseif ($user): ?>
        <p class="muted">This account is not enrolled as a member.</p>
      <?php else: ?>
        <p class="muted">Log in with a member account to use discounts and save transactions.</p>
      <?php endif; ?>

      <h3>Total: <?= money((float) $total) ?></h3>

      <h3>Payment</h3>
      <input type="number" name="payment" step="0.01" min="0" placeholder="Enter payment amount">
      <button type="submit" <?= !$cart['items'] ? 'disabled' : '' ?>>Finish Transaction</button>
      <?php if (!$user): ?>
        <a class="text-link" href="login.php">Login before checkout</a>
      <?php endif; ?>
    </form>
  </aside>
</div>

<?php pageFooter(); ?>
