<?php
/**
 * Messaging helpers shared by the admin console and the student portal.
 *
 * Model
 *   messagess   one conversation, started by an admin (sender_id = admin_users.id)
 *               to one student (receiver_id = users.id).
 *               status: 'read' once the student has seen it; anything else
 *               ('sent', 'unread', legacy values) means NOT seen yet.
 *   replies     every follow-up in that conversation.
 *               sender_role 'student' -> user_id is users.id
 *               sender_role 'admin'   -> user_id is admin_users.id
 *               read_at NULL          -> the other side has not seen it yet.
 *
 * The admin side is a shared TEAM inbox: every admin sees every conversation
 * and every student reply, whichever admin account sent the first message.
 *
 * sender_role / read_at come from migration 2026-11-05_messaging_notifications.sql.
 * Until that has run (e.g. on a server that hasn't been migrated yet) every
 * helper falls back to the old behaviour instead of failing.
 */

/** True once the 2026-11-05 messaging migration has been applied. */
function zfms_msg_ready(mysqli $conn): bool
{
    static $ready = null;
    if ($ready === null) {
        $ready = false;
        /* metadata probe (SHOW COLUMNS creates an on-disk temp table on MariaDB 10.4) */
        if ($res = @$conn->query('SELECT * FROM replies LIMIT 0')) {
            foreach ($res->fetch_fields() as $f) {
                $ready = $ready || $f->name === 'read_at';
            }
            $res->close();
        }
    }
    return $ready;
}

/** SQL expression: is reply alias $r (in thread $m) written by an admin? */
function zfms_msg_is_admin_sql(mysqli $conn, string $r = 'r', string $m = 'm'): string
{
    return zfms_msg_ready($conn)
        ? "($r.sender_role = 'admin')"
        : "($r.user_id = $m.sender_id AND $r.user_id <> $m.receiver_id)";
}

/* ------------------------------------------------------------------ Student */

