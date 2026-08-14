<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin_login();

$pdo = get_db();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM complaints WHERE id = ?');
$stmt->execute([$id]);
$complaint = $stmt->fetch();

if (!$complaint) {
    header('Location: dashboard.php');
    exit;
}

$stmt2 = $pdo->prepare('SELECT * FROM complaint_actions WHERE complaint_id = ? ORDER BY created_at DESC');
$stmt2->execute([$id]);
$actions = $stmt2->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Complaint <?= htmlspecialchars($complaint['tracking_code'], ENT_QUOTES, 'UTF-8') ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body>
<div class="topbar">
  <div class="brand">Community<span>Watch</span> Admin</div>
  <nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="map.php">Issues Map</a>
    <a href="change_password.php">Change Password</a>
    <a href="../index.php">Public Site</a>
    <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION['admin_username'], ENT_QUOTES, 'UTF-8') ?>)</a>
  </nav>
</div>

<div class="container wide">
  <p><a href="dashboard.php">&larr; Back to dashboard</a></p>

  <?php if ($flash): ?>
    <div class="<?= $flash['type'] === 'error' ? 'error-box' : 'success-box' ?>"><?= htmlspecialchars($flash['msg'], ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>

  <div class="card">
    <h1><?= htmlspecialchars($complaint['tracking_code'], ENT_QUOTES, 'UTF-8') ?>
      <span class="badge <?= status_badge_class($complaint['status']) ?>"><?= status_label($complaint['status']) ?></span>
    </h1>
    <p><strong>Category:</strong> <?= htmlspecialchars($complaint['category'], ENT_QUOTES, 'UTF-8') ?></p>
    <p><strong>Submitted:</strong> <?= date('d M Y, H:i', strtotime($complaint['created_at'])) ?></p>
    <p><strong>Description:</strong><br><?= nl2br(htmlspecialchars($complaint['description'], ENT_QUOTES, 'UTF-8')) ?></p>
    <p><strong>Location:</strong> <?= htmlspecialchars($complaint['address'] ?: 'No address label captured', ENT_QUOTES, 'UTF-8') ?>
       (<?= $complaint['latitude'] ?>, <?= $complaint['longitude'] ?>)</p>
    <div id="map" class="mini-map"></div>
    <p class="help" style="margin-top:8px;">This report contains no reporter-identifying information. This is by design, to protect the anonymity of the complainant.</p>
  </div>

  <div class="card">
    <h2>Update Status</h2>
    <form method="POST" action="actions.php">
      <input type="hidden" name="complaint_id" value="<?= (int) $complaint['id'] ?>">
      <input type="hidden" name="form_action" value="update_status">
      <label style="margin-top:0;">New status</label>
      <select name="new_status" required>
        <?php foreach (['pending','in_progress','referred','resolved','closed'] as $s): ?>
          <option value="<?= $s ?>" <?= $complaint['status'] === $s ? 'selected' : '' ?>><?= status_label($s) ?></option>
        <?php endforeach; ?>
      </select>
      <label>Note (optional)</label>
      <textarea name="notes" placeholder="Add any context about this status change..."></textarea>
      <div class="actions-row">
        <button class="btn btn-primary" type="submit">Save Status</button>
      </div>
    </form>
  </div>

  <div class="card">
    <h2>Refer This Complaint</h2>
    <p class="help">Refer this issue to the relevant department or official. You'll be asked to enter the
       email address of the person or office it's being referred to; the status will automatically move to "Referred".</p>
    <form method="POST" action="actions.php">
      <input type="hidden" name="complaint_id" value="<?= (int) $complaint['id'] ?>">
      <input type="hidden" name="form_action" value="refer">
      <label style="margin-top:0;">Referred-to email address <span class="req">*</span></label>
      <input type="email" name="referred_email" placeholder="e.g. water.dept@county.gov" required>
      <label>Note to include (optional)</label>
      <textarea name="referral_notes" placeholder="Any instructions or context for the recipient..."></textarea>
      <div class="actions-row">
        <button class="btn btn-primary" type="submit">Refer Complaint</button>
      </div>
    </form>
  </div>

  <div class="card">
    <h2>Full Action History</h2>
    <ul class="actions-log">
      <?php foreach ($actions as $a): ?>
        <li>
          <div class="when"><?= date('d M Y, H:i', strtotime($a['created_at'])) ?></div>
          <?php if ($a['action_type'] === 'status_change'): ?>
            Status changed to <strong><?= status_label($a['new_status']) ?></strong>
            <?php if ($a['performed_by']) echo ' by ' . htmlspecialchars($a['performed_by'], ENT_QUOTES, 'UTF-8'); ?>
            <?php if (!empty($a['notes'])): ?><br><?= htmlspecialchars($a['notes'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
          <?php elseif ($a['action_type'] === 'referred'): ?>
            Referred to <strong><?= htmlspecialchars($a['referred_email'], ENT_QUOTES, 'UTF-8') ?></strong>
            <?php if ($a['performed_by']) echo ' by ' . htmlspecialchars($a['performed_by'], ENT_QUOTES, 'UTF-8'); ?>
            <?php if (!empty($a['notes'])): ?><br><?= htmlspecialchars($a['notes'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
          <?php else: ?>
            Note<?php if ($a['performed_by']) echo ' by ' . htmlspecialchars($a['performed_by'], ENT_QUOTES, 'UTF-8'); ?>: <?= htmlspecialchars($a['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
  const lat = <?= json_encode((float) $complaint['latitude']) ?>;
  const lng = <?= json_encode((float) $complaint['longitude']) ?>;
  const map = L.map('map').setView([lat, lng], 15);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap contributors'
  }).addTo(map);
  L.marker([lat, lng]).addTo(map);
</script>
</body>
</html>
