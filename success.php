<?php
session_start();
$code = $_SESSION['last_tracking_code'] ?? null;
unset($_SESSION['last_tracking_code']);
if (!$code) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Complaint Submitted</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="topbar">
  <div class="brand">Community<span>Watch</span></div>
  <nav>
    <a href="index.php">Report Issue</a>
    <a href="track.php">Track Complaint</a>
    <a href="admin/login.php">Admin Login</a>
  </nav>
</div>
<div class="container">
  <div class="card tracking-box">
    <h2 style="color:#fff;">✅ Your complaint was submitted anonymously</h2>
    <p>Save this tracking code — it's the only way to check your complaint's status later.
       We do not keep any record of who you are.</p>
    <div class="tracking-code"><?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?></div>
    <p style="font-size:13px; opacity:.85;">Write it down or screenshot this page now.</p>
  </div>
  <div class="card" style="text-align:center;">
    <a href="track.php" class="btn btn-primary">Track this complaint</a>
    <a href="index.php" class="btn btn-secondary">Report another issue</a>
  </div>
</div>
</body>
</html>
