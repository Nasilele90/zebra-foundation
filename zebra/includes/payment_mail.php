<?php
/**
 * Email delivery for the Payment Management System — university slips and
 * system-generated receipts. Every attempt is logged to `email_logs`
 * regardless of outcome, so the function itself owns that write rather than
 * leaving it to each caller to remember.
 */
require_once __DIR__ . '/payment_helpers.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../PHPMailer/src/Exception.php';

function payment_notification_portal_url(): string
{
    return SITE_URL . '/student_payments.php';
}

/**
 * Email one student a payment document (slip or receipt) and record the
 * attempt in `email_logs`. Returns true when the email went out.
 *
 * @param string $kind             'slip' | 'receipt' — only affects wording.
 * @param string $attachmentAbsPath Filesystem path of the file to attach.
 */
function zfms_payment_document_email_send(
    mysqli $conn,
    int $userId,
    string $toEmail,
    string $firstName,
    string $kind,
    string $paymentRef,
    string $attachmentAbsPath,
    string $attachmentName,
    string $relatedType,
    int $relatedId
): bool {
    $portalUrl = payment_notification_portal_url();
    $label     = $kind === 'slip' ? 'university payment slip' : 'payment receipt';
    $subject   = ($kind === 'slip' ? 'Your university payment slip' : 'Your payment receipt')
        . ' — ' . $paymentRef;

    $mail = new PHPMailer(true);
    $ok   = false;
    $error = '';
    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USER;
        $mail->Password   = MAIL_PASS;
        $mail->SMTPSecure = 'tls';
        $mail->Port       = MAIL_PORT;
        $mail->Timeout    = 15;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(MAIL_USER, MAIL_FROM_NAME);
        zf_mail_reply_to_admin($mail);   // replies go to the admin inbox, not noreply@
        $mail->addAddress($toEmail, $firstName ?: $toEmail);
        if (is_file($attachmentAbsPath)) {
            $mail->addAttachment($attachmentAbsPath, $attachmentName);
        }
        $mail->isHTML(true);
        $mail->Subject = $subject;

        $mail->Body =
            '<!DOCTYPE html><html><body style="margin:0;padding:0;background:#F5F7F5">'
          . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7F5;padding:28px 12px"><tr><td align="center">'
          . '<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;font-family:Segoe UI,Arial,sans-serif">'
          . '<tr><td style="background:#0E3B2C;padding:22px 24px">'
          . '<div style="color:#ffffff;font-size:18px;font-weight:700;letter-spacing:.04em">ZEBRA FOUNDATION</div>'
          . '<div style="color:#9CC3B2;font-size:12px;margin-top:2px">Payments</div>'
          . '</td></tr>'
          . '<tr><td style="padding:26px 24px">'
          . '<p style="margin:0 0 4px;font-size:15px;color:#141B17">Hi ' . e($firstName ?: 'there') . ',</p>'
          . '<p style="margin:0 0 18px;font-size:13.5px;line-height:1.6;color:#5F6B64">'
          . 'A new ' . e($label) . ' has been issued for your account and is attached to this email. '
          . 'You can also view and download it any time from your student portal.</p>'
          . '<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 4px;border-top:1px solid #EEF1EE;border-bottom:1px solid #EEF1EE">'
          . '<tr><td style="padding:10px 0;font-size:12px;letter-spacing:.05em;text-transform:uppercase;color:#8A948D">Payment reference</td>'
          . '<td style="padding:10px 0;font-size:13.5px;font-weight:600;color:#141B17;text-align:right">' . e($paymentRef) . '</td></tr>'
          . '</table>'
          . '<table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:22px auto 0"><tr><td style="border-radius:11px;background:#176448">'
          . '<a href="' . e($portalUrl) . '" style="display:inline-block;padding:13px 30px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none">View my payments</a>'
          . '</td></tr></table>'
          . '</td></tr>'
          . '<tr><td style="padding:16px 24px 22px;border-top:1px solid #EEF1EE">'
          . '<p style="margin:0;font-size:11.5px;line-height:1.6;color:#8A948D;text-align:center">Zebra Foundation Student Portal</p>'
          . '</td></tr>'
          . '</table></td></tr></table></body></html>';

        $mail->AltBody = 'A new ' . $label . ' (' . $paymentRef . ') has been issued for your account. '
            . 'View it at ' . $portalUrl;

        $mail->send();
        $ok = true;
    } catch (PHPMailerException $e) {
        $error = $mail->ErrorInfo;
    }

    $log = $conn->prepare(
        'INSERT INTO email_logs (user_id, email, subject, related_type, related_id, status, error)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $status = $ok ? 'sent' : 'failed';
    $log->bind_param('isssiss', $userId, $toEmail, $subject, $relatedType, $relatedId, $status, $error);
    $log->execute();
    $log->close();

    return $ok;
}
