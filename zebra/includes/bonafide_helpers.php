<?php
/**
 * Shared constants and small helpers for the Bonafide Certificate system
 * (admin_bonafide.php, student_bonafide.php).
 */
require_once __DIR__ . '/helpers.php';

function zfms_bonafide_statuses(): array
{
    return ['Active', 'Revoked'];
}

function zfms_bonafide_status_tone(string $status): string
{
    return $status === 'Revoked' ? 'red' : 'green';
}

/** ZF-BC-000123 — derived from the row's own id, same convention as
 *  payment/application reference numbers elsewhere in this codebase. */
function zfms_certificate_number(int $certId): string
{
    return 'ZF-BC-' . str_pad((string) $certId, 6, '0', STR_PAD_LEFT);
}

/** Long and random enough that verify_certificate.php can't be enumerated/guessed. */
function zfms_generate_certificate_code(): string
{
    return strtoupper(bin2hex(random_bytes(10)));
}

function zfms_verify_certificate_url(string $code): string
{
    return PROD_SITE_URL . '/verify_certificate.php?code=' . urlencode($code);
}