/** New items for a student: unseen messages + unseen admin replies. */
function zfms_msg_student_unread(mysqli $conn, int $uid): int
{
    $n = 0;
    if ($stmt = $conn->prepare("SELECT COUNT(*) FROM messagess WHERE receiver_id = ? AND status <> 'read'")) {
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $stmt->bind_result($c);
        $stmt->fetch();
        $n += (int) $c;
        $stmt->close();
    }
    if (zfms_msg_ready($conn) && ($stmt = $conn->prepare(
        "SELECT COUNT(*) FROM replies r JOIN messagess m ON m.id = r.message_id
         WHERE m.receiver_id = ? AND r.sender_role = 'admin' AND r.read_at IS NULL"))) {
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $stmt->bind_result($c);
        $stmt->fetch();
        $n += (int) $c;
        $stmt->close();
    }
    return $n;
}

/** The student has opened their inbox: everything addressed to them is seen. */
function zfms_msg_student_mark_seen(mysqli $conn, int $uid): void
{
    if ($stmt = $conn->prepare("UPDATE messagess SET status = 'read' WHERE receiver_id = ? AND status <> 'read'")) {
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $stmt->close();
    }
    if (zfms_msg_ready($conn) && ($stmt = $conn->prepare(
        "UPDATE replies r JOIN messagess m ON m.id = r.message_id
         SET r.read_at = NOW()
         WHERE m.receiver_id = ? AND r.sender_role = 'admin' AND r.read_at IS NULL"))) {
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * A student's conversations, newest activity first, each with:
 *   id, content, status, created_at, last_at, last_text, last_from ('admin'|'student'),
 *   is_new (bool), new_count (int)
 */
function zfms_msg_student_threads(mysqli $conn, int $uid, int $limit = 0): array
{
    $isAdmin = zfms_msg_is_admin_sql($conn);
    $unseenReply = zfms_msg_ready($conn) ? "($isAdmin AND r.read_at IS NULL)" : '0';
    $sql = "SELECT m.id, m.content, m.status, m.created_at,
                   GREATEST(m.created_at, COALESCE(MAX(r.created_at), m.created_at)) AS last_at,
                   SUM($unseenReply) AS new_replies
            FROM messagess m
            LEFT JOIN replies r ON r.message_id = m.id
            WHERE m.receiver_id = ?
            GROUP BY m.id
            ORDER BY last_at DESC, m.id DESC" . ($limit > 0 ? ' LIMIT ' . (int) $limit : '');
    $threads = [];
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($t = $res->fetch_assoc()) {
            $t['new_count'] = (int) $t['new_replies'] + ($t['status'] !== 'read' ? 1 : 0);
            $t['is_new']    = $t['new_count'] > 0;
            $t['last_text'] = $t['content'];
            $t['last_from'] = 'admin';
            $threads[(int) $t['id']] = $t;
        }
        $stmt->close();
    }
    zfms_msg_attach_last_reply($conn, $threads);
    return $threads;
}

/* -------------------------------------------------------------------- Admin */

/** Student replies no admin has seen yet (team-wide). */
function zfms_msg_admin_unread(mysqli $conn): int
{
    if (!zfms_msg_ready($conn)) {
        return 0;
    }
    $n = 0;
    if ($res = @$conn->query("SELECT COUNT(*) c FROM replies WHERE sender_role = 'student' AND read_at IS NULL")) {
        $n = (int) ($res->fetch_assoc()['c'] ?? 0);
        $res->close();
    }
    return $n;
}

/**
 * Latest unseen student replies, for the header bell and dashboard.
 * Each: message_id, content, created_at, first_name, last_name, photo
 */
function zfms_msg_admin_latest_unread(mysqli $conn, int $limit = 5): array
{
    if (!zfms_msg_ready($conn)) {
        return [];
    }
    $rows = [];
    $sql = "SELECT r.message_id, r.content, r.created_at, u.first_name, u.last_name, u.photo
            FROM replies r
            JOIN messagess m ON m.id = r.message_id
            LEFT JOIN users u ON u.id = m.receiver_id
            WHERE r.sender_role = 'student' AND r.read_at IS NULL
            ORDER BY r.created_at DESC, r.id DESC
            LIMIT " . max(1, $limit);
    if ($res = @$conn->query($sql)) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
        $res->close();
    }
    return $rows;
}

/** An admin opened a conversation: the student's replies in it are seen. */
function zfms_msg_admin_mark_thread_seen(mysqli $conn, int $messageId): void
{
    if (zfms_msg_ready($conn) && ($stmt = $conn->prepare(
        "UPDATE replies SET read_at = NOW() WHERE message_id = ? AND sender_role = 'student' AND read_at IS NULL"))) {
        $stmt->bind_param('i', $messageId);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Every conversation (team inbox), newest activity first. Each:
 *   id, sender_id, receiver_id, content, status, created_at, first_name, last_name,
 *   sender_email, reply_count, new_count (unseen student replies), last_at, last_text, last_from
 */
function zfms_msg_admin_threads(mysqli $conn, int $limit = 200): array
{
    $newExpr = zfms_msg_ready($conn) ? "(r.sender_role = 'student' AND r.read_at IS NULL)" : '0';
    $sql = "SELECT m.id, m.sender_id, m.receiver_id, m.content, m.status, m.created_at,
                   u.first_name, u.last_name, au.email AS sender_email,
                   COUNT(r.id) AS reply_count,
                   SUM($newExpr) AS new_count,
                   GREATEST(m.created_at, COALESCE(MAX(r.created_at), m.created_at)) AS last_at
            FROM messagess m
            JOIN users u ON u.id = m.receiver_id
            LEFT JOIN admin_users au ON au.id = m.sender_id
            LEFT JOIN replies r ON r.message_id = m.id
            GROUP BY m.id
            ORDER BY last_at DESC, m.id DESC
            LIMIT " . max(1, $limit);
    $threads = [];
    if ($res = $conn->query($sql)) {
        while ($t = $res->fetch_assoc()) {
            $t['new_count']   = (int) $t['new_count'];
            $t['reply_count'] = (int) $t['reply_count'];
            $t['last_text']   = $t['content'];
            $t['last_from']   = 'admin';
            $threads[(int) $t['id']] = $t;
        }
        $res->close();
    }
    zfms_msg_attach_last_reply($conn, $threads);
    return $threads;
}

/* ------------------------------------------------------------------- Shared */

/** Fill last_text / last_from from each thread's newest reply (one query). */
function zfms_msg_attach_last_reply(mysqli $conn, array &$threads): void
{
    if (!$threads) {
        return;
    }
    $ids = implode(',', array_map('intval', array_keys($threads)));
    $isAdmin = zfms_msg_is_admin_sql($conn);
    $sql = "SELECT r.message_id, r.content, $isAdmin AS by_admin
            FROM replies r
            JOIN messagess m ON m.id = r.message_id
            JOIN (SELECT message_id, MAX(id) AS last_id FROM replies WHERE message_id IN ($ids) GROUP BY message_id) x
              ON x.last_id = r.id";
    if ($res = $conn->query($sql)) {
        while ($r = $res->fetch_assoc()) {
            $id = (int) $r['message_id'];
            if (isset($threads[$id])) {
                $threads[$id]['last_text'] = $r['content'];
                $threads[$id]['last_from'] = $r['by_admin'] ? 'admin' : 'student';
            }
        }
        $res->close();
    }
}

/**
 * Replies of the given threads, oldest first, keyed by message_id. Each:
 *   id, message_id, user_id, content, created_at, is_admin (bool),
 *   is_new_for_student (bool), is_new_for_admin (bool), admin_email
 */
function zfms_msg_replies_for(mysqli $conn, array $messageIds): array
{
    $out = [];
    $messageIds = array_filter(array_map('intval', $messageIds));
    if (!$messageIds) {
        return $out;
    }
    $ids = implode(',', $messageIds);
    $isAdmin = zfms_msg_is_admin_sql($conn);
    $readCol = zfms_msg_ready($conn) ? 'r.read_at' : 'r.created_at';
    $sql = "SELECT r.id, r.message_id, r.user_id, r.content, r.created_at,
                   $isAdmin AS by_admin, $readCol AS read_at,
                   au.email AS admin_email, u.first_name, u.last_name, u.photo
            FROM replies r
            JOIN messagess m ON m.id = r.message_id
            LEFT JOIN admin_users au ON $isAdmin AND au.id = r.user_id
            LEFT JOIN users u ON NOT $isAdmin AND u.id = r.user_id
            WHERE r.message_id IN ($ids)
            ORDER BY r.created_at ASC, r.id ASC";
    if ($res = $conn->query($sql)) {
        while ($r = $res->fetch_assoc()) {
            $r['is_admin'] = (bool) $r['by_admin'];
            $unseen = $r['read_at'] === null;
            $r['is_new_for_student'] = $r['is_admin'] && $unseen;
            $r['is_new_for_admin']   = !$r['is_admin'] && $unseen;
            $out[(int) $r['message_id']][] = $r;
        }
        $res->close();
    }
    return $out;
}

/** Store a reply. $role is 'student' or 'admin'. */
function zfms_msg_add_reply(mysqli $conn, int $messageId, int $userId, string $role, string $content): bool
{
    $role = $role === 'admin' ? 'admin' : 'student';
    if (zfms_msg_ready($conn)) {
        $stmt = $conn->prepare('INSERT INTO replies (message_id, user_id, sender_role, content) VALUES (?, ?, ?, ?)');
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('iiss', $messageId, $userId, $role, $content);
    } else {
        $stmt = $conn->prepare('INSERT INTO replies (message_id, user_id, content) VALUES (?, ?, ?)');
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('iis', $messageId, $userId, $content);
    }
    try {
        $ok = $stmt->execute();
    } catch (mysqli_sql_exception $e) {
        error_log('zfms_msg_add_reply: ' . $e->getMessage());
        $ok = false;
    }
    $stmt->close();
    return $ok;
}
