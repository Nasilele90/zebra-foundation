<?php
/**
 * Student's own bonafide certificates: view, download, print, and history.
 */
require_once __DIR__ . '/includes/auth_student.php';
require_once __DIR__ . '/includes/ui.php';
require_once __DIR__ . '/includes/bonafide_helpers.php';

$uid = (int) $student['id'];

$stmt = $conn->prepare('SELECT * FROM bonafide_certificates WHERE user_id = ? ORDER BY id DESC');
$stmt->bind_param('i', $uid);
$stmt->execute();
$res = $stmt->get_result();
$certs = [];
while ($r = $res->fetch_assoc()) {
    $certs[] = $r;
}
$stmt->close();

$activeCount = count(array_filter($certs, static fn ($c) => $c['status'] === 'Active'));

$name = trim($student['first_name'] . ' ' . $student['last_name']);

/* Page layout lives in includes/views/student_bonafide.php */
require __DIR__ . '/includes/views/student_bonafide.php';
