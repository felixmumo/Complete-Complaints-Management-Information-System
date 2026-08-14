<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$complaint = null;
$actions = [];
$notFound = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($_POST['tracking_code'] ?? ''));
    if ($code !== '') {
        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT * FROM complaints WHERE tracking_code = ?');
        $stmt->execute([$code]);
        $complaint = $stmt->fetch();

        if ($complaint) {
            $stmt2 = $pdo->prepare(
                'SELECT * FROM complaint_actions WHERE complaint_id = ? ORDER BY created_at ASC'
            );
            $stmt2->execute([$complaint['id']]);
            $actions = $stmt2->fetchAll();
        } else {
            $notFound = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Track Complaint</title>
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
  <div class="card">
    <h1>Track a Complaint</h1>
    <p class="subtitle">Enter the tracking code you received when you submitted your report.</p>

    <?php if ($notFound): ?>
      <div class="error-box">No complaint found with that tracking code. Please check it and try again.</div>
    <?php endif; ?>

    <form method="POST" style="display:flex; gap:10px; align-items:flex-end;">
      <div style="flex:1;">
        <label style="margin-top:0;">Tracking code</label>
        <input type="text" name="tracking_code" placeholder="CMP-XXXXXX"
               value="<?= isset($_POST['tracking_code']) ? htmlspecialchars($_POST['tracking_code'], ENT_QUOTES, 'UTF-8') : '' ?>" required>
      </div>
      <button class="btn btn-primary" type="submit" style="height:42px;">Check Status</button>
    </form>
  </div>

  <?php if ($complaint): ?>
  <div class="card">
    <h2>Complaint <?= htmlspecialchars($complaint['tracking_code'], ENT_QUOTES, 'UTF-8') ?>
      <span class="badge <?= status_badge_class($complaint['status']) ?>"><?= status_label($complaint['status']) ?></span>
    </h2>
    <p><strong>Category:</strong> <?= htmlspecialchars($complaint['category'], ENT_QUOTES, 'UTF-8') ?></p>
    <p><strong>Description:</strong><br><?= nl2br(htmlspecialchars($complaint['description'], ENT_QUOTES, 'UTF-8')) ?></p>
    <p><strong>Location:</strong> <?= htmlspecialchars($complaint['address'] ?: ($complaint['latitude'].', '.$complaint['longitude']), ENT_QUOTES, 'UTF-8') ?></p>
    <p><strong>Submitted:</strong> <?= date('d M Y, H:i', strtotime($complaint['created_at'])) ?></p>

    <h3 style="margin-top:20px;">Activity</h3>
    <ul class="actions-log">
      <?php foreach ($actions as $a): ?>
        <li>
          <div class="when"><?= date('d M Y, H:i', strtotime($a['created_at'])) ?></div>
          <?php if ($a['action_type'] === 'status_change'): ?>
            Status updated to <strong><?= status_label($a['new_status']) ?></strong>
            <?php if (!empty($a['notes'])): ?> — <?= htmlspecialchars($a['notes'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
          <?php elseif ($a['action_type'] === 'referred'): ?>
            This complaint was <strong>referred</strong> to the relevant office for action.
          <?php else: ?>
            <?= htmlspecialchars($a['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
</div>
</body>
</html>
