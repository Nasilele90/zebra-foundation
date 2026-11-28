<?php
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once __DIR__ . '/includes/contact_inbox.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    /* delete_id is a uid like "w17" (source letter + id) — ids repeat across tables */
    if (zfms_contact_delete($conn, (string) $_POST['delete_id'])) {
        flash_set('success', 'Message deleted.');
    } else {
        flash_set('error', 'That message could not be found.');
    }
    header('Location: admin_messages.php');
    exit;
}

/* Every contact form: Contact page, homepage and student-portal Support */
$messages = zfms_contact_all($conn);
$unseen   = zfms_unseen_contact_uids($conn);   // not opened by anyone on the team yet
foreach ($messages as &$m) {
    $m['unseen'] = isset($unseen[$m['uid']]);
}
unset($m);

$thisWeek = count(array_filter($messages, function ($m) {
    $ts = safe_strtotime($m['created_at']);
    return $ts !== false && $ts >= strtotime('-7 days');
}));

/* Page layout lives in includes/views/admin_inbox.php */
require __DIR__ . '/includes/views/admin_inbox.php';
