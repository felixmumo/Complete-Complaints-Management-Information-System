<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$category    = trim($_POST['category'] ?? '');
$description = trim($_POST['description'] ?? '');
$latitude    = $_POST['latitude'] ?? '';
$longitude   = $_POST['longitude'] ?? '';
$address     = trim($_POST['address'] ?? '');

$errors = [];
if ($category === '') $errors[] = 'Category is required.';
if (strlen($description) < 10) $errors[] = 'Please provide a more detailed description (at least 10 characters).';
if ($latitude === '' || $longitude === '' || !is_numeric($latitude) || !is_numeric($longitude)) {
    $errors[] = 'A valid location is required. Please select a point on the map.';
}

if (!empty($errors)) {
    // Send the user back with the errors; we deliberately do NOT log any
    // identifying info even on failed submissions.
    session_start();
    $_SESSION['form_errors'] = $errors;
    $_SESSION['old'] = ['category' => $category, 'description' => $description];
    header('Location: index.php');
    exit;
}

$pdo = get_db();
$trackingCode = generate_tracking_code($pdo);

$stmt = $pdo->prepare(
    'INSERT INTO complaints (tracking_code, category, description, latitude, longitude, address, status)
     VALUES (?, ?, ?, ?, ?, ?, "pending")'
);
$stmt->execute([
    $trackingCode,
    $category,
    $description,
    (float) $latitude,
    (float) $longitude,
    $address !== '' ? $address : null,
]);

$complaintId = (int) $pdo->lastInsertId();

// Log the creation as the first action in the audit trail
$log = $pdo->prepare(
    'INSERT INTO complaint_actions (complaint_id, action_type, old_status, new_status, notes)
     VALUES (?, "status_change", NULL, "pending", "Complaint submitted anonymously.")'
);
$log->execute([$complaintId]);

session_start();
$_SESSION['last_tracking_code'] = $trackingCode;
header('Location: success.php');
exit;
