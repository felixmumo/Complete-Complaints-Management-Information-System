<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$pdo = get_db();
$complaintId = (int) ($_POST['complaint_id'] ?? 0);
$formAction  = $_POST['form_action'] ?? '';
$performedBy = $_SESSION['admin_username'] ?? 'admin';

$stmt = $pdo->prepare('SELECT * FROM complaints WHERE id = ?');
$stmt->execute([$complaintId]);
$complaint = $stmt->fetch();

if (!$complaint) {
    header('Location: dashboard.php');
    exit;
}

if ($formAction === 'update_status') {
    $newStatus = $_POST['new_status'] ?? '';
    $notes     = trim($_POST['notes'] ?? '');
    $allowed   = ['pending', 'in_progress', 'referred', 'resolved', 'closed'];

    if (!in_array($newStatus, $allowed, true)) {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Invalid status selected.'];
        header('Location: complaint.php?id=' . $complaintId);
        exit;
    }

    $oldStatus = $complaint['status'];

    $pdo->prepare('UPDATE complaints SET status = ? WHERE id = ?')
        ->execute([$newStatus, $complaintId]);

    $pdo->prepare(
        'INSERT INTO complaint_actions (complaint_id, action_type, old_status, new_status, notes, performed_by)
         VALUES (?, "status_change", ?, ?, ?, ?)'
    )->execute([$complaintId, $oldStatus, $newStatus, $notes ?: null, $performedBy]);

    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Status updated to ' . status_label($newStatus) . '.'];
    header('Location: complaint.php?id=' . $complaintId);
    exit;
}

if ($formAction === 'refer') {
    $email = trim($_POST['referred_email'] ?? '');
    $notes = trim($_POST['referral_notes'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Please enter a valid email address to refer this complaint to.'];
        header('Location: complaint.php?id=' . $complaintId);
        exit;
    }

    $oldStatus = $complaint['status'];

    // Move status to "referred"
    $pdo->prepare('UPDATE complaints SET status = "referred" WHERE id = ?')
        ->execute([$complaintId]);

    // Log the referral action
    $pdo->prepare(
        'INSERT INTO complaint_actions (complaint_id, action_type, old_status, new_status, referred_email, notes, performed_by)
         VALUES (?, "referred", ?, "referred", ?, ?, ?)'
    )->execute([$complaintId, $oldStatus, $email, $notes ?: null, $performedBy]);

    // Attempt to send an automatic notification email to the referred party.
    // NOTE: local dev servers (XAMPP/WAMP/MAMP) usually don't have an SMTP
    // relay configured, so mail() may silently fail — see README for how to
    // wire up PHPMailer + SMTP (e.g. Gmail, Mailtrap) if you need real delivery.
    $subject = '[' . APP_NAME . '] Complaint referred to you — ' . $complaint['tracking_code'];
    $body = "A complaint has been referred to you for action.\n\n"
          . "Tracking Code: {$complaint['tracking_code']}\n"
          . "Category: {$complaint['category']}\n"
          . "Location: " . ($complaint['address'] ?: ($complaint['latitude'] . ', ' . $complaint['longitude'])) . "\n\n"
          . "Description:\n{$complaint['description']}\n\n"
          . ($notes ? "Note from admin:\n{$notes}\n\n" : '')
          . "This complaint was submitted anonymously; the reporter's identity is not available.\n";

    $headers = 'From: ' . MAIL_FROM . "\r\n" . 'Content-Type: text/plain; charset=UTF-8';
    @mail($email, $subject, $body, $headers);

    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Complaint referred to ' . $email . ' and status set to Referred.'];
    header('Location: complaint.php?id=' . $complaintId);
    exit;
}

header('Location: complaint.php?id=' . $complaintId);
exit;
