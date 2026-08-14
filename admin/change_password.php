<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin_login();

$pdo = get_db();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM admins WHERE id = ?');
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($current, $admin['password_hash'])) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($new) < 8) {
        $error = 'New password must be at least 8 characters.';
    } elseif ($new !== $confirm) {
        $error = 'New password and confirmation do not match.';
    } else {
        $hash = password_hash($new, PASSWORD_BCRYPT);
        $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([$hash, $admin['id']]);
        $success = 'Password updated successfully.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Change Password</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="topbar">
  <div class="brand">Community<span>Watch</span> Admin</div>
  <nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="map.php">Issues Map</a>
    <a href="change_password.php">Change Password</a>
    <a href="../index.php">Public Site</a>
    <a href="logout.php">Logout</a>
  </nav>
</div>
<div class="container">
  <div class="card login-wrap">
    <h1>Change Password</h1>
    <?php if ($error): ?><div class="error-box"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success-box"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <form method="POST">
      <label style="margin-top:0;">Current password</label>
      <input type="password" name="current_password" required>
      <label>New password</label>
      <input type="password" name="new_password" required minlength="8">
      <label>Confirm new password</label>
      <input type="password" name="confirm_password" required minlength="8">
      <button class="btn btn-primary" type="submit" style="width:100%; margin-top:20px;">Update Password</button>
    </form>
  </div>
</div>
</body>
</html>
