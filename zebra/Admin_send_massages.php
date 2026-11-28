<?php
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once __DIR__ . '/includes/student_search.php';
require_once __DIR__ . '/includes/message_mail.php';

/**
 * A single SMTP send takes real wall-clock time, so — unlike the in-app
 * message insert below, which is one set-based SQL statement regardless of
 * how many students match — emailing genuinely can't scale past a bounded
 * number of recipients within one request. Every matching student still
 * gets the in-app message; only the email notification is capped here.
 * A proper mail queue would be the next step if this cap starts binding.
 */
const MESSAGE_EMAIL_CAP = 300;

/**
 * Recipients arrive as individually-picked ids and/or "bulk" search
 * criteria snapshotted when the admin clicked "Select all matching" — the
 * browser never holds a full student list, so at scale (100k+ students)
 * neither does this request. Both branches are combined into one indexed
 * INSERT ... SELECT ... UNION so no recipient row is ever loaded into PHP;
 * MySQL does the matching and the fan-out.
 */
if (isset($_POST['send_message'])) {
    $content = trim($_POST['message_content'] ?? '');

    $explicitIds = array_map('intval', (array) ($_POST['selected_ids'] ?? []));
    $explicitIds = array_values(array_unique(array_filter($explicitIds, static fn ($id) => $id > 0)));
    $explicitIds = array_slice($explicitIds, 0, 500);

    $bulkCriteria = [];
    $decoded = json_decode((string) ($_POST['bulk_criteria'] ?? ''), true);
    if (is_array($decoded)) {
        $allowedStatuses = za_student_status_options();
        foreach (array_slice($decoded, 0, 10) as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $q      = mb_substr(trim((string) ($entry['q'] ?? '')), 0, 100);
            $status = (string) ($entry['status'] ?? '');
            if (!in_array($status, $allowedStatuses, true) || ($q === '' && $status === '')) {
                continue;
            }
            $bulkCriteria[] = ['q' => $q, 'status' => $status];
        }
    }

    if ($content === '') {
        flash_set('error', 'Please write a message before sending.');
    } elseif (!$explicitIds && !$bulkCriteria) {
        flash_set('error', 'Please select at least one student or a group.');
    } else {
        $unionParts = [];
        $types      = '';
        $params     = [];

        if ($explicitIds) {
            $placeholders = implode(',', array_fill(0, count($explicitIds), '?'));
            $unionParts[] = "SELECT id FROM users WHERE id != ? AND id IN ($placeholders)";
            $types       .= 'i' . str_repeat('i', count($explicitIds));
            array_push($params, $admin_id, ...$explicitIds);
        }
        foreach ($bulkCriteria as $bc) {
            $f = za_student_filter_sql($admin_id, $bc['q'], $bc['status']);
            $unionParts[] = "SELECT id FROM users WHERE {$f['sql']}";
            $types       .= $f['types'];
            array_push($params, ...$f['params']);
        }

        $sql = 'INSERT INTO messagess (sender_id, receiver_id, content, status) '
             . "SELECT ?, x.id, ?, 'sent' FROM (" . implode(' UNION ', $unionParts) . ') x';

        $finalTypes  = 'is' . $types;
        $finalParams = array_merge([$admin_id, $content], $params);

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($finalTypes, ...$finalParams);
        $sent = $stmt->execute() ? $stmt->affected_rows : 0;
        $stmt->close();

        if ($sent > 0) {
            /* Same UNION, reused to fetch (capped) email addresses for the
               students who just received the in-app message. */
            $emailStmt = $conn->prepare(
                'SELECT u.first_name, u.email FROM (' . implode(' UNION ', $unionParts) . ') x
                 JOIN users u ON u.id = x.id
                 LIMIT ' . MESSAGE_EMAIL_CAP
            );
            $emailStmt->bind_param($types, ...$params);
            $emailStmt->execute();
            $res = $emailStmt->get_result();
            $recipients = [];
            while ($r = $res->fetch_assoc()) {
                $recipients[] = $r;
            }
            $emailStmt->close();

            $emailed = 0;
            foreach ($recipients as $r) {
                if (zfms_message_notification_send((string) $r['email'], (string) $r['first_name'], $content, $admin_email)) {
                    $emailed++;
                }
            }

            $msg = 'Message sent to ' . $sent . ' student' . ($sent === 1 ? '' : 's')
                 . '. Emailed ' . $emailed . ' of them.';
            if ($sent > count($recipients)) {
                $msg .= ' (Email notifications are capped at ' . MESSAGE_EMAIL_CAP . ' per send — everyone still got the in-app message.)';
            }
            flash_set('success', $msg);
        } else {
            flash_set('error', 'No matching students were found to send to.');
        }
    }
    header('Location: Admin_send_massages.php');
    exit;
}

/* Team inbox: every conversation, whichever admin account started it,
   newest activity first, with counts of unseen student replies. */
require_once __DIR__ . '/includes/messaging.php';
$sentMessages = array_values(zfms_msg_admin_threads($conn, 200));
$newReplies   = array_sum(array_column($sentMessages, 'new_count'));

/* Page layout lives in includes/views/admin_send.php */
require __DIR__ . '/includes/views/admin_send.php';
