<?php
/**
 * Student auth guard. Include at the top of every student page.
 * Preserves the original session contract: $_SESSION['user_email'], $_SESSION['user_id'].
 * Preserves the original logout contract: ?logout=student
 * Exposes $student (row from users) for the layout and page content.
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/connect.php';

zfms_session_start();

if (!isset($_SESSION['user_email'], $_SESSION['user_id'])) {
    header('Location: User.php');
    exit;
}

/* Sessions last 30 minutes from sign-in — after that, force a fresh sign-in.
   Sessions with "remember me" ticked are exempt. */
if (zfms_student_session_expired()) {
    $uid  = (int) $_SESSION['user_id'];
    $stmt = $conn->prepare("UPDATE users SET status = 'offline' WHERE id = ?");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $stmt->close();
    zf_session_destroy();
    header('Location: User.php?expired=1');
    exit;
}

if (isset($_GET['logout']) && $_GET['logout'] === 'student') {
    $uid = (int) $_SESSION['user_id'];
    $stmt = $conn->prepare("UPDATE users SET status = 'offline', last_activity = NOW() WHERE id = ?");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $stmt->close();
    zf_session_destroy();
    header('Location: User.php');
    exit;
}

$stmt = $conn->prepare('SELECT id, first_name, last_name, email, country, dob, photo FROM users WHERE email = ?');
$stmt->bind_param('s', $_SESSION['user_email']);
$stmt->execute();
$res = $stmt->get_result();
$student = $res->fetch_assoc();
$stmt->close();

if (!$student) {
    zf_session_destroy();
    header('Location: User.php');
    exit;
}

$_SESSION['user_id'] = (int) $student['id'];

csrf_require();
