<?php
/**
 * Payments — list/search/filter every payment record, and create new ones.
 * Per-payment actions (upload slip, generate/send receipt, status changes)
 * live on admin_payment_view.php to keep this list page scannable.
 */
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once __DIR__ . '/includes/payment_helpers.php';

/* ---- Create a new payment record ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_payment'])) {
    $studentId  = (int) ($_POST['user_id'] ?? 0);
    $appId      = (int) ($_POST['application_id'] ?? 0) ?: null;
    $university = trim((string) ($_POST['university_name'] ?? ''));
    $course     = trim((string) ($_POST['course_name'] ?? ''));
    $amount     = (float) ($_POST['amount'] ?? 0);
    $currency   = strtoupper(trim((string) ($_POST['currency'] ?? 'USD')));
    $method     = (string) ($_POST['payment_method'] ?? '');
    $txnRef     = trim((string) ($_POST['transaction_ref'] ?? ''));
    $status     = (string) ($_POST['status'] ?? 'Pending');
    $payDate    = (string) ($_POST['payment_date'] ?? date('Y-m-d'));
    $remarks    = trim((string) ($_POST['remarks'] ?? ''));

    $stmt = $conn->prepare('SELECT id FROM users WHERE id = ?');
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $studentExists = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if (!$studentExists) {
        flash_set('error', 'Please search for and select a student.');
    } elseif ($amount <= 0) {
        flash_set('error', 'Enter an amount greater than zero.');
    } elseif (!in_array($method, zfms_payment_methods(), true)) {
        flash_set('error', 'Choose a valid payment method.');
    } elseif (!in_array($status, zfms_payment_statuses(), true)) {
        flash_set('error', 'Choose a valid payment status.');
    } elseif (safe_strtotime($payDate) === false) {
        flash_set('error', 'Enter a valid payment date.');
    } else {
        if ($appId !== null) {
            $chk = $conn->prepare('SELECT id FROM student_applications WHERE id = ? AND (user_id = ? OR user_id IS NULL)');
            $chk->bind_param('ii', $appId, $studentId);
            $chk->execute();
            if ($chk->get_result()->num_rows === 0) {
                $appId = null;
            }
            $chk->close();
        }

        $stmt = $conn->prepare(
            'INSERT INTO payments (user_id, application_id, university_name, course_name, amount, currency,
                payment_method, transaction_ref, status, payment_date, remarks, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'iissdssssssi',
            $studentId, $appId, $university, $course, $amount, $currency,
            $method, $txnRef, $status, $payDate, $remarks, $admin_id
        );
        if ($stmt->execute()) {
            $newId = $stmt->insert_id;
            $stmt->close();
            flash_set('success', 'Payment ' . zfms_payment_ref($newId) . ' created.');
            header('Location: admin_payment_view.php?id=' . $newId);
            exit;
        }
        $stmt->close();
        flash_set('error', 'The payment could not be created. Please try again.');
    }
    header('Location: admin_payments.php');
    exit;
}

/* ---- List: search + filters + pagination ---- */
$q       = trim((string) ($_GET['q'] ?? ''));
$status  = (string) ($_GET['status'] ?? '');
$method  = (string) ($_GET['method'] ?? '');
$from    = (string) ($_GET['from'] ?? '');
$to      = (string) ($_GET['to'] ?? '');
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;

$clauses = [];
$types   = '';
$params  = [];

if ($q !== '') {
    $tokens = array_slice(preg_split('/\s+/', $q) ?: [], 0, 4);
    foreach ($tokens as $tok) {
        $like = $tok . '%';
        $tokClauses = ['u.first_name LIKE ?', 'u.last_name LIKE ?', 'u.email LIKE ?', 'u.phone LIKE ?'];
        $types .= 'ssss';
        array_push($params, $like, $like, $like, $like);
        if (ctype_digit($tok)) {
            $tokClauses[] = 'u.id = ?';
            $tokClauses[] = 'p.application_id = ?';
            $types .= 'ii';
            array_push($params, (int) $tok, (int) $tok);
        }
        $clauses[] = '(' . implode(' OR ', $tokClauses) . ')';
    }
}
if (in_array($status, zfms_payment_statuses(), true)) {
    $clauses[] = 'p.status = ?';
    $types .= 's';
    $params[] = $status;
}
if (in_array($method, zfms_payment_methods(), true)) {
    $clauses[] = 'p.payment_method = ?';
    $types .= 's';
    $params[] = $method;
}
if ($from !== '' && safe_strtotime($from) !== false) {
    $clauses[] = 'p.payment_date >= ?';
    $types .= 's';
    $params[] = $from;
}
if ($to !== '' && safe_strtotime($to) !== false) {
    $clauses[] = 'p.payment_date <= ?';
    $types .= 's';
    $params[] = $to;
}

$where = $clauses ? implode(' AND ', $clauses) : '1=1';

$countStmt = $conn->prepare("SELECT COUNT(*) c FROM payments p JOIN users u ON u.id = p.user_id WHERE $where");
if ($types !== '') {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$total = (int) ($countStmt->get_result()->fetch_assoc()['c'] ?? 0);
$countStmt->close();

$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$listStmt = $conn->prepare(
    "SELECT p.id, p.user_id, p.amount, p.currency, p.payment_method, p.status, p.payment_date,
            p.application_id, p.transaction_ref, p.created_at,
            u.first_name, u.last_name, u.email,
            (SELECT COUNT(*) FROM payment_receipts pr WHERE pr.payment_id = p.id) AS receipt_count,
            (SELECT COUNT(*) FROM payment_slips ps WHERE ps.payment_id = p.id) AS slip_count
     FROM payments p JOIN users u ON u.id = p.user_id
     WHERE $where
     ORDER BY p.id DESC
     LIMIT ? OFFSET ?"
);
$listTypes  = $types . 'ii';
$listParams = array_merge($params, [$perPage, $offset]);
$listStmt->bind_param($listTypes, ...$listParams);
$listStmt->execute();
$res = $listStmt->get_result();
$payments = [];
while ($r = $res->fetch_assoc()) {
    $payments[] = $r;
}
$listStmt->close();

/* Lightweight snapshot stats (own indexed queries, not derived from the filtered list above). */
$statSql = "SELECT
    (SELECT COUNT(*) FROM payments) AS total_payments,
    (SELECT COUNT(*) FROM payments WHERE status = 'Paid') AS paid_count,
    (SELECT COUNT(*) FROM payments WHERE status = 'Pending') AS pending_count,
    (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'Paid') AS paid_total";
$stats = $conn->query($statSql)->fetch_assoc();

require __DIR__ . '/includes/views/admin_payments_list.php';
