<?php
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once __DIR__ . '/includes/message_mail.php';
require_once __DIR__ . '/includes/messaging.php';

$message_id = (int) ($_GET['message_id'] ?? 0);

/* Any admin can open any conversation (shared team inbox). */
$stmt = $conn->prepare('SELECT m.id, m.sender_id, m.content, m.status, m.created_at,
                               u.first_name, u.last_name, u.photo, u.email,
                               au.email AS sender_email
                        FROM messagess m
                        JOIN users u ON m.receiver_id = u.id
                        LEFT JOIN admin_users au ON au.id = m.sender_id
                        WHERE m.id = ?');
$stmt->bind_param('i', $message_id);
$stmt->execute();
$message = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$message) {
    flash_set('error', 'That conversation could not be found.');
    header('Location: Admin_send_massages.php');
    exit;
}

/* Post a follow-up reply */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_reply'])) {
    $reply_content = trim($_POST['reply_content'] ?? '');
    if ($reply_content === '') {
        flash_set('error', 'Please write a reply before sending.');
    } elseif (zfms_msg_add_reply($conn, $message_id, (int) $admin_id, 'admin', $reply_content)) {
        $emailOk = zfms_reply_notification_send(
            (string) $message['email'], (string) $message['first_name'], $reply_content, $admin_email
        );
        flash_set('success', 'Reply sent.' . ($emailOk ? '' : ' (Email notification could not be delivered.)'));
    } else {
        flash_set('error', 'Your reply could not be sent. Please try again.');
    }
    header('Location: view_replies.php?message_id=' . $message_id);
    exit;
}

/* Thread replies, oldest first (each knows whether an admin or the student wrote it) */
$replies = zfms_msg_replies_for($conn, [$message_id])[$message_id] ?? [];

/* Opening the thread = the student's replies in it are now seen by the team.
   Done before the shell renders so the header bell shows the updated count. */
zfms_msg_admin_mark_thread_seen($conn, $message_id);

$recipient = trim($message['first_name'] . ' ' . $message['last_name']);

/* Page layout lives in includes/views/admin_thread.php */
require __DIR__ . '/includes/views/admin_thread.php';
