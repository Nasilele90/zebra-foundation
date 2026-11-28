<?php
/**
 * Private download gate for bonafide certificate PDFs.
 * uploads/certificates/ is blocked from direct web access (.htaccess), so
 * every download passes through here:
 *   - a signed-in admin can download any certificate
 *   - a signed-in student, only certificates on their own account
 */
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/connect.php';
require_once __DIR__ . '/includes/bonafide_helpers.php';

zfms_session_start();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    exit('Not found.');
}

$stmt = $conn->prepare('SELECT file_path, user_id FROM bonafide_certificates WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row || (string) $row['file_path'] === '') {
    http_response_code(404);
    exit('File not found.');
}

$isAdmin = isset($_SESSION['admin_id']);
$isOwner = !$isAdmin && isset($_SESSION['user_id']) && !zfms_student_session_expired()
    && (int) $row['user_id'] === (int) $_SESSION['user_id'];

if (!$isAdmin && !$isOwner) {
    http_response_code(403);
    exit('You are not allowed to download this file.');
}

$real = realpath(__DIR__ . '/' . $row['file_path']);
$base = realpath(__DIR__ . '/uploads/certificates');
if ($real === false || $base === false || strncmp($real, $base, strlen($base)) !== 0) {
    http_response_code(404);
    exit('File missing.');
}

$nice   = preg_replace('/[^A-Za-z0-9 ._-]/', '', 'Bonafide Certificate - ' . zfms_certificate_number($id) . '.pdf');
$inline = isset($_GET['view']) && $_GET['view'] === '1';

header('Content-Type: application/pdf');
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $nice . '"');
header('Content-Length: ' . filesize($real));
header('X-Content-Type-Options: nosniff');
readfile($real);
