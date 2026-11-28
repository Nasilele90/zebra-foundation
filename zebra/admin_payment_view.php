<?php
/**
 * Single payment: edit details, upload the official university slip,
 * generate/preview/send a system receipt, and see the full send history.
 */
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once __DIR__ . '/includes/payment_helpers.php';
require_once __DIR__ . '/includes/payment_pdf.php';
require_once __DIR__ . '/includes/payment_mail.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    flash_set('error', 'Invalid payment.');
    header('Location: admin_payments.php');
    exit;
}

function za_load_payment(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare(
        'SELECT p.*, u.first_name, u.last_name, u.email AS student_email, u.phone AS student_phone, u.photo
         FROM payments p JOIN users u ON u.id = p.user_id
         WHERE p.id = ?'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

$payment = za_load_payment($conn, $id);
if (!$payment) {
    flash_set('error', 'That payment no longer exists.');
    header('Location: admin_payments.php');
    exit;
}

/* ---- Edit payment details ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'])) {
    $university = trim((string) ($_POST['university_name'] ?? ''));
    $course     = trim((string) ($_POST['course_name'] ?? ''));
    $amount     = (float) ($_POST['amount'] ?? 0);
    $currency   = strtoupper(trim((string) ($_POST['currency'] ?? 'USD')));
    $method     = (string) ($_POST['payment_method'] ?? '');
    $txnRef     = trim((string) ($_POST['transaction_ref'] ?? ''));
    $status     = (string) ($_POST['status'] ?? '');
    $payDate    = (string) ($_POST['payment_date'] ?? '');
    $remarks    = trim((string) ($_POST['remarks'] ?? ''));

    if ($amount <= 0) {
        flash_set('error', 'Enter an amount greater than zero.');
    } elseif (!in_array($method, zfms_payment_methods(), true)) {
        flash_set('error', 'Choose a valid payment method.');
    } elseif (!in_array($status, zfms_payment_statuses(), true)) {
        flash_set('error', 'Choose a valid payment status.');
    } elseif (safe_strtotime($payDate) === false) {
        flash_set('error', 'Enter a valid payment date.');
    } else {
        $stmt = $conn->prepare(
            'UPDATE payments SET university_name=?, course_name=?, amount=?, currency=?, payment_method=?,
                transaction_ref=?, status=?, payment_date=?, remarks=? WHERE id=?'
        );
        $stmt->bind_param('ssdssssssi', $university, $course, $amount, $currency, $method,
            $txnRef, $status, $payDate, $remarks, $id);
        $stmt->execute() ? flash_set('success', 'Payment updated.')
                         : flash_set('error', 'The payment could not be updated. Please try again.');
        $stmt->close();
    }
    header('Location: admin_payment_view.php?id=' . $id);
    exit;
}

/* ---- Upload the official university payment slip — emails the student automatically ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_upload_slip'])) {
    $up = handle_upload($_FILES['slip_file'] ?? [], ['pdf', 'jpg', 'jpeg', 'png', 'webp'], 'slip', 'payment_slips');
    if (!$up['ok']) {
        flash_set('error', $up['error']);
    } else {
        $originalName = (string) ($_FILES['slip_file']['name'] ?? '');
        $stmt = $conn->prepare(
            'INSERT INTO payment_slips (payment_id, file_path, original_filename, uploaded_by) VALUES (?, ?, ?, ?)'
        );
        $stmt->bind_param('issi', $id, $up['path'], $originalName, $admin_id);
        if ($stmt->execute()) {
            $slipId = $stmt->insert_id;
            $stmt->close();

            $ext        = strtolower(pathinfo($up['path'], PATHINFO_EXTENSION));
            $attachName = 'University Payment Slip - ' . zfms_payment_ref($id) . '.' . $ext;
            $emailOk    = zfms_payment_document_email_send(
                $conn, (int) $payment['user_id'], (string) $payment['student_email'],
                (string) $payment['first_name'], 'slip', zfms_payment_ref($id),
                __DIR__ . '/' . $up['path'], $attachName, 'payment_slip', $slipId
            );

            $emailOkInt = $emailOk ? 1 : 0;
            $log = $conn->prepare(
                'INSERT INTO payment_send_log (payment_id, document_type, document_id, action, sent_by, sent_to_email, email_ok)
                 VALUES (?, "slip", ?, "sent", ?, ?, ?)'
            );
            $log->bind_param('iiisi', $id, $slipId, $admin_id, $payment['student_email'], $emailOkInt);
            $log->execute();
            $log->close();

            flash_set($emailOk ? 'success' : 'warning',
                "University payment slip uploaded — it's now visible on the student's dashboard."
                . ($emailOk ? ' Email sent to ' . $payment['student_email'] . '.' : ' The email notification could not be sent.'));
        } else {
            $stmt->close();
            flash_set('error', 'The slip could not be saved. Please try again.');
        }
    }
    header('Location: admin_payment_view.php?id=' . $id);
    exit;
}

/* ---- Delete a university payment slip — removes it from both the admin
   and student panels immediately, since the student view is just a live
   query against this same table. ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['slip_id'])) {
    $slipId = (int) ($_POST['slip_id'] ?? 0);

    $stmt = $conn->prepare('SELECT file_path FROM payment_slips WHERE id = ? AND payment_id = ?');
    $stmt->bind_param('ii', $slipId, $id);
    $stmt->execute();
    $slip = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$slip) {
        flash_set('error', 'That slip no longer exists.');
    } else {
        $stmt = $conn->prepare('DELETE FROM payment_slips WHERE id = ?');
        $stmt->bind_param('i', $slipId);
        if ($stmt->execute()) {
            $stmt->close();
            $real = realpath(__DIR__ . '/' . $slip['file_path']);
            $base = realpath(__DIR__ . '/uploads/payment_slips');
            if ($real !== false && $base !== false && strncmp($real, $base, strlen($base)) === 0) {
                @unlink($real);
            }
            flash_set('success', "Slip deleted — it's gone from both your view and the student's dashboard.");
        } else {
            $stmt->close();
            flash_set('error', 'The slip could not be deleted. Please try again.');
        }
    }
    header('Location: admin_payment_view.php?id=' . $id);
    exit;
}

/* ---- Generate a system receipt (visible to the student immediately; email is a separate "Send" action) ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_generate_receipt'])) {
    $receivedBy = trim((string) ($_POST['received_by'] ?? '')) ?: $admin_email;
    $remarks    = trim((string) ($_POST['receipt_remarks'] ?? ''));
    $code       = zfms_generate_verification_code();

    $stmt = $conn->prepare(
        "INSERT INTO payment_receipts (payment_id, verification_code, file_path, received_by) VALUES (?, ?, '', ?)"
    );
    $stmt->bind_param('isi', $id, $code, $admin_id);
    if ($stmt->execute()) {
        $receiptId = $stmt->insert_id;
        $stmt->close();

        $bytes = zfms_build_receipt_pdf([
            'receipt_number'    => zfms_receipt_number($receiptId),
            'payment_ref'       => zfms_payment_ref($id),
            'verification_code' => $code,
            'student_name'      => trim($payment['first_name'] . ' ' . $payment['last_name']),
            'student_id'        => $payment['user_id'],
            'university_name'   => $payment['university_name'],
            'course_name'       => $payment['course_name'],
            'amount'            => $payment['amount'],
            'currency'          => $payment['currency'],
            'payment_method'    => $payment['payment_method'],
            'transaction_ref'   => $payment['transaction_ref'],
            'payment_date'      => format_date($payment['payment_date']),
            'received_by'       => $receivedBy,
            'remarks'           => $remarks,
            'status'            => $payment['status'],
        ]);

        $filename = 'receipt_' . $receiptId . '_' . bin2hex(random_bytes(6)) . '.pdf';
        $relPath  = 'uploads/receipts/' . $filename;
        file_put_contents(__DIR__ . '/' . $relPath, $bytes);

        $upd = $conn->prepare('UPDATE payment_receipts SET file_path = ? WHERE id = ?');
        $upd->bind_param('si', $relPath, $receiptId);
        $upd->execute();
        $upd->close();

        flash_set('success', 'Receipt ' . zfms_receipt_number($receiptId) . " generated — it's visible on the student's dashboard. Send it by email whenever you're ready.");
    } else {
        $stmt->close();
        flash_set('error', 'The receipt could not be generated. Please try again.');
    }
    header('Location: admin_payment_view.php?id=' . $id);
    exit;
}

/* ---- Send / resend a slip or receipt by email ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_send_document'])) {
    $docType = (string) ($_POST['document_type'] ?? '');
    $docId   = (int) ($_POST['document_id'] ?? 0);

    if (!in_array($docType, ['slip', 'receipt'], true) || $docId <= 0) {
        flash_set('error', 'Invalid document.');
    } else {
        if ($docType === 'slip') {
            $stmt = $conn->prepare('SELECT file_path FROM payment_slips WHERE id = ? AND payment_id = ?');
        } else {
            $stmt = $conn->prepare('SELECT file_path FROM payment_receipts WHERE id = ? AND payment_id = ?');
        }
        $stmt->bind_param('ii', $docId, $id);
        $stmt->execute();
        $doc = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$doc || $doc['file_path'] === '') {
            flash_set('error', 'That document no longer exists.');
        } else {
            $ext        = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
            $label      = $docType === 'slip' ? 'University Payment Slip' : 'Payment Receipt';
            $attachName = $label . ' - ' . zfms_payment_ref($id) . '.' . $ext;

            $emailOk = zfms_payment_document_email_send(
                $conn, (int) $payment['user_id'], (string) $payment['student_email'],
                (string) $payment['first_name'], $docType, zfms_payment_ref($id),
                __DIR__ . '/' . $doc['file_path'], $attachName, 'payment_' . $docType, $docId
            );

            $countStmt = $conn->prepare(
                'SELECT COUNT(*) c FROM payment_send_log WHERE payment_id = ? AND document_type = ? AND document_id = ?'
            );
            $countStmt->bind_param('isi', $id, $docType, $docId);
            $countStmt->execute();
            $already = (int) ($countStmt->get_result()->fetch_assoc()['c'] ?? 0);
            $countStmt->close();
            $action     = $already > 0 ? 'resent' : 'sent';
            $emailOkInt = $emailOk ? 1 : 0;

            $log = $conn->prepare(
                'INSERT INTO payment_send_log (payment_id, document_type, document_id, action, sent_by, sent_to_email, email_ok)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $log->bind_param('isisisi', $id, $docType, $docId, $action, $admin_id, $payment['student_email'], $emailOkInt);
            $log->execute();
            $log->close();

            flash_set($emailOk ? 'success' : 'warning',
                ($action === 'resent' ? 'Resent' : 'Sent') . ' the ' . strtolower($label) . ' to ' . $payment['student_email'] . '.'
                . ($emailOk ? '' : ' (Email delivery failed — check the mail settings.)'));
        }
    }
    header('Location: admin_payment_view.php?id=' . $id);
    exit;
}

/* ---- Load slips / receipts / history for display ---- */
function za_fetch_all(mysqli $conn, string $sql, int $id): array
{
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }
    $stmt->close();
    return $rows;
}

$slips    = za_fetch_all($conn, 'SELECT * FROM payment_slips WHERE payment_id = ? ORDER BY id DESC', $id);
$receipts = za_fetch_all($conn, 'SELECT * FROM payment_receipts WHERE payment_id = ? ORDER BY id DESC', $id);
$history  = za_fetch_all($conn, 'SELECT * FROM payment_send_log WHERE payment_id = ? ORDER BY id DESC', $id);

$studentName = trim($payment['first_name'] . ' ' . $payment['last_name']);
$paymentRef  = zfms_payment_ref($id);

require __DIR__ . '/includes/views/admin_payment_detail.php';
