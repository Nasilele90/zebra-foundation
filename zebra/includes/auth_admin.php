<?php
/**
 * Admin auth guard. Include at the top of every admin page.
 * Preserves the original session contract: $_SESSION['admin_email'], $_SESSION['admin_id'].
 * Preserves the original logout contract: ?logout=1
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/connect.php';

zfms_session_start();

if (isset($_GET['logout'])) {
    zf_session_destroy();
    header('Location: admin_login.php');
    exit;
}

if (!isset($_SESSION['admin_email'], $_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

/* Idle / maximum session age — an unattended console signs itself out. */
if (zfms_admin_session_expired()) {
    zf_session_destroy();
    header('Location: admin_login.php?expired=1');
    exit;
}
$_SESSION['admin_last_seen'] = time();

/* Admin pages hold personal data — never let the browser or a proxy cache
   them (stops "Back" showing a page after sign-out on a shared computer). */
header('Cache-Control: no-store, no-cache, must-revalidate, private');
header('Pragma: no-cache');

$admin_email = (string) $_SESSION['admin_email'];
$admin_id    = (int) $_SESSION['admin_id'];

/* Profile photo for the sidebar/topbar avatar. prepare() returns false while
   the photo column doesn't exist yet (first deploy), leaving the initials. */
$admin_photo = '';
if ($stmt = $conn->prepare('SELECT photo FROM admin_users WHERE id = ?')) {
    $stmt->bind_param('i', $admin_id);
    if ($stmt->execute() && ($row = $stmt->get_result()->fetch_assoc())) {
        $admin_photo = (string) ($row['photo'] ?? '');
    }
    $stmt->close();
}

csrf_require();
