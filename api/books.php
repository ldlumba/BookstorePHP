<?php
require __DIR__ . '/_bootstrap.php';

$query = trim($_GET['q'] ?? '');
$params = [];

$sql = 'SELECT * FROM books';
if ($query !== '') {
    $sql .= ' WHERE title LIKE :query OR author LIKE :query OR category LIKE :query';
    $params['query'] = '%' . $query . '%';
}
$sql .= ' ORDER BY category, title';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$books = array_map('publicBook', $stmt->fetchAll());

jsonResponse([
    'ok' => true,
    'books' => $books,
    'newReleases' => array_values(array_filter($books, fn (array $book) => $book['isNewRelease'])),
    'bestSellers' => array_values(array_filter($books, fn (array $book) => $book['isBestseller'])),
]);
