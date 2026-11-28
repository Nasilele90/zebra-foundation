<?php
/**
 * Private download gate for the supporting-documents PDF attached to a
 * scholarship application (passports, visas, certificates, bank papers).
 * PDFs in uploads/ are blocked from direct web access (uploads/.htaccess),
 * so every download passes through here:
 *   - a signed-in admin can open any application's document
 *   - a signed-in student, only the document on their own application
 */
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/connect.php';

zfms_session_start();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    exit('Not found.');
}

$stmt = $conn->prepare('SELECT id, user_id, document_path FROM student_applications WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$app = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$app || trim((string) $app['document_path']) === '') {
    http_response_code(404);
    exit('No document on file.');
}

$isAdmin = isset($_SESSION['admin_id']) && !zfms_admin_session_expired();
$isOwner = !$isAdmin && isset($_SESSION['user_id']) && !zfms_student_session_expired()
    && $app['user_id'] !== null && (int) $app['user_id'] === (int) $_SESSION['user_id'];

if (!$isAdmin && !$isOwner) {
    http_response_code(403);
    exit('You are not allowed to open this file.');
}

/* Stored value may be "name.pdf" or "uploads/name.pdf" — only the basename is trusted. */
$real = realpath(__DIR__ . '/uploads/' . basename((string) $app['document_path']));
$base = realpath(__DIR__ . '/uploads');
if ($real === false || $base === false || dirname($real) !== $base || !is_file($real)) {
    http_response_code(404);
    exit('File missing.');
}

$ext  = strtolower(pathinfo($real, PATHINFO_EXTENSION));
$mime = ['pdf' => 'application/pdf', 'doc' => 'application/msword',
         'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'][$ext] ?? 'application/octet-stream';
$nice = 'Application ZF-' . str_pad((string) $app['id'], 6, '0', STR_PAD_LEFT) . ' - documents.' . preg_replace('/[^a-z0-9]/', '', $ext);

header('Content-Type: ' . $mime);
header('Content-Disposition: ' . ($ext === 'pdf' ? 'inline' : 'attachment') . '; filename="' . $nice . '"');
header('Content-Length: ' . filesize($real));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($real);
