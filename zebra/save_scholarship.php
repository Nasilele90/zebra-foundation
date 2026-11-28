<?php
/** Admin — scholarship applications (optionally for one scholarship: ?scholarship=ID). */
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once dirname(__DIR__) . '/includes/scholarships-lib.php';

$forSch = null;
$filterId = (int) ($_GET['scholarship'] ?? 0);
if ($filterId > 0) {
    $forSch = zf_sch_find($conn, $filterId, false);
    if (!$forSch) {
        flash_set('error', 'That scholarship no longer exists.');
        header('Location: save_scholarship.php');
        exit;
    }
}

$sql = 'SELECT a.*, s.title AS scholarship_title, s.reference_number AS scholarship_ref
        FROM student_applications a LEFT JOIN scholarships s ON s.id = a.scholarship_id'
     . ($forSch ? ' WHERE a.scholarship_id = ?' : '') . ' ORDER BY a.submitted_at DESC';
$stmt = $conn->prepare($sql);
if ($forSch) {
    $sid = (int) $forSch['id'];
    $stmt->bind_param('i', $sid);
}
$stmt->execute();
$applications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

za_head('Applications');
za_shell_start('apps', ['title' => 'Applications', 'sub' => $admin_email]);
echo za_flashes();
$pdfMode = false;
/* Page layout lives in includes/views/admin_apps_list.php */
$unseenApps = zfms_unseen_app_ids($conn);   // applications nobody has opened yet -> "New" marker
require __DIR__ . '/includes/views/admin_apps_list.php';
za_shell_end();
