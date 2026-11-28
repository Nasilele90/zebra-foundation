<?php
require_once __DIR__ . '/includes/auth_student.php';
require_once __DIR__ . '/includes/ui.php';
require_once __DIR__ . '/includes/messaging.php';

$uid = (int) $student['id'];

/* Send a reply — only into one of this student's own conversations */
if (isset($_POST['reply_submit'])) {
    $message_id    = (int) ($_POST['message_id'] ?? 0);
    $reply_content = trim($_POST['reply_content'] ?? '');

    $owns = false;
    if ($stmt = $conn->prepare('SELECT 1 FROM messagess WHERE id = ? AND receiver_id = ?')) {
        $stmt->bind_param('ii', $message_id, $uid);
        $stmt->execute();
        $owns = (bool) $stmt->get_result()->fetch_row();
        $stmt->close();
    }

    if (!$owns) {
        flash_set('error', 'That conversation could not be found.');
    } elseif ($reply_content === '') {
        flash_set('error', 'Please write a reply before sending.');
    } elseif (zfms_msg_add_reply($conn, $message_id, $uid, 'student', $reply_content)) {
        flash_set('success', 'Reply sent. The Zebra Foundation team has been notified.');
    } else {
        flash_set('error', 'Your reply could not be sent. Please try again.');
    }
    header('Location: student_send_massages.php' . ($owns ? '#msg' . $message_id : ''));
    exit;
}

/* Conversations (newest activity first) with every reply.
   "New" flags are worked out BEFORE marking things seen, so this page
   still highlights what was new when the student opened it. */
$messages = zfms_msg_student_threads($conn, $uid);
$repliesBy = zfms_msg_replies_for($conn, array_keys($messages));
foreach ($messages as $id => &$m) {
    $m['replies'] = $repliesBy[$id] ?? [];
}
unset($m);

$unread = count(array_filter($messages, fn ($m) => $m['is_new']));
$name   = trim($student['first_name'] . ' ' . $student['last_name']);

/* Opening the inbox = seen. The header bell is drawn after this, so it
   already shows the cleared count. */
if ($unread > 0) {
    zfms_msg_student_mark_seen($conn, $uid);
}

/* Page layout lives in includes/views/student_messages.php */
require __DIR__ . '/includes/views/student_messages.php';
