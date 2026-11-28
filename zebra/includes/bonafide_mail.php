<?php
/**
 * Email delivery for the Bonafide Certificate system. Every attempt is
 * logged to `email_logs` (shared with the payments system) regardless of
 * outcome, so the function itself owns that write.
 */
require_once __DIR__ . '/bonafide_helpers.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../PHPMailer/src/Exception.php';

function bonafide_notification_portal_url(): string
{
    return SITE_URL . '/student_bonafide.php';
}

/**
 * Email one student their bonafide certificate and record the attempt in
 * `email_logs`. Returns true when the email went out.
 */
function zfms_bonafide_email_send(
    mysqli $conn,
    int $userId,
    string $toEmail,
    string $firstName,
    string $certNumber,
    string $attachmentAbsPath,
    int $certificateId
): bool {
    $portalUrl = bonafide_notification_portal_url();
    $subject   = 'Your Bonafide Certificate — ' . $certNumber;

    $mail  = new PHPMailer(true);
    $ok    = false;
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
            $mail->addAttachment($attachmentAbsPath, 'Bonafide Certificate - ' . $certNumber . '.pdf');
        }
        $mail->isHTML(true);
        $mail->Subject = $subject;

        $mail->Body =
            '<!DOCTYPE html><html><body style="margin:0;padding:0;background:#F5F7F5">'
          . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7F5;padding:28px 12px"><tr><td align="center">'
          . '<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;font-family:Segoe UI,Arial,sans-serif">'
          . '<tr><td style="background:#0E3B2C;padding:22px 24px">'
          . '<div style="color:#ffffff;font-size:18px;font-weight:700;letter-spacing:.04em">ZEBRA FOUNDATION</div>'
          . '<div style="color:#9CC3B2;font-size:12px;margin-top:2px">Bonafide Certificate</div>'
          . '</td></tr>'
          . '<tr><td style="padding:26px 24px">'
          . '<p style="margin:0 0 4px;font-size:15px;color:#141B17">Hi ' . e($firstName ?: 'there') . ',</p>'
          . '<p style="margin:0 0 18px;font-size:13.5px;line-height:1.6;color:#5F6B64">'
          . 'Your bonafide certificate has been issued and is attached to this email. '
          . 'You can also view and download it any time from your student portal.</p>'
          . '<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 4px;border-top:1px solid #EEF1EE;border-bottom:1px solid #EEF1EE">'
          . '<tr><td style="padding:10px 0;font-size:12px;letter-spacing:.05em;text-transform:uppercase;color:#8A948D">Certificate number</td>'
          . '<td style="padding:10px 0;font-size:13.5px;font-weight:600;color:#141B17;text-align:right">' . e($certNumber) . '</td></tr>'
          . '</table>'
          . '<table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:22px auto 0"><tr><td style="border-radius:11px;background:#176448">'
          . '<a href="' . e($portalUrl) . '" style="display:inline-block;padding:13px 30px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none">View my certificates</a>'
          . '</td></tr></table>'
          . '</td></tr>'
          . '<tr><td style="padding:16px 24px 22px;border-top:1px solid #EEF1EE">'
          . '<p style="margin:0;font-size:11.5px;line-height:1.6;color:#8A948D;text-align:center">Zebra Foundation Student Portal</p>'
          . '</td></tr>'
          . '</table></td></tr></table></body></html>';

        $mail->AltBody = 'Your bonafide certificate (' . $certNumber . ') has been issued. '
            . 'View it at ' . $portalUrl;

        $mail->send();
        $ok = true;
    } catch (PHPMailerException $e) {
        $error = $mail->ErrorInfo;
    }

    $log = $conn->prepare(
        'INSERT INTO email_logs (user_id, email, subject, related_type, related_id, status, error)
         VALUES (?, ?, ?, "bonafide_certificate", ?, ?, ?)'
    );
    $status = $ok ? 'sent' : 'failed';
    $log->bind_param('ississ', $userId, $toEmail, $subject, $certificateId, $status, $error);
    $log->execute();
    $log->close();

    return $ok;
}
