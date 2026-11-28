<?php
/**
 * Shared constants and small helpers for the Payment Management System
 * (admin_payments.php, admin_payment_view.php, student_payments.php).
 */
require_once __DIR__ . '/helpers.php';

function zfms_payment_statuses(): array
{
    return ['Pending', 'Paid', 'Failed', 'Refunded'];
}

function zfms_payment_methods(): array
{
    return ['Mobile Money', 'Bank Transfer', 'International Bank Transfer'];
}

function zfms_payment_currencies(): array
{
    return ['USD', 'ZMW', 'GBP', 'EUR', 'INR', 'ZAR', 'KES', 'NGN'];
}

function zfms_payment_status_tone(string $status): string
{
    return match ($status) {
        'Paid'     => 'green',
        'Failed'   => 'red',
        'Refunded' => 'blue',
        default    => 'amber', // Pending
    };
}

/** ZF-PAY-000123 — derived from the row's own id, same convention as
 *  application reference numbers elsewhere in this codebase. No stored
 *  column, so there's nothing that can ever drift out of sync. */
function zfms_payment_ref(int $paymentId): string
{
    return 'ZF-PAY-' . str_pad((string) $paymentId, 6, '0', STR_PAD_LEFT);
}

function zfms_receipt_number(int $receiptId): string
{
    return 'ZF-RCPT-' . str_pad((string) $receiptId, 6, '0', STR_PAD_LEFT);
}

/** Long and random enough that verify_receipt.php can't be enumerated/guessed. */
function zfms_generate_verification_code(): string
{
    return strtoupper(bin2hex(random_bytes(10)));
}

/** Always the live domain — a receipt's verification link must work for
 *  whoever opens it, even when the receipt itself was generated on a local
 *  dev environment that only the admin's machine can reach. */
function zfms_verify_receipt_url(string $code): string
{
    return PROD_SITE_URL . '/verify_receipt.php?code=' . urlencode($code);
}
