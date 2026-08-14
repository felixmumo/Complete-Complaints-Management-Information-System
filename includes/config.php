<?php
/**
 * ============================================================
 *  EDIT THESE VALUES to match your MySQL / phpMyAdmin setup
 * ============================================================
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'complaint_system');
define('DB_USER', 'root');       // change to your MySQL username
define('DB_PASS', '');           // change to your MySQL password

// Used to build tracking-code lookup / referral emails, etc.
define('APP_NAME', 'Community Complaint Reporting System');

// From-address used when the system emails a referral. Most local
// XAMPP/WAMP/MAMP setups don't have a real mail server configured -
// see README.md for how to test this with Mailtrap/PHPMailer if needed.
define('MAIL_FROM', 'no-reply@complaints.local');
