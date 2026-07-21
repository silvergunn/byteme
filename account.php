<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart_store.php';
require_once __DIR__ . '/config/database.php';

dg_start_session();

if (!dg_customer_is_logged_in()) {
    header('Location: login.php');
    exit;
}

$products = require __DIR__ . '/data/products.php';
$message = isset($_GET['welcome']) ? 'Your account is ready. Your current bag has been saved.' : null;
$error = null;

try {
    $pdo = db();
    $customer = dg_current_customer($pdo);
} catch (PDOException $exception) {
    $customer = null;
    $error = 'Your account could not be loaded. Please check the database connection.';
}

if (!$customer && !$error) {
    dg_logout_customer();
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $customer) {
    if (!dg_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please submit the form again.';
    } elseif (isset($_POST['change_password'])) {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');

        $statement = $pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $statement->execute([(int) $customer['id']]);
        $passwordHash = $statement->fetchColumn();

        if (!$passwordHash || !password_verify($currentPassword, $passwordHash)) {
            $error = 'Your current password is incorrect.';
        } elseif (strlen($newPassword) < 8) {
            $error = 'Your new password must contain at least 8 characters.';
        } elseif ($newPassword !== $confirmation) {
            $error = 'The new password confirmation does not match.';
        } else {
            $statement = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $statement->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int) $customer['id']]);
            $message = 'Your password has been updated.';
        }
    }
}

$cart = dg_session_cart($products);
$cartCount = dg_cart_count($cart);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#090908">
  <title>Your Account — DG Essentials</title>
  <link rel="stylesheet" href="styles.css?v=<?= filemtime(__DIR__ . '/styles.css') ?>">
</head>
<body id="top">
  <a class="skip-link" href="#main">Skip to content</a>
  <?php include __DIR__ . '/includes/header.php'; ?>

  <main class="container account-page" id="main">
    <header class="account-hero">
      <p class="section-marker">Private client / Account</p>
      <h1>Hello,<br><em><?= htmlspecialchars($customer['username'] ?? ($_SESSION['user'] ?? 'client')) ?>.</em></h1>
      <p>Your personal selection follows you between visits.</p>
    </header>

    <?php if ($message): ?><div class="form-message form-message--success" role="status"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="form-message form-message--error" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="account-grid">
      <section class="account-card account-card--bag">
        <p class="account-card__index">01 / Saved bag</p>
        <strong><?= str_pad((string) $cartCount, 2, '0', STR_PAD_LEFT) ?></strong>
        <h2><?= $cartCount === 1 ? 'piece selected' : 'pieces selected' ?></h2>
        <p>Your bag is stored with this account and will return the next time you sign in.</p>
        <a class="account-card__link" href="cart.php">View your bag <span aria-hidden="true">→</span></a>
      </section>

      <section class="account-card">
        <p class="account-card__index">02 / Client details</p>
        <dl class="account-details">
          <div><dt>Username</dt><dd><?= htmlspecialchars($customer['username'] ?? '') ?></dd></div>
          <div><dt>Email</dt><dd><?= htmlspecialchars($customer['email'] ?? '') ?></dd></div>
          <div><dt>Client since</dt><dd><?= !empty($customer['created_at']) ? htmlspecialchars(date('d M Y', strtotime($customer['created_at']))) : '—' ?></dd></div>
        </dl>
      </section>

      <section class="account-card account-card--security">
        <p class="account-card__index">03 / Security</p>
        <h2>Change password</h2>
        <form class="account-form account-form--compact" method="post">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(dg_csrf_token()) ?>">
          <input type="hidden" name="change_password" value="1">
          <label class="form-field"><span>Current password</span><input type="password" name="current_password" autocomplete="current-password" required></label>
          <label class="form-field"><span>New password</span><input type="password" name="new_password" autocomplete="new-password" minlength="8" required></label>
          <label class="form-field"><span>Confirm new password</span><input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required></label>
          <button class="account-submit" type="submit">Update password <span aria-hidden="true">→</span></button>
        </form>
      </section>
    </div>

    <form class="account-signout" method="post" action="logout.php">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(dg_csrf_token()) ?>">
      <button type="submit">Sign out of this account</button>
    </form>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>

