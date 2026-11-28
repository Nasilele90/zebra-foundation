<?php
/**
 * Admin "create payment" student picker — searches by name/email/phone/
 * student ID (all indexed `users` columns) or by application ID (a single
 * indexed PK lookup on student_applications, resolved to its owner and
 * OR'd into the id match — never a scan of that table).
 */
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/student_search.php';

header('Content-Type: application/json');

$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);

/* Require 2+ characters for a text search, but allow a short/exact numeric
   lookup (student ID or application ID) even at a single digit. */
if (mb_strlen($q) < 2 && !ctype_digit($q)) {
    echo json_encode(['students' => [], 'has_more' => false]);
    exit;
}

$extraUserId = null;
if (ctype_digit($q)) {
    $appId = (int) $q;
    $stmt  = $conn->prepare('SELECT user_id FROM student_applications WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $appId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row && $row['user_id']) {
        $extraUserId = (int) $row['user_id'];
    }
}

$f = za_payment_student_filter_sql($admin_id, $q);
if ($extraUserId !== null) {
    $f['sql']      = '(' . $f['sql'] . ' OR id = ?)';
    $f['types']   .= 'i';
    $f['params'][] = $extraUserId;
}

$limit  = max(1, min(50, (int) ($_GET['limit'] ?? 20)));
$offset = max(0, (int) ($_GET['offset'] ?? 0));

/* The 3 correlated subqueries only ever run for the <= `limit` rows the
   outer WHERE + ORDER BY id + LIMIT already narrowed it to — cheap even at
   scale, unlike filtering/counting the full table on them. */
$stmt = $conn->prepare(
    "SELECT id, first_name, last_name, email, phone, latest_application_status,
        (SELECT sa.id FROM student_applications sa WHERE sa.user_id = users.id
         ORDER BY sa.submitted_at DESC, sa.id DESC LIMIT 1) AS latest_app_id,
        (SELECT sa.course_name FROM student_applications sa WHERE sa.user_id = users.id
         ORDER BY sa.submitted_at DESC, sa.id DESC LIMIT 1) AS latest_course,
        (SELECT sa.admission_country FROM student_applications sa WHERE sa.user_id = users.id
         ORDER BY sa.submitted_at DESC, sa.id DESC LIMIT 1) AS latest_country
     FROM users
     WHERE {$f['sql']}
     ORDER BY id
     LIMIT ? OFFSET ?"
);
$types  = $f['types'] . 'ii';
$params = array_merge($f['params'], [$limit + 1, $offset]);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res  = $stmt->get_result();
$rows = [];
while ($row = $res->fetch_assoc()) {
    $rows[] = $row;
}
$stmt->close();

$hasMore = count($rows) > $limit;
if ($hasMore) {
    array_pop($rows);
}

$students = array_map(static function (array $r): array {
    return [
        'id'             => (int) $r['id'],
        'name'           => trim($r['first_name'] . ' ' . $r['last_name']),
        'email'          => $r['email'],
        'phone'          => (string) ($r['phone'] ?? ''),
        'status'         => (string) ($r['latest_application_status'] ?? ''),
        'application_id' => $r['latest_app_id'] !== null ? (int) $r['latest_app_id'] : null,
        'course'         => (string) ($r['latest_course'] ?? ''),
        'country'        => (string) ($r['latest_country'] ?? ''),
    ];
}, $rows);

echo json_encode(['students' => $students, 'has_more' => $hasMore]);
