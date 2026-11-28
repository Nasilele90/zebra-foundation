<?php
/**
 * Private download gate for payment slips and receipts.
 * uploads/payment_slips/ and uploads/receipts/ are blocked from direct web
 * access (.htaccess), so every download passes through here:
 *   - a signed-in admin can download any file
 *   - a signed-in student, only files on their own payments
 */
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/connect.php';
require_once __DIR__ . '/includes/payment_helpers.php';

zfms_session_start();

$type = (string) ($_GET['type'] ?? '');
$id   = (int) ($_GET['id'] ?? 0);
if (!in_array($type, ['slip', 'receipt'], true) || $id <= 0) {
    http_response_code(404);
    exit('Not found.');
}

if ($type === 'slip') {
    $stmt = $conn->prepare(
        'SELECT ps.file_path, p.id AS payment_id, p.user_id
         FROM payment_slips ps JOIN payments p ON p.id = ps.payment_id
         WHERE ps.id = ?'
    );
    $baseDir = 'uploads/payment_slips';
} else {
    $stmt = $conn->prepare(
        'SELECT pr.file_path, p.id AS payment_id, p.user_id
         FROM payment_receipts pr JOIN payments p ON p.id = pr.payment_id
         WHERE pr.id = ?'
    );
    $baseDir = 'uploads/receipts';
}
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
$base = realpath(__DIR__ . '/' . $baseDir);
if ($real === false || $base === false || strncmp($real, $base, strlen($base)) !== 0) {
    http_response_code(404);
    exit('File missing.');
}

$ext  = strtolower(pathinfo($real, PATHINFO_EXTENSION));
$mime = [
    'pdf'  => 'application/pdf',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'webp' => 'image/webp',
][$ext] ?? 'application/octet-stream';

$label = $type === 'slip' ? 'University Payment Slip' : 'Payment Receipt';
$nice  = preg_replace('/[^A-Za-z0-9 ._-]/', '', $label . ' - ' . zfms_payment_ref((int) $row['payment_id']) . '.' . $ext);

$inline = isset($_GET['view']) && $_GET['view'] === '1' && $ext === 'pdf';

header('Content-Type: ' . $mime);
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $nice . '"');
header('Content-Length: ' . filesize($real));
header('X-Content-Type-Options: nosniff');
readfile($real);
