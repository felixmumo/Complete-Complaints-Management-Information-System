<?php

/**
 * Generates a short, human-friendly, unique tracking code such as
 * CMP-7F3K9Q. The user saves this to check status later without ever
 * revealing who they are.
 */
function generate_tracking_code(PDO $pdo): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O/1/I to avoid confusion
    do {
        $code = 'CMP-';
        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $stmt = $pdo->prepare('SELECT id FROM complaints WHERE tracking_code = ?');
        $stmt->execute([$code]);
    } while ($stmt->fetch());

    return $code;
}

function clean(string $value): string
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function require_admin_login(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

function status_label(string $status): string
{
    $map = [
        'pending'     => 'Pending',
        'in_progress' => 'In Progress',
        'referred'    => 'Referred',
        'resolved'    => 'Resolved',
        'closed'      => 'Closed',
    ];
    return $map[$status] ?? ucfirst($status);
}

function status_badge_class(string $status): string
{
    $map = [
        'pending'     => 'badge-pending',
        'in_progress' => 'badge-progress',
        'referred'    => 'badge-referred',
        'resolved'    => 'badge-resolved',
        'closed'      => 'badge-closed',
    ];
    return $map[$status] ?? 'badge-pending';
}
