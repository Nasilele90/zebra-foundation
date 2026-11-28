<?php
/**
 * Download gate for scholarship attachments (official guidelines, brochures,
 * application forms). Files live in uploads/scholarship_docs/, which denies
 * all direct web access, so every download passes through here:
 *   - attachments of a PUBLISHED scholarship: anyone (they are public info)
 *   - attachments of a draft: signed-in admins only (for preview)
 */
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/connect.php';

zfms_session_start();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    exit('Not found.');
}

$stmt = $conn->prepare('SELECT a.file_path, a.label, s.status
                        FROM scholarship_attachments a JOIN scholarships s ON s.id = a.scholarship_id
                        WHERE a.id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$isAdmin = isset($_SESSION['admin_id']) && !zfms_admin_session_expired();
if (!$row || ($row['status'] !== 'published' && !$isAdmin)) {
    http_response_code(404);
    exit('File not found.');
}

$real = realpath(__DIR__ . '/' . $row['file_path']);
$base = realpath(__DIR__ . '/uploads/scholarship_docs');
if ($real === false || $base === false || dirname($real) !== $base || !is_file($real)) {
    http_response_code(404);
    exit('File missing.');
}

$nice = preg_replace('/[^A-Za-z0-9 ._-]/', '', mb_substr((string) $row['label'], 0, 80)) ?: 'scholarship-document';
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $nice . '.pdf"');
header('Content-Length: ' . filesize($real));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: ' . ($row['status'] === 'published' ? 'public, max-age=3600' : 'private, no-store'));
readfile($real);
