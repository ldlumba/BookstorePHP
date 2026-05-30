<?php
require __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    apiError('POST required.', 405);
}

unset($_SESSION['user_id'], $_SESSION['cart']);

jsonResponse(['ok' => true]);
