<?php
require __DIR__ . '/includes/bootstrap.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $isMember = isset($_POST['is_member']) ? 1 : 0;

    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare("
                INSERT INTO users (name, email, password_hash, role, is_member)
                VALUES (?, ?, ?, 'customer', ?)
            ");
            $stmt->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $isMember,
            ]);

            $_SESSION['user_id'] = (int) db()->lastInsertId();
            flash('Account created. You are now logged in.');
            redirect('shop.php');
        } catch (PDOException $error) {
            $errors[] = 'That email is already registered.';
        }
    }
}

pageHeader('Register', 'register');
?>

<main class="auth-page">
  <form class="auth-card" method="post" action="register.php">
    <h1>Create Account</h1>
    <p class="muted">Membership status is stored with your account and applies during checkout.</p>

    <?php foreach ($errors as $error): ?>
      <div class="error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <label>
      Name
      <input type="text" name="name" required value="<?= e($_POST['name'] ?? '') ?>">
    </label>

    <label>
      Email
      <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
    </label>

    <label>
      Password
      <input type="password" name="password" required minlength="6">
    </label>

    <label>
      Confirm Password
      <input type="password" name="confirm_password" required minlength="6">
    </label>

    <label class="checkbox-row">
      <input type="checkbox" name="is_member" checked>
      Enroll as a Book Haven member
    </label>

    <button type="submit">Register</button>
    <a class="text-link" href="login.php">Already have an account?</a>
  </form>
</main>

<?php pageFooter(); ?>
