<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart_store.php';
require_once __DIR__ . '/config/database.php';

dg_start_session();

if (dg_customer_is_logged_in()) {
    header('Location: account.php');
    exit;
}

$products = require __DIR__ . '/data/products.php';
$errors = [];
$databaseError = null;
$username = '';
$email = '';

try {
    $pdo = db();
} catch (PDOException $exception) {
    $databaseError = 'Customer accounts are temporarily unavailable. Please check the database configuration.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$databaseError) {
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

    if (!dg_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Please submit the form again.';
    }
    if (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $username)) {
        $errors[] = 'Username must be 3–30 characters using letters, numbers, dots, dashes, or underscores.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }
    if ($password !== $passwordConfirmation) {
        $errors[] = 'Password confirmation does not match.';
    }

    if (!$errors) {
        try {
            $statement = $pdo->prepare(
                'INSERT INTO users (username, email, password, is_admin, is_active)
                 VALUES (?, ?, ?, 0, 1)'
            );
            $statement->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);

            $user = [
                'id' => (int) $pdo->lastInsertId(),
                'username' => $username,
                'email' => $email,
            ];
            dg_login_customer($user);
            dg_merge_customer_cart($pdo, $user['id'], $products);

            header('Location: account.php?welcome=1');
            exit;
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                $errors[] = 'That username or email address is already registered.';
            } else {
                $errors[] = 'The account could not be created. Please try again.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#090908">
  <title>Create Account — DG Essentials</title>
  <link rel="stylesheet" href="styles.css?v=<?= filemtime(__DIR__ . '/styles.css') ?>">
</head>
<body id="top">
  <a class="skip-link" href="#main">Skip to content</a>
  <?php include __DIR__ . '/includes/header.php'; ?>

  <main class="container auth-page" id="main">
    <section class="auth-layout" aria-labelledby="register-title">
      <div class="auth-intro">
        <p class="section-marker">Private client / 01</p>
        <h1 id="register-title">Create<br><em>your account.</em></h1>
        <p>Keep your selection connected to your account and return to it from any session.</p>
      </div>

      <div class="auth-panel">
        <p class="auth-panel__eyebrow">New client</p>
        <?php if ($databaseError): ?><div class="form-message form-message--error" role="alert"><?= htmlspecialchars($databaseError) ?></div><?php endif; ?>
        <?php if ($errors): ?>
          <div class="form-message form-message--error" role="alert">
            <?php foreach ($errors as $error): ?><p><?= htmlspecialchars($error) ?></p><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form class="account-form" method="post">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(dg_csrf_token()) ?>">
          <label class="form-field">
            <span>Username</span>
            <input name="username" value="<?= htmlspecialchars($username) ?>" autocomplete="username" minlength="3" maxlength="30" required>
          </label>
          <label class="form-field">
            <span>Email address</span>
            <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" autocomplete="email" maxlength="190" required>
          </label>
          <label class="form-field">
            <span>Password</span>
            <input type="password" name="password" autocomplete="new-password" minlength="8" required>
            <small>Eight characters minimum.</small>
          </label>
          <label class="form-field">
            <span>Confirm password</span>
            <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
          </label>
          <button class="account-submit" type="submit" <?= $databaseError ? 'disabled' : '' ?>>Create account <span aria-hidden="true">→</span></button>
        </form>

        <p class="auth-switch">Already registered? <a href="login.php">Sign in</a></p>
      </div>
    </section>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
