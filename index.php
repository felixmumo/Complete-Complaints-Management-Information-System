<?php
require_once __DIR__ . '/includes/functions.php';
session_start();
$formErrors = $_SESSION['form_errors'] ?? [];
$old = $_SESSION['old'] ?? [];
unset($_SESSION['form_errors'], $_SESSION['old']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Report a Complaint — Anonymous</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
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
    <h1>Report a Complaint</h1>
    <p class="subtitle">Tell us what's wrong and where. Your report is submitted anonymously.</p>

    <div class="anon-banner">
      <span>🔒</span>
      <div>
        <strong>Your identity is never collected.</strong>
        We do not ask for your name, email, phone number, or IP address. When you submit,
        you'll receive a private tracking code — save it to check the status of your report later.
        Nobody, including our administrators, can trace this report back to you.
      </div>
    </div>

    <div id="formErrorBox" class="error-box" style="<?= $formErrors ? '' : 'display:none;' ?>">
      <?php foreach ($formErrors as $e) echo htmlspecialchars($e, ENT_QUOTES, 'UTF-8') . '<br>'; ?>
    </div>

    <form id="complaintForm" method="POST" action="submit.php">
      <?php $oldCategory = $old['category'] ?? ''; ?>
      <label>Category <span class="req">*</span></label>
      <select name="category" id="category" required>
        <option value="">-- Select a category --</option>
        <?php foreach ([
          'Road & Infrastructure','Water & Sanitation','Electricity','Waste Management',
          'Public Safety / Security','Corruption / Misconduct','Environment','Noise / Nuisance','Other'
        ] as $opt): ?>
          <option value="<?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?>" <?= $oldCategory === $opt ? 'selected' : '' ?>><?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
      </select>

      <label>Description of the complaint <span class="req">*</span></label>
      <textarea name="description" id="description" required minlength="10"
        placeholder="Describe the issue in as much detail as possible..."><?= htmlspecialchars($old['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

      <label>Location <span class="req">*</span></label>
      <div class="help">
        We've tried to detect your current location automatically. Drag the pin on the map
        if it isn't quite right, or click anywhere on the map to reposition it.
      </div>
      <div id="map"></div>
      <div id="locStatus" class="loc-status">📍 Detecting your location…</div>

      <input type="hidden" name="latitude" id="latitude">
      <input type="hidden" name="longitude" id="longitude">
      <input type="hidden" name="address" id="address">

      <div class="actions-row">
        <button type="submit" class="btn btn-primary" id="submitBtn" disabled>Submit Complaint Anonymously</button>
        <a href="track.php" class="btn btn-secondary">Already reported? Track status</a>
      </div>
    </form>
  </div>

  <p class="footer-note">Location data is only used to show WHERE the issue is happening — it is never linked to who reported it.</p>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/js/map.js"></script>
</body>
</html>
