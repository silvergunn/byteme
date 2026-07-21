<?php
require_once __DIR__ . '/../includes/auth.php';
dg_start_session();
require_once __DIR__ . '/../config/database.php';

$error = null;
$databaseError = null;

try {
  $pdo = db();
} catch (PDOException $exception) {
  $databaseError = 'The admin database is unavailable. Check that MySQL is running and the dg_essentials database has been imported.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$databaseError){
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';
  $stmt = $pdo->prepare('SELECT id, username, password, is_admin FROM users WHERE username = ? AND is_active = 1 LIMIT 1');
  $stmt->execute([$username]);
  $user = $stmt->fetch();
  if ($user && (int)$user['is_admin'] === 1 && password_verify($password, $user['password'])){
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user'] = $user['username'];
    $_SESSION['is_admin'] = 1;
    header('Location: dashboard.php');
    exit;
  } else {
    $error = 'Invalid administrator credentials.';
  }
}
?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Login</title>
<link rel="stylesheet" href="../styles.css?v=<?= filemtime(__DIR__ . '/../styles.css') ?>"></head><body>
<div class="container" style="padding:40px 20px;max-width:420px;margin:40px auto;background:var(--card);border-radius:10px;">
  <h2 style="margin-top:0">Admin Login</h2>
  <?php if ($databaseError): ?><div style="color:#ffb3b3;margin-bottom:12px"><?= htmlspecialchars($databaseError) ?></div><?php endif; ?>
  <?php if ($error): ?><div style="color:#ffb3b3;margin-bottom:12px"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="post">
    <label>Username<br><input name="username" autocomplete="username" required></label><br><br>
    <label>Password<br><input type="password" name="password" autocomplete="current-password" required></label><br><br>
    <button class="btn" type="submit" <?= $databaseError ? 'disabled' : '' ?>>Log in</button>
  </form>
  <p style="margin-top:12px"><a href="../index.php">Return to site</a></p>
</div>
</body></html>
