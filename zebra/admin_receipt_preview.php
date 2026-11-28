<?php
/**
 * Ephemeral receipt preview — builds the PDF from the payment's current
 * data and streams it inline, without touching the database. Reached via
 * the "Preview PDF" button's formaction/formtarget on the generate-receipt
 * form in admin_payment_view.php, so it opens in a new tab.
 */
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/payment_pdf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$paymentId  = (int) ($_POST['payment_id'] ?? 0);
$receivedBy = trim((string) ($_POST['received_by'] ?? $admin_email));
$remarks    = trim((string) ($_POST['remarks'] ?? ''));

$stmt = $conn->prepare(
    'SELECT p.*, u.first_name, u.last_name
     FROM payments p JOIN users u ON u.id = p.user_id
     WHERE p.id = ?'
);
$stmt->bind_param('i', $paymentId);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$p) {
    http_response_code(404);
    exit('Payment not found.');
}

$bytes = zfms_build_receipt_pdf([
    'receipt_number'    => 'PREVIEW',
    'payment_ref'       => zfms_payment_ref($paymentId),
    'verification_code' => 'PREVIEW - NOT VALID',
    'student_name'      => trim($p['first_name'] . ' ' . $p['last_name']),
    'student_id'        => $p['user_id'],
    'university_name'   => $p['university_name'],
    'course_name'       => $p['course_name'],
    'amount'            => $p['amount'],
    'currency'          => $p['currency'],
    'payment_method'    => $p['payment_method'],
    'transaction_ref'   => $p['transaction_ref'],
    'payment_date'      => format_date($p['payment_date']),
    'received_by'       => $receivedBy !== '' ? $receivedBy : $admin_email,
    'remarks'           => $remarks,
    'status'            => $p['status'],
]);

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="Receipt_Preview.pdf"');
header('Content-Length: ' . strlen($bytes));
header('X-Content-Type-Options: nosniff');
echo $bytes;
