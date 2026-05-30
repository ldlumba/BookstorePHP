<?php
require __DIR__ . '/includes/bootstrap.php';

$bookId = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM books WHERE id = ?');
$stmt->execute([$bookId]);
$book = $stmt->fetch();

if (!$book) {
    http_response_code(404);
    exit('Book not found.');
}

$details = bookstoreDetailsFor($book['title']);

pageHeader($book['title'], 'shop');
?>

<main class="book-detail-page">
  <div class="book-detail" id="book-detail">
    <aside class="book-detail-media">
      <img src="<?= e($book['image_url']) ?>" alt="<?= e($book['title']) ?> cover">
      <div class="book-buy-box">
        <p class="book-price"><?= money((float) $book['price']) ?></p>
        <form method="post" action="cart.php" class="detail-cart-form">
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">
          <input type="hidden" name="return_to" value="book.php?id=<?= (int) $book['id'] ?>#book-detail">
          <label>
            Quantity
            <input type="number" name="quantity" min="1" value="1">
          </label>
          <button type="submit">Add to Cart</button>
        </form>
      </div>
    </aside>

    <section class="book-detail-copy">
      <div class="book-kicker">
        <span class="badge"><?= e($book['category']) ?></span>
        <?php if ((int) $book['is_new_release'] === 1): ?>
          <span class="badge secondary">New Release</span>
        <?php endif; ?>
        <?php if ((int) $book['is_bestseller'] === 1): ?>
          <span class="badge secondary">Bestseller</span>
        <?php endif; ?>
      </div>

      <h1><?= e($book['title']) ?></h1>
      <p class="book-author">by <?= e($book['author']) ?></p>
      <p class="book-tagline"><?= e($details['tagline']) ?></p>

      <section class="book-overview-section">
        <h2>Overview</h2>
        <p><?= e($details['overview']) ?></p>
      </section>

    </section>
    <a class="book-back-link text-link" href="shop.php">Back to Shop</a>
  </div>
</main>

<?php pageFooter(); ?>
