<?php
/**
 * Admin recipient picker — AJAX search over `users`.
 *
 * mode=search (default): up to `limit` matching students (LIMIT+1 trick
 * detects "more results" without a separate COUNT). Called on every
 * keystroke, so it must stay cheap — no join, no student_applications.
 * mode=count: exact match total, only called once when the admin clicks
 * "Select all matching" — an on-demand cost, not a per-keystroke one.
 */
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/student_search.php';

header('Content-Type: application/json');

$mode   = (string) ($_GET['mode'] ?? 'search');
$q      = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$status = (string) ($_GET['status'] ?? '');
if (!in_array($status, za_student_status_options(), true)) {
    $status = '';
}

/* Nothing to search on yet — don't touch the database. */
if (mb_strlen($q) < 2 && $status === '') {
    echo json_encode($mode === 'count'
        ? ['total' => 0]
        : ['students' => [], 'has_more' => false]);
    exit;
}

$f = za_student_filter_sql($admin_id, $q, $status);

if ($mode === 'count') {
    $stmt = $conn->prepare("SELECT COUNT(*) c FROM users WHERE {$f['sql']}");
    $stmt->bind_param($f['types'], ...$f['params']);
    $stmt->execute();
    $total = (int) ($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();
    echo json_encode(['total' => $total]);
    exit;
}

$limit  = max(1, min(50, (int) ($_GET['limit'] ?? 30)));
$offset = max(0, (int) ($_GET['offset'] ?? 0));

/* Ordering by id (the clustered PK) lets MySQL stop scanning as soon as it
   has `limit` matches instead of sorting the whole matching set first —
   the difference between ~3s and ~0.1s once `users` has a million rows. */
$stmt = $conn->prepare(
    "SELECT id, first_name, last_name, email, latest_application_status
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
    $status = (string) ($r['latest_application_status'] ?? '');
    return [
        'id'     => (int) $r['id'],
        'name'   => trim($r['first_name'] . ' ' . $r['last_name']),
        'email'  => $r['email'],
        'status' => $status,
        'tone'   => $status !== '' ? zfms_status_tone($status) : '',
    ];
}, $rows);

echo json_encode(['students' => $students, 'has_more' => $hasMore]);
