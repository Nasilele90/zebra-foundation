<?php
/**
 * Student's own payment records: status, amount, method, and downloads for
 * whichever documents the admissions team has issued so far.
 */
require_once __DIR__ . '/includes/auth_student.php';
require_once __DIR__ . '/includes/ui.php';
require_once __DIR__ . '/includes/payment_helpers.php';

$uid = (int) $student['id'];

$stmt = $conn->prepare(
    "SELECT p.*,
        (SELECT ps.id FROM payment_slips ps WHERE ps.payment_id = p.id ORDER BY ps.id DESC LIMIT 1) AS latest_slip_id,
        (SELECT ps.uploaded_at FROM payment_slips ps WHERE ps.payment_id = p.id ORDER BY ps.id DESC LIMIT 1) AS latest_slip_at,
        (SELECT pr.id FROM payment_receipts pr WHERE pr.payment_id = p.id ORDER BY pr.id DESC LIMIT 1) AS latest_receipt_id,
        (SELECT pr.generated_at FROM payment_receipts pr WHERE pr.payment_id = p.id ORDER BY pr.id DESC LIMIT 1) AS latest_receipt_at
     FROM payments p
     WHERE p.user_id = ?
     ORDER BY p.payment_date DESC, p.id DESC"
);
$stmt->bind_param('i', $uid);
$stmt->execute();
$res = $stmt->get_result();
$payments = [];
$totalPaid = 0.0;
while ($r = $res->fetch_assoc()) {
    if ($r['status'] === 'Paid') {
        $totalPaid += (float) $r['amount'];
    }
    $payments[] = $r;
}
$stmt->close();

$name = trim($student['first_name'] . ' ' . $student['last_name']);

/* Page layout lives in includes/views/student_payments.php */
require __DIR__ . '/includes/views/student_payments.php';
