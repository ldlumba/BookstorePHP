<?php
require __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    apiError('POST required.', 405);
}

$input = jsonInput();
$name = trim($input['name'] ?? '');
$email = trim($input['email'] ?? '');
$password = (string) ($input['password'] ?? '');
$isMember = !array_key_exists('isMember', $input) || (bool) $input['isMember'];

if ($name === '') {
    apiError('Name is required.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    apiError('Enter a valid email address.');
}
if (strlen($password) < 6) {
    apiError('Password must be at least 6 characters.');
}

try {
    $driver = appConfig()['database']['driver'] ?? 'sqlite';
    $pdo = db();

    if ($driver === 'pgsql') {
        $stmt = $pdo->prepare("
            INSERT INTO users (name, email, password_hash, role, is_member)
            VALUES (?, ?, ?, 'customer', ?)
            RETURNING id
        ");
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO users (name, email, password_hash, role, is_member)
            VALUES (?, ?, ?, 'customer', ?)
        ");
    }

    $stmt->execute([
        $name,
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        $isMember ? 1 : 0,
    ]);

    $_SESSION['user_id'] = $driver === 'pgsql' ? (int) $stmt->fetchColumn() : (int) $pdo->lastInsertId();
    jsonResponse([
        'ok' => true,
        'user' => publicUser(currentUser()),
    ], 201);
} catch (PDOException $error) {
    apiError('That email is already registered.', 409);
}
