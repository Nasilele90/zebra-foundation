<?php
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';

$applications = [];
if ($res = $conn->query('SELECT a.*, s.title AS scholarship_title, s.reference_number AS scholarship_ref
                         FROM student_applications a LEFT JOIN scholarships s ON s.id = a.scholarship_id
                         ORDER BY a.submitted_at DESC')) {
    while ($r = $res->fetch_assoc()) {
        $applications[] = $r;
    }
    $res->close();
}

za_head('Application PDFs');
za_shell_start('apppdf', ['title' => 'Application PDFs', 'sub' => $admin_email]);
echo za_flashes();
$pdfMode = true;
/* Page layout lives in includes/views/admin_apps_list.php */
require __DIR__ . '/includes/views/admin_apps_list.php';
za_shell_end();
