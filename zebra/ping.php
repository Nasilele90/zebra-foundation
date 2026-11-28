<?php
/** Presence heartbeat: marks the logged-in student as online. */
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/connect.php';

zfms_session_start();

if (isset($_SESSION['user_id'])) {
    $uid = (int) $_SESSION['user_id'];
    if (zfms_student_session_expired()) {
        // Session hit its 30-minute limit: stop the heartbeat and show them offline.
        $stmt = $conn->prepare("UPDATE users SET status = 'offline' WHERE id = ?");
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $stmt->close();
        session_unset();
        session_destroy();
    } else {
        $stmt = $conn->prepare("UPDATE users SET last_activity = NOW(), status = 'online' WHERE id = ?");
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $stmt->close();
    }
}
