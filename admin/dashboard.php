<?php
require_once __DIR__ . '/../includes/auth.php';
dg_start_session();
if (empty($_SESSION['is_admin'])){
  header('Location: login.php');
  exit;
}
require_once __DIR__ . '/../config/database.php';
$pdo = db();

$currentUserStmt = $pdo->prepare('SELECT id, username FROM users WHERE username = ? LIMIT 1');
$currentUserStmt->execute([$_SESSION['user']]);
$currentUser = $currentUserStmt->fetch(PDO::FETCH_ASSOC);
$currentUserId = isset($currentUser['id']) ? (int)$currentUser['id'] : null;

if (!$currentUserId) {
  session_destroy();
  header('Location: login.php');
  exit;
}

$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
  if (isset($_POST['create_user'])){
    $username = trim($_POST['username']);
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'];
    $isAdmin = isset($_POST['is_admin']) ? 1 : 0;
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $message = 'Enter a valid email address.';
    } elseif ($username && $password){
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $stmt = $pdo->prepare('INSERT INTO users (username,email,password,is_admin) VALUES (?, ?, ?, ?)');
      try { $stmt->execute([$username,$email ?: null,$hash,$isAdmin]); $message = 'User created.'; } catch(Exception $e){ $message = 'That username or email is already in use.'; }
    }
  }
  if (isset($_POST['update_member']) && isset($_POST['member_id'])){
    $memberId = (int)$_POST['member_id'];
    $username = trim($_POST['username']);
    $email = strtolower(trim($_POST['email'] ?? ''));
    $isAdmin = isset($_POST['is_admin']) ? 1 : 0;
    $password = $_POST['password'] ?? '';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $message = 'Enter a valid email address.';
    } elseif ($username){
      $fields = ['username' => $username, 'email' => $email ?: null, 'is_admin' => $isAdmin, 'id' => $memberId];
      $sql = 'UPDATE users SET username = :username, email = :email, is_admin = :is_admin';
      if ($password !== ''){
        $sql .= ', password = :password';
        $fields['password'] = password_hash($password, PASSWORD_DEFAULT);
      }
      $sql .= ' WHERE id = :id';
      $stmt = $pdo->prepare($sql);
      try { $stmt->execute($fields); $message = 'Member updated.'; } catch(Exception $e){ $message = 'That username or email is already in use.'; }
    }
  }
  if (isset($_POST['delete_member']) && isset($_POST['member_id'])){
    $memberId = (int)$_POST['member_id'];
    if ($memberId === $currentUserId){
      $message = 'Cannot delete yourself while logged in.';
    } else {
      $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
      $stmt->execute([$memberId]);
      $message = 'Member deleted.';
    }
  }
  if (isset($_POST['change_password'])){
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    if ($newPassword !== $confirmPassword){
      $message = 'New password and confirmation do not match.';
    } else {
      $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
      $stmt->execute([$currentUserId]);
      $userRow = $stmt->fetch(PDO::FETCH_ASSOC);
      if (!$userRow || !password_verify($currentPassword, $userRow['password'])){
        $message = 'Current password is incorrect.';
      } else {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([$hash, $currentUserId]);
        $message = 'Password changed successfully.';
      }
    }
  }
}

$users = $pdo->query('SELECT id,username,email,is_admin FROM users ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
$currentEditId = isset($_GET['edit']) ? (int)$_GET['edit'] : null;
$editUser = null;
if ($currentEditId){
  $stmt = $pdo->prepare('SELECT id,username,email,is_admin FROM users WHERE id = ? LIMIT 1');
  $stmt->execute([$currentEditId]);
  $editUser = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Dashboard</title>
<link rel="stylesheet" href="../styles.css?v=<?= filemtime(__DIR__ . '/../styles.css') ?>"></head><body>
<?php include __DIR__ . '/../includes/header.php'; ?>
<main class="container" style="padding:40px 20px;">
  <h1>Admin Dashboard</h1>
  <?php if ($message): ?><div style="margin-bottom:12px;color:#cdd;"><?= htmlspecialchars($message) ?></div><?php endif; ?>
  <h2>Members</h2>
  <table style="width:100%;color:#eaeaea"><thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Admin</th><th>Actions</th></tr></thead><tbody>
    <?php foreach($users as $u): ?>
      <tr>
        <td><?= $u['id'] ?></td>
        <td><?= htmlspecialchars($u['username']) ?></td>
        <td><?= htmlspecialchars($u['email'] ?: '—') ?></td>
        <td><?= $u['is_admin'] ? 'Yes' : 'No' ?></td>
        <td>
          <a href="dashboard.php?edit=<?= $u['id'] ?>" style="color:#c8b390;">Edit</a>
          <?php if ($u['id'] !== $currentUserId): ?>
            <form method="post" style="display:inline;margin-left:8px;">
              <input type="hidden" name="delete_member" value="1">
              <input type="hidden" name="member_id" value="<?= $u['id'] ?>">
              <button class="btn" type="submit">Delete</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?></tbody></table>

  <?php if ($editUser): ?>
    <h3 style="margin-top:24px">Edit member #<?= $editUser['id'] ?></h3>
    <form method="post">
      <input type="hidden" name="update_member" value="1">
      <input type="hidden" name="member_id" value="<?= $editUser['id'] ?>">
      <label>Username<br><input name="username" value="<?= htmlspecialchars($editUser['username']) ?>" required></label><br><br>
      <label>Email<br><input type="email" name="email" value="<?= htmlspecialchars($editUser['email'] ?? '') ?>"></label><br><br>
      <label>Password<br><input type="password" name="password" placeholder="Leave blank to keep existing"></label><br><br>
      <label><input type="checkbox" name="is_admin" <?= $editUser['is_admin'] ? 'checked' : '' ?>> Admin</label><br><br>
      <button class="btn" type="submit">Save changes</button>
      <a href="dashboard.php" class="btn" style="margin-left:12px;">Cancel</a>
    </form>
  <?php endif; ?>

  <h3 style="margin-top:24px">Create user</h3>
  <form method="post">
    <input type="hidden" name="create_user" value="1">
    <label>Username<br><input name="username" required></label><br><br>
    <label>Email<br><input type="email" name="email"></label><br><br>
    <label>Password<br><input type="password" name="password" required></label><br><br>
    <label><input type="checkbox" name="is_admin"> Grant admin</label><br><br>
    <button class="btn" type="submit">Create</button>
  </form>

  <h3 style="margin-top:24px">Change your password</h3>
  <form method="post">
    <input type="hidden" name="change_password" value="1">
    <label>Current password<br><input type="password" name="current_password" required></label><br><br>
    <label>New password<br><input type="password" name="new_password" required></label><br><br>
    <label>Confirm new password<br><input type="password" name="confirm_password" required></label><br><br>
    <button class="btn" type="submit">Change password</button>
  </form>

  <p style="margin-top:20px"><a href="logout.php">Logout</a></p>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body></html>
