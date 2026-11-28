<?php
/**
 * Student header search — live grouped results (GET ?q=...).
 * Read-only. Student session required. Everything except published
 * scholarships is limited to the signed-in student's OWN records.
 */
require_once __DIR__ . '/includes/auth_student.php';
require_once __DIR__ . '/includes/global_search.php';

$t0 = microtime(true);
$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$terms = zgs_terms($q);
if (mb_strlen($q) < 2 || !$terms) {
    zgs_respond($q, [], $t0);
}
$uid   = (int) $student['id'];
$email = (string) $student['email'];
$L     = ZGS_PER_GROUP;
$enc   = rawurlencode($q);
$groups = [];

/* ---- Scholarships (published only) ---- */
$types = ''; $params = [];
$w = zgs_match(['title', 'university_name', 'country', 'city', 'category', 'study_type', 'programmes', 'funding_type'], $terms, $types, $params);
$items = [];
foreach (zgs_rows($conn, "SELECT id, title, university_name, country, deadline, is_closed, funding_type
                          FROM scholarships WHERE status = 'published' AND $w
                          ORDER BY (deadline IS NOT NULL AND deadline >= CURDATE() AND is_closed = 0) DESC, deadline ASC
                          LIMIT $L", $types, $params) as $r) {
    $closed = !empty($r['is_closed']) || ($r['deadline'] && strtotime((string) $r['deadline']) < strtotime('today'));
    $items[] = [
        'title' => (string) $r['title'],
        'sub'   => trim(($r['university_name'] ?: '') . ($r['country'] ? ' · ' . $r['country'] : '') . ($r['funding_type'] ? ' · ' . $r['funding_type'] : ''), ' ·'),
        'meta'  => $r['deadline'] ? 'Deadline ' . date('M j, Y', strtotime((string) $r['deadline'])) : '',
        'url'   => 'student_scholarship.php?id=' . (int) $r['id'],
        'icon'  => 'fa-solid fa-award',
        'badge' => $closed ? 'Closed' : 'Open',
        'tone'  => $closed ? 'red' : 'green',
    ];
}
$groups[] = ['key' => 'scholarships', 'label' => 'Scholarships', 'icon' => 'fa-solid fa-award', 'items' => $items, 'more' => "student_scholarship.php?q=$enc"];

/* ---- My applications ---- */
$types = 'is'; $params = [$uid, $email];
$w = zgs_match(['course_name', 'admission_country', 'degree_type', 'status', 'CAST(id AS CHAR)'], $terms, $types, $params);
$items = [];
foreach (zgs_rows($conn, "SELECT id, course_name, admission_country, degree_type, status, submitted_at
                          FROM student_applications WHERE (user_id = ? OR email = ?) AND $w
                          ORDER BY submitted_at DESC LIMIT $L", $types, $params) as $r) {
    $items[] = [
        'title' => ($r['course_name'] ?: 'Application') . ' · #' . $r['id'],
        'sub'   => trim(ucfirst((string) $r['admission_country']) . ($r['degree_type'] ? ' · ' . $r['degree_type'] : ''), ' ·'),
        'meta'  => time_ago($r['submitted_at']),
        'url'   => 'student_application_status.php',
        'icon'  => 'fa-solid fa-clipboard-check',
        'badge' => (string) $r['status'],
        'tone'  => zgs_tone((string) $r['status']),
    ];
}
$groups[] = ['key' => 'applications', 'label' => 'My applications', 'icon' => 'fa-solid fa-clipboard-check', 'items' => $items, 'more' => 'student_application_status.php'];

/* ---- My messages (conversation text + replies; plain queries, no temp tables) ---- */
$hits = [];
$types = 'i'; $params = [$uid];
$w = zgs_match(['content'], $terms, $types, $params);
foreach (zgs_rows($conn, "SELECT id, content FROM messagess WHERE receiver_id = ? AND $w ORDER BY id DESC LIMIT $L", $types, $params) as $r) {
    $hits[(int) $r['id']] = (string) $r['content'];
}
$types = 'i'; $params = [$uid];
$w = zgs_match(['r.content'], $terms, $types, $params);
foreach (zgs_rows($conn, "SELECT r.message_id, r.content FROM replies r JOIN messagess m ON m.id = r.message_id
                          WHERE m.receiver_id = ? AND $w ORDER BY r.id DESC LIMIT 20", $types, $params) as $r) {
    $hits[(int) $r['message_id']] ??= (string) $r['content'];
}
krsort($hits);
$items = [];
if ($hits = array_slice($hits, 0, $L, true)) {
    $ids = implode(',', array_map('intval', array_keys($hits)));
    foreach (zgs_rows($conn, "SELECT id, created_at FROM messagess WHERE receiver_id = $uid AND id IN ($ids) ORDER BY id DESC", '', []) as $r) {
        $items[] = [
            'title' => 'Zebra Foundation',
            'sub'   => zgs_excerpt($hits[(int) $r['id']], $terms),
            'meta'  => time_ago($r['created_at']),
            'url'   => 'student_send_massages.php#msg' . (int) $r['id'],
            'icon'  => 'fa-solid fa-envelope',
        ];
    }
}
$groups[] = ['key' => 'messages', 'label' => 'Messages', 'icon' => 'fa-solid fa-envelope', 'items' => $items, 'more' => 'student_send_massages.php'];

/* ---- My payments ---- */
$types = 'i'; $params = [$uid];
$w = zgs_match(['university_name', 'course_name', 'transaction_ref', 'status', 'payment_method'], $terms, $types, $params);
$items = [];
foreach (zgs_rows($conn, "SELECT id, amount, currency, status, payment_date, university_name, transaction_ref
                          FROM payments WHERE user_id = ? AND $w ORDER BY id DESC LIMIT $L", $types, $params) as $r) {
    $items[] = [
        'title' => strtoupper((string) $r['currency']) . ' ' . number_format((float) $r['amount'], 2) . ($r['university_name'] ? ' · ' . $r['university_name'] : ''),
        'sub'   => $r['transaction_ref'] ? 'Ref ' . $r['transaction_ref'] : 'Payment #' . $r['id'],
        'meta'  => $r['payment_date'] ? date('M j, Y', strtotime((string) $r['payment_date'])) : '',
        'url'   => 'student_payments.php',
        'icon'  => 'fa-solid fa-credit-card',
        'badge' => (string) $r['status'],
        'tone'  => zgs_tone((string) $r['status']),
    ];
}
$groups[] = ['key' => 'payments', 'label' => 'Payments', 'icon' => 'fa-solid fa-credit-card', 'items' => $items, 'more' => 'student_payments.php'];

/* ---- My certificates ---- */
$types = 'i'; $params = [$uid];
$w = zgs_match(['university_name', 'course_name', 'verification_code', 'status'], $terms, $types, $params);
$items = [];
foreach (zgs_rows($conn, "SELECT id, university_name, course_name, verification_code, status
                          FROM bonafide_certificates WHERE user_id = ? AND $w ORDER BY id DESC LIMIT $L", $types, $params) as $r) {
    $items[] = [
        'title' => 'Bonafide certificate' . ($r['university_name'] ? ' · ' . $r['university_name'] : ''),
        'sub'   => trim(($r['course_name'] ?: '') . ($r['verification_code'] ? ' · ' . $r['verification_code'] : ''), ' ·'),
        'url'   => 'student_bonafide.php',
        'icon'  => 'fa-solid fa-file-signature',
        'badge' => (string) $r['status'],
        'tone'  => zgs_tone((string) $r['status']),
    ];
}
$groups[] = ['key' => 'certificates', 'label' => 'Certificates', 'icon' => 'fa-solid fa-file-signature', 'items' => $items, 'more' => 'student_bonafide.php'];

zgs_respond($q, $groups, $t0);
