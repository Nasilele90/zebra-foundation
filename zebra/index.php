<?php
/**
 * ZFMS entry point.
 * Logged-in students land on their dashboard; everyone else goes to sign-in.
 */
require_once __DIR__ . '/includes/helpers.php';
zfms_session_start();   // same hardened cookie settings as the rest of the portal

if (isset($_SESSION['user_email'], $_SESSION['user_id'])) {
    header('Location: student.php');
} elseif (isset($_SESSION['admin_email'], $_SESSION['admin_id'])) {
    header('Location: admin_dashboard.php');
} else {
    header('Location: User.php');
}
exit;
