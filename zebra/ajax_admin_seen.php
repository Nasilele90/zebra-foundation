<?php
/**
 * POST kind=contact|app, id=<item id>, csrf_token — mark an item as opened by
 * the admin team, return the fresh badge counts so the page can update its
 * bell and side menu without reloading. CSRF is enforced by auth_admin.php.
 */
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_seen.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}
$kind = (string) ($_POST['kind'] ?? '');
$id   = (string) ($_POST['id'] ?? '');
$valid = ($kind === 'app' && ctype_digit($id)) || ($kind === 'contact' && preg_match('/^[a-z]\d+$/', $id));
$ok = $valid && zfms_seen_mark($conn, $kind, $id, (int) $admin_id);

echo json_encode([
    'ok'    => $ok,
    'apps'  => zfms_unseen_apps_count($conn),
    'inbox' => zfms_unseen_contact_count($conn),
]);
