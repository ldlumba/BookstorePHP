<?php
require __DIR__ . '/includes/bootstrap.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = (int) $user['id'];
        flash('Welcome back, ' . $user['name'] . '.');
        redirect($user['role'] === 'admin' ? 'admin.php' : 'shop.php');
    }

    $errors[] = 'Invalid email or password.';
}

pageHeader('Login', 'login');
?>

<main class="auth-page">
  <form class="auth-card" method="post" action="login.php">
    <h1>Login</h1>
    <p class="muted">Use your account to save transactions and unlock membership pricing.</p>

    <?php foreach ($errors as $error): ?>
      <div class="error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <label>
      Email
      <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
    </label>

    <label>
      Password
      <input type="password" name="password" required>
    </label>

    <button type="submit">Login</button>
    <a class="text-link" href="register.php">Create a customer account</a>
  </form>
</main>

<?php pageFooter(); ?>
