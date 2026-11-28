<?php
/**
 * Private download gate for offer letters.
 * uploads/offers/ is blocked from direct web access (.htaccess), so every
 * download passes through here and ownership is checked:
 *   - a signed-in admin can download any letter
 *   - a signed-in student, only the letter on their own application
 */
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/connect.php';

zfms_session_start();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    exit('Not found.');
}

$stmt = $conn->prepare('SELECT id, user_id, email, first_name, last_name, offer_letter
                        FROM student_applications WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$app = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$app || empty($app['offer_letter'])) {
    http_response_code(404);
    exit('No offer letter on file.');
}

$isAdmin = isset($_SESSION['admin_id']);
$isOwner = false;
if (!$isAdmin && isset($_SESSION['user_id']) && !zfms_student_session_expired()) {
    // Owns it via account link, or via verified email for older guest submissions.
    $isOwner = (int) $app['user_id'] === (int) $_SESSION['user_id']
        || ($app['user_id'] === null
            && isset($_SESSION['user_email'])
            && strcasecmp((string) $app['email'], (string) $_SESSION['user_email']) === 0);
}
if (!$isAdmin && !$isOwner) {
    http_response_code(403);
    exit('You are not allowed to download this file.');
}

$real = realpath(__DIR__ . '/' . $app['offer_letter']);
$base = realpath(__DIR__ . '/uploads/offers');
if ($real === false || $base === false || strncmp($real, $base, strlen($base)) !== 0) {
    http_response_code(404);
    exit('File missing.');
}

$ext  = strtolower(pathinfo($real, PATHINFO_EXTENSION));
$mime = ['pdf'  => 'application/pdf',
         'doc'  => 'application/msword',
         'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'][$ext] ?? 'application/octet-stream';
$nice = preg_replace('/[^A-Za-z0-9 ._-]/', '',
    'Offer Letter - ' . trim($app['first_name'] . ' ' . $app['last_name']) . '.' . $ext);

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . $nice . '"');
header('Content-Length: ' . filesize($real));
header('X-Content-Type-Options: nosniff');
readfile($real);
