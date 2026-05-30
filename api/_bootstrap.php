<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

ini_set('display_errors', '0');

set_exception_handler(function (Throwable $error): void {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => false,
        'error' => 'Server error. Check deployment logs and database connection settings.',
    ]);
    exit;
});

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowedOrigin = getenv('CORS_ALLOWED_ORIGIN') ?: '';

if ($allowedOrigin !== '' && $origin === $allowedOrigin) {
    header('Access-Control-Allow-Origin: ' . $allowedOrigin);
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
}

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function jsonInput(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function jsonResponse(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function apiError(string $message, int $status = 400): never
{
    jsonResponse(['ok' => false, 'error' => $message], $status);
}

function requireApiUser(): array
{
    $user = currentUser();
    if (!$user) {
        apiError('Authentication required.', 401);
    }

    return $user;
}

function requireApiAdmin(): array
{
    $user = requireApiUser();
    if ($user['role'] !== 'admin') {
        apiError('Admin access required.', 403);
    }

    return $user;
}

function publicUser(?array $user): ?array
{
    if (!$user) {
        return null;
    }

    return [
        'id' => (int) $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'isMember' => (int) $user['is_member'] === 1,
    ];
}

function publicBook(array $book): array
{
    $details = bookstoreDetailsFor($book['title']);

    return [
        'id' => (int) $book['id'],
        'category' => $book['category'],
        'title' => $book['title'],
        'author' => $book['author'],
        'price' => (float) $book['price'],
        'imageUrl' => $book['image_url'],
        'overview' => $details['overview'],
        'tagline' => $details['tagline'],
        'isNewRelease' => (int) $book['is_new_release'] === 1,
        'isBestseller' => (int) $book['is_bestseller'] === 1,
    ];
}

function publicOrder(array $order): array
{
    return [
        'id' => (int) $order['id'],
        'userId' => (int) $order['user_id'],
        'subtotal' => (float) $order['subtotal'],
        'discountRate' => (float) $order['discount_rate'],
        'total' => (float) $order['total'],
        'payment' => (float) $order['payment'],
        'changeDue' => (float) $order['change_due'],
        'createdAt' => $order['created_at'],
        'customerName' => $order['name'] ?? null,
        'customerEmail' => $order['email'] ?? null,
    ];
}
