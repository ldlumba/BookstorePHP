<?php
require __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    apiError('POST required.', 405);
}

$input = jsonInput();
$email = trim($input['email'] ?? '');
$password = (string) ($input['password'] ?? '');

$stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    apiError('Invalid email or password.', 401);
}

$_SESSION['user_id'] = (int) $user['id'];

jsonResponse([
    'ok' => true,
    'user' => publicUser($user),
]);
