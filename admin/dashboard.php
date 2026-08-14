<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin_login();

$pdo = get_db();

// ---- Stats ----
$stats = $pdo->query(
    "SELECT status, COUNT(*) AS c FROM complaints GROUP BY status"
)->fetchAll();
$statMap = ['pending' => 0, 'in_progress' => 0, 'referred' => 0, 'resolved' => 0, 'closed' => 0];
foreach ($stats as $s) $statMap[$s['status']] = (int) $s['c'];
$total = array_sum($statMap);

// ---- Filters ----
$statusFilter   = $_GET['status'] ?? '';
$categoryFilter = $_GET['category'] ?? '';
$search         = trim($_GET['q'] ?? '');

$where = [];
$params = [];
if ($statusFilter !== '') { $where[] = 'status = ?'; $params[] = $statusFilter; }
if ($categoryFilter !== '') { $where[] = 'category = ?'; $params[] = $categoryFilter; }
if ($search !== '') {
    $where[] = '(description LIKE ? OR tracking_code LIKE ? OR address LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("SELECT * FROM complaints $whereSql ORDER BY created_at DESC");
$stmt->execute($params);
$complaints = $stmt->fetchAll();

$categories = $pdo->query("SELECT DISTINCT category FROM complaints ORDER BY category")->fetchAll();

// Recent actions (across all complaints) for the activity feed
$recentActions = $pdo->query(
    "SELECT ca.*, c.tracking_code FROM complaint_actions ca
     JOIN complaints c ON c.id = ca.complaint_id
     ORDER BY ca.created_at DESC LIMIT 15"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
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
    <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION['admin_username'], ENT_QUOTES, 'UTF-8') ?>)</a>
  </nav>
</div>

<div class="container wide">
  <h1>Complaints Dashboard</h1>
  <p class="subtitle">All reports are anonymous — no reporter identity is stored anywhere in this system.</p>

  <div class="stats-grid">
    <div class="stat-card"><div class="num"><?= $total ?></div><div class="lbl">Total</div></div>
    <div class="stat-card"><div class="num"><?= $statMap['pending'] ?></div><div class="lbl">Pending</div></div>
    <div class="stat-card"><div class="num"><?= $statMap['in_progress'] ?></div><div class="lbl">In Progress</div></div>
    <div class="stat-card"><div class="num"><?= $statMap['referred'] ?></div><div class="lbl">Referred</div></div>
    <div class="stat-card"><div class="num"><?= $statMap['resolved'] ?></div><div class="lbl">Resolved</div></div>
    <div class="stat-card"><div class="num"><?= $statMap['closed'] ?></div><div class="lbl">Closed</div></div>
  </div>

  <div class="card">
    <h2>All Complaints</h2>
    <form class="filters" method="GET">
      <select name="status">
        <option value="">All statuses</option>
        <?php foreach (['pending','in_progress','referred','resolved','closed'] as $s): ?>
          <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= status_label($s) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="category">
        <option value="">All categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= htmlspecialchars($c['category'], ENT_QUOTES, 'UTF-8') ?>" <?= $categoryFilter === $c['category'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['category'], ENT_QUOTES, 'UTF-8') ?>
          </option>
        <?php endforeach; ?>
      </select>
      <input type="text" name="q" placeholder="Search description, code, address..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
      <button class="btn btn-secondary btn-small" type="submit">Filter</button>
      <a class="btn btn-secondary btn-small" href="dashboard.php">Reset</a>
    </form>

    <table>
      <thead>
        <tr>
          <th>Code</th><th>Category</th><th>Description</th><th>Location</th><th>Status</th><th>Submitted</th><th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$complaints): ?>
          <tr><td colspan="7" style="text-align:center; color:#888;">No complaints found.</td></tr>
        <?php endif; ?>
        <?php foreach ($complaints as $c): ?>
          <tr>
            <td><strong><?= htmlspecialchars($c['tracking_code'], ENT_QUOTES, 'UTF-8') ?></strong></td>
            <td><?= htmlspecialchars($c['category'], ENT_QUOTES, 'UTF-8') ?></td>
            <td style="max-width:280px;"><?= htmlspecialchars(mb_strimwidth($c['description'], 0, 80, '…'), ENT_QUOTES, 'UTF-8') ?></td>
            <td style="max-width:180px;"><?= htmlspecialchars($c['address'] ?: ($c['latitude'].', '.$c['longitude']), ENT_QUOTES, 'UTF-8') ?></td>
            <td><span class="badge <?= status_badge_class($c['status']) ?>"><?= status_label($c['status']) ?></span></td>
            <td><?= date('d M Y H:i', strtotime($c['created_at'])) ?></td>
            <td><a class="btn btn-secondary btn-small" href="complaint.php?id=<?= (int)$c['id'] ?>">View</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h2>Recent Activity (all complaints)</h2>
    <ul class="actions-log">
      <?php foreach ($recentActions as $a): ?>
        <li>
          <div class="when"><?= date('d M Y, H:i', strtotime($a['created_at'])) ?> — <?= htmlspecialchars($a['tracking_code'], ENT_QUOTES, 'UTF-8') ?></div>
          <?php if ($a['action_type'] === 'status_change'): ?>
            Status changed to <strong><?= status_label($a['new_status']) ?></strong>
            <?php if ($a['performed_by']) echo ' by ' . htmlspecialchars($a['performed_by'], ENT_QUOTES, 'UTF-8'); ?>
          <?php elseif ($a['action_type'] === 'referred'): ?>
            Referred to <strong><?= htmlspecialchars($a['referred_email'], ENT_QUOTES, 'UTF-8') ?></strong>
            <?php if ($a['performed_by']) echo ' by ' . htmlspecialchars($a['performed_by'], ENT_QUOTES, 'UTF-8'); ?>
          <?php else: ?>
            Note added<?php if ($a['performed_by']) echo ' by ' . htmlspecialchars($a['performed_by'], ENT_QUOTES, 'UTF-8'); ?>: <?= htmlspecialchars($a['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
      <?php if (!$recentActions): ?><li>No activity yet.</li><?php endif; ?>
    </ul>
  </div>
</div>
</body>
</html>
