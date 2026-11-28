<?php
/**
 * Admin header search — live grouped results (GET ?q=...).
 * Read-only. Admin session required (auth_admin.php redirects otherwise).
 */
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/global_search.php';
require_once __DIR__ . '/includes/contact_inbox.php';

$t0 = microtime(true);
$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$terms = zgs_terms($q);
if (mb_strlen($q) < 2 || !$terms) {
    zgs_respond($q, [], $t0);
}
$L = ZGS_PER_GROUP;
$enc = rawurlencode($q);
$groups = [];

/* ---- Students ---- */
$types = ''; $params = [];
$w = zgs_match(["CONCAT_WS(' ', first_name, last_name)", 'email', 'country', 'phone', 'admission_number', 'passport_number', 'university_name'], $terms, $types, $params);
$items = [];
foreach (zgs_rows($conn, "SELECT id, first_name, last_name, email, country, photo, latest_application_status
                          FROM users WHERE $w ORDER BY id DESC LIMIT $L", $types, $params) as $r) {
    $items[] = [
        'title'  => trim($r['first_name'] . ' ' . $r['last_name']),
        'sub'    => trim($r['email'] . ($r['country'] ? ' · ' . $r['country'] : '')),
        'url'    => 'users.php?q=' . rawurlencode((string) $r['email']),
        'avatar' => zgs_initials((string) $r['first_name'], (string) $r['last_name']),
        'photo'  => photo_url($r['photo'] ?? ''),
        'badge'  => (string) ($r['latest_application_status'] ?? ''),
        'tone'   => zgs_tone((string) ($r['latest_application_status'] ?? '')),
    ];
}
$groups[] = ['key' => 'students', 'label' => 'Students', 'icon' => 'fa-solid fa-users', 'items' => $items, 'more' => "users.php?q=$enc"];

/* ---- Applications ---- */
$types = ''; $params = [];
$w = zgs_match(["CONCAT_WS(' ', first_name, last_name)", 'email', 'course_name', 'admission_country', 'degree_type', 'status', 'phone_number', 'CAST(id AS CHAR)'], $terms, $types, $params);
$items = [];
foreach (zgs_rows($conn, "SELECT id, first_name, last_name, course_name, admission_country, degree_type, status, submitted_at
                          FROM student_applications WHERE $w ORDER BY submitted_at DESC LIMIT $L", $types, $params) as $r) {
    $items[] = [
        'title' => trim($r['first_name'] . ' ' . $r['last_name']) . ' · #' . $r['id'],
        'sub'   => trim(($r['course_name'] ?: 'Application') . ($r['admission_country'] ? ' · ' . ucfirst((string) $r['admission_country']) : '') . ($r['degree_type'] ? ' · ' . $r['degree_type'] : '')),
        'meta'  => time_ago($r['submitted_at']),
        'url'   => 'admin_view_application.php?id=' . (int) $r['id'],
        'icon'  => 'fa-solid fa-file-signature',
        'badge' => (string) $r['status'],
        'tone'  => zgs_tone((string) $r['status']),
    ];
}
$groups[] = ['key' => 'applications', 'label' => 'Applications', 'icon' => 'fa-solid fa-inbox', 'items' => $items, 'more' => 'save_scholarship.php'];

/* ---- Scholarships ---- */
$types = ''; $params = [];
$w = zgs_match(['title', 'university_name', 'country', 'city', 'reference_number', 'category', 'study_type'], $terms, $types, $params);
$items = [];
foreach (zgs_rows($conn, "SELECT id, title, university_name, country, status, deadline, is_closed
                          FROM scholarships WHERE $w ORDER BY created_at DESC LIMIT $L", $types, $params) as $r) {
    $closed = !empty($r['is_closed']) || ($r['deadline'] && strtotime((string) $r['deadline']) < strtotime('today'));
    $items[] = [
        'title' => (string) $r['title'],
        'sub'   => trim(($r['university_name'] ?: '') . ($r['country'] ? ' · ' . $r['country'] : ''), ' ·'),
        'meta'  => $r['deadline'] ? 'Deadline ' . date('M j, Y', strtotime((string) $r['deadline'])) : '',
        'url'   => 'admin_scholarship.php?id=' . (int) $r['id'],
        'icon'  => 'fa-solid fa-award',
        'badge' => $r['status'] !== 'published' ? ucfirst((string) $r['status']) : ($closed ? 'Closed' : 'Open'),
        'tone'  => $r['status'] !== 'published' ? 'amber' : ($closed ? 'red' : 'green'),
    ];
}
$groups[] = ['key' => 'scholarships', 'label' => 'Scholarships', 'icon' => 'fa-solid fa-award', 'items' => $items, 'more' => 'scholarships_list.php'];

/* ---- Conversations (portal messages + replies) ----
   Two plain queries (thread text, then reply text) merged in PHP: anything
   with GROUP_CONCAT/UNION over TEXT makes MariaDB build an on-disk Aria temp
   table, which is slow here and goes through the engine that has been faulty. */
$hits = [];   // message id => excerpt source text
$types = ''; $params = [];
$w = zgs_match(["CONCAT_WS(' ', u.first_name, u.last_name)", 'u.email', 'm.content'], $terms, $types, $params);
foreach (zgs_rows($conn, "SELECT m.id, m.content FROM messagess m JOIN users u ON u.id = m.receiver_id
                          WHERE $w ORDER BY m.id DESC LIMIT $L", $types, $params) as $r) {
    $hits[(int) $r['id']] = (string) $r['content'];
}
$types = ''; $params = [];
$w = zgs_match(['content'], $terms, $types, $params);
foreach (zgs_rows($conn, "SELECT message_id, content FROM replies WHERE $w ORDER BY id DESC LIMIT 20", $types, $params) as $r) {
    $hits[(int) $r['message_id']] ??= (string) $r['content'];
}
krsort($hits);
$hits = array_slice($hits, 0, $L, true);
$items = [];
if ($hits) {
    $ids = implode(',', array_map('intval', array_keys($hits)));
    foreach (zgs_rows($conn, "SELECT m.id, m.created_at, u.first_name, u.last_name FROM messagess m JOIN users u ON u.id = m.receiver_id
                              WHERE m.id IN ($ids) ORDER BY m.id DESC", '', []) as $r) {
        $items[] = [
            'title'  => trim($r['first_name'] . ' ' . $r['last_name']),
            'sub'    => zgs_excerpt($hits[(int) $r['id']], $terms),
            'meta'   => time_ago($r['created_at']),
            'url'    => 'view_replies.php?message_id=' . (int) $r['id'],
            'avatar' => zgs_initials((string) $r['first_name'], (string) $r['last_name']),
        ];
    }
}
$groups[] = ['key' => 'messages', 'label' => 'Conversations', 'icon' => 'fa-solid fa-comments', 'items' => $items, 'more' => 'Admin_send_massages.php'];

/* ---- Contact enquiries (all website + portal forms, each table queried on its own) ---- */
$items = [];
$match = function ($name, $email, $subject, $message, &$types, &$params) use ($terms) {
    return zgs_match([$name, $email, $subject, $message], $terms, $types, $params);
};
foreach (zfms_contact_all($conn, $L, $match) as $r) {
    $items[] = [
        'title' => (string) ($r['name'] ?: $r['email']),
        'sub'   => trim(($r['subject'] ? $r['subject'] . ' — ' : '') . zgs_excerpt((string) $r['message'], $terms, 70)),
        'meta'  => time_ago($r['created_at']),
        'url'   => 'admin_messages.php?open=' . rawurlencode((string) $r['uid']),
        'icon'  => 'fa-solid fa-envelope',
        'badge' => (string) $r['source'],
        'tone'  => 'grey',
    ];
}
$groups[] = ['key' => 'enquiries', 'label' => 'Contact enquiries', 'icon' => 'fa-solid fa-envelope', 'items' => $items, 'more' => 'admin_messages.php'];

/* ---- Payments ---- */
$types = ''; $params = [];
$w = zgs_match(["CONCAT_WS(' ', u.first_name, u.last_name)", 'u.email', 'p.transaction_ref', 'p.university_name', 'p.course_name', 'p.status', 'p.payment_method', 'CAST(p.id AS CHAR)'], $terms, $types, $params);
$items = [];
foreach (zgs_rows($conn, "SELECT p.id, p.amount, p.currency, p.status, p.payment_date, p.transaction_ref, u.first_name, u.last_name
                          FROM payments p LEFT JOIN users u ON u.id = p.user_id
                          WHERE $w ORDER BY p.id DESC LIMIT $L", $types, $params) as $r) {
    $items[] = [
        'title' => trim($r['first_name'] . ' ' . $r['last_name']) . ' · ' . strtoupper((string) $r['currency']) . ' ' . number_format((float) $r['amount'], 2),
        'sub'   => trim(($r['transaction_ref'] ? 'Ref ' . $r['transaction_ref'] : 'Payment #' . $r['id'])),
        'meta'  => $r['payment_date'] ? date('M j, Y', strtotime((string) $r['payment_date'])) : '',
        'url'   => 'admin_payment_view.php?id=' . (int) $r['id'],
        'icon'  => 'fa-solid fa-credit-card',
        'badge' => (string) $r['status'],
        'tone'  => zgs_tone((string) $r['status']),
    ];
}
$groups[] = ['key' => 'payments', 'label' => 'Payments', 'icon' => 'fa-solid fa-credit-card', 'items' => $items, 'more' => 'admin_payments.php?q=' . $enc];

/* ---- Bonafide certificates ---- */
$types = ''; $params = [];
$w = zgs_match(["CONCAT_WS(' ', u.first_name, u.last_name)", 'u.email', 'b.verification_code', 'b.admission_number', 'b.university_name', 'b.course_name'], $terms, $types, $params);
$items = [];
foreach (zgs_rows($conn, "SELECT b.id, b.user_id, b.university_name, b.verification_code, b.status, u.first_name, u.last_name
                          FROM bonafide_certificates b LEFT JOIN users u ON u.id = b.user_id
                          WHERE $w ORDER BY b.id DESC LIMIT $L", $types, $params) as $r) {
    $items[] = [
        'title' => trim($r['first_name'] . ' ' . $r['last_name']),
        'sub'   => trim(($r['university_name'] ?: 'Certificate') . ($r['verification_code'] ? ' · ' . $r['verification_code'] : '')),
        'url'   => 'admin_bonafide.php?id=' . (int) $r['user_id'],
        'icon'  => 'fa-solid fa-file-signature',
        'badge' => (string) $r['status'],
        'tone'  => zgs_tone((string) $r['status']),
    ];
}
$groups[] = ['key' => 'certificates', 'label' => 'Certificates', 'icon' => 'fa-solid fa-file-signature', 'items' => $items, 'more' => 'admin_bonafide.php'];

zgs_respond($q, $groups, $t0);
