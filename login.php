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
$error = null;
$databaseError = null;
$identity = '';

try {
    $pdo = db();
} catch (PDOException $exception) {
    $databaseError = 'Customer accounts are temporarily unavailable. Please check the database configuration.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$databaseError) {
    $identity = trim((string) ($_POST['identity'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!dg_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please submit the form again.';
    } else {
        $statement = $pdo->prepare(
            'SELECT id, username, email, password, is_admin
             FROM users
             WHERE (username = ? OR email = ?) AND is_active = 1
             LIMIT 1'
        );
        $statement->execute([$identity, strtolower($identity)]);
        $user = $statement->fetch();

        if ($user && password_verify($password, $user['password']) && (int) $user['is_admin'] === 0) {
            dg_login_customer($user);
            dg_merge_customer_cart($pdo, (int) $user['id'], $products);
            header('Location: account.php');
            exit;
        }

        $error = $user && (int) $user['is_admin'] === 1
            ? 'Administrator accounts must use the private studio sign-in.'
            : 'The username, email, or password is incorrect.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#090908">
  <title>Client Sign In — DG Essentials</title>
  <link rel="stylesheet" href="styles.css?v=<?= filemtime(__DIR__ . '/styles.css') ?>">
</head>
<body id="top">
  <a class="skip-link" href="#main">Skip to content</a>
  <?php include __DIR__ . '/includes/header.php'; ?>

  <main class="container auth-page" id="main">
    <section class="auth-layout" aria-labelledby="login-title">
      <div class="auth-intro">
        <p class="section-marker">Private client / 02</p>
        <h1 id="login-title">Welcome<br><em>back.</em></h1>
        <p>Sign in to recover your saved selection and continue where you left off.</p>
      </div>

      <div class="auth-panel">
        <p class="auth-panel__eyebrow">Client sign in</p>
        <?php if ($databaseError): ?><div class="form-message form-message--error" role="alert"><?= htmlspecialchars($databaseError) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="form-message form-message--error" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <form class="account-form" method="post">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(dg_csrf_token()) ?>">
          <label class="form-field">
            <span>Username or email</span>
            <input name="identity" value="<?= htmlspecialchars($identity) ?>" autocomplete="username" required autofocus>
          </label>
          <label class="form-field">
            <span>Password</span>
            <input type="password" name="password" autocomplete="current-password" required>
          </label>
          <button class="account-submit" type="submit" <?= $databaseError ? 'disabled' : '' ?>>Sign in <span aria-hidden="true">→</span></button>
        </form>

        <div class="auth-links">
          <p class="auth-switch">New to DG? <a href="register.php">Create an account</a></p>
          <a class="private-link" href="admin/login.php">Private studio / Admin</a>
        </div>
      </div>
    </section>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>

