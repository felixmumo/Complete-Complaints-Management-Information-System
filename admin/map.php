<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin_login();

$pdo = get_db();

$statusFilter   = $_GET['status'] ?? '';
$categoryFilter = $_GET['category'] ?? '';

$where = [];
$params = [];
if ($statusFilter !== '') { $where[] = 'status = ?'; $params[] = $statusFilter; }
if ($categoryFilter !== '') { $where[] = 'category = ?'; $params[] = $categoryFilter; }
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare(
    "SELECT id, tracking_code, category, description, latitude, longitude, address, status, created_at
     FROM complaints $whereSql ORDER BY created_at DESC"
);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

$categories = $pdo->query("SELECT DISTINCT category FROM complaints ORDER BY category")->fetchAll();

// Shape data for the map (short description only, no reporter info of course)
$mapData = array_map(function ($c) {
    return [
        'id'       => (int) $c['id'],
        'code'     => $c['tracking_code'],
        'category' => $c['category'],
        'summary'  => mb_strimwidth($c['description'], 0, 100, '…'),
        'address'  => $c['address'],
        'lat'      => (float) $c['latitude'],
        'lng'      => (float) $c['longitude'],
        'status'   => $c['status'],
        'statusLabel' => status_label($c['status']),
        'created'  => date('d M Y, H:i', strtotime($c['created_at'])),
    ];
}, $complaints);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Issues Map</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
  #issuesMap { height: 100%; width: 100%; }
  .map-page-wrap { display: flex; flex-direction: column; height: calc(100vh - 61px); }
  .map-toolbar {
    display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
    padding: 12px 20px; background: #fff; border-bottom: 1px solid var(--border);
  }
  .map-toolbar select { width: auto; }
  .map-area { flex: 1; position: relative; }
  .legend {
    position: absolute; bottom: 20px; right: 20px; z-index: 500;
    background: #fff; border: 1px solid var(--border); border-radius: 8px;
    padding: 10px 14px; font-size: 12.5px; box-shadow: 0 1px 4px rgba(0,0,0,.1);
  }
  .legend .row { display: flex; align-items: center; gap: 8px; margin: 3px 0; }
  .legend .dot { width: 11px; height: 11px; border-radius: 50%; display: inline-block; border: 1px solid rgba(0,0,0,.15); }
  .count-pill {
    background: var(--accent-light); color: #1c6c56; border-radius: 20px;
    padding: 3px 12px; font-size: 12.5px; font-weight: 600;
  }
  .leaflet-popup-content { font-size: 13px; min-width: 200px; }
  .leaflet-popup-content a { display: inline-block; margin-top: 6px; font-weight: 600; }
</style>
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

<div class="map-page-wrap">
  <div class="map-toolbar">
    <strong>Issues Map</strong>
    <span class="count-pill"><?= count($mapData) ?> shown</span>

    <form method="GET" style="display:flex; gap:10px; align-items:center; margin-left:auto;">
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
      <button class="btn btn-secondary btn-small" type="submit">Filter</button>
      <a class="btn btn-secondary btn-small" href="map.php">Reset</a>
    </form>
  </div>

  <div class="map-area">
    <div id="issuesMap"></div>
    <div class="legend">
      <div class="row"><span class="dot" style="background:#c98a2c;"></span> Pending</div>
      <div class="row"><span class="dot" style="background:#2a5c9a;"></span> In Progress</div>
      <div class="row"><span class="dot" style="background:#6a3fb5;"></span> Referred</div>
      <div class="row"><span class="dot" style="background:#2e7d6b;"></span> Resolved</div>
      <div class="row"><span class="dot" style="background:#888;"></span> Closed</div>
    </div>
  </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const issues = <?= json_encode($mapData, JSON_UNESCAPED_SLASHES) ?>;

const statusColors = {
  pending:     '#c98a2c',
  in_progress: '#2a5c9a',
  referred:    '#6a3fb5',
  resolved:    '#2e7d6b',
  closed:      '#888888',
};

const map = L.map('issuesMap').setView([-1.286389, 36.817223], 6);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 19,
  attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

const bounds = [];

issues.forEach(issue => {
  const color = statusColors[issue.status] || '#888';

  const dot = L.circleMarker([issue.lat, issue.lng], {
    radius: 8,
    fillColor: color,
    fillOpacity: 0.9,
    color: '#fff',
    weight: 2,
  }).addTo(map);

  dot.bindPopup(`
    <strong>${issue.code}</strong> — ${issue.statusLabel}<br>
    <em>${issue.category}</em><br>
    ${issue.summary}<br>
    <span style="color:#888;">${issue.address ? issue.address : issue.lat.toFixed(4) + ', ' + issue.lng.toFixed(4)}</span><br>
    <span style="color:#888;">${issue.created}</span><br>
    <a href="complaint.php?id=${issue.id}">View details &rarr;</a>
  `);

  bounds.push([issue.lat, issue.lng]);
});

if (bounds.length > 0) {
  map.fitBounds(bounds, { padding: [40, 40], maxZoom: 14 });
} else {
  document.getElementById('issuesMap').insertAdjacentHTML('beforeend',
    '<div style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); color:#888; font-size:14px;">No issues match this filter.</div>'
  );
}
</script>
</body>
</html>
