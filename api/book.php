<?php
require __DIR__ . '/_bootstrap.php';

$bookId = (int) ($_GET['id'] ?? 0);
if ($bookId <= 0) {
    apiError('Book id is required.');
}

$stmt = db()->prepare('SELECT * FROM books WHERE id = ?');
$stmt->execute([$bookId]);
$book = $stmt->fetch();

if (!$book) {
    apiError('Book not found.', 404);
}

jsonResponse([
    'ok' => true,
    'book' => publicBook($book),
]);
