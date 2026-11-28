<?php
/**
 * Emails sent to a student when the admissions team sends them a portal
 * message or replies to their thread. Used by Admin_send_massages.php and
 * view_replies.php.
 */
require_once __DIR__ . '/helpers.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../PHPMailer/src/Exception.php';

/** Where the email points the student to read the full message and reply. */
function message_notification_portal_url(): string
{
    return SITE_URL . '/student_send_massages.php';
}

/** Shared HTML skeleton for both the "new message" and "reply" emails. */
function message_notification_html(string $firstName, string $bannerLabel, string $intro, string $preview, string $url): string
{
    return
        '<!DOCTYPE html><html><body style="margin:0;padding:0;background:#F5F7F5">'
      . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7F5;padding:28px 12px"><tr><td align="center">'
      . '<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;font-family:Segoe UI,Arial,sans-serif">'
      . '<tr><td style="background:#0E3B2C;padding:22px 24px">'
      . '<div style="color:#ffffff;font-size:18px;font-weight:700;letter-spacing:.04em">ZEBRA FOUNDATION</div>'
      . '<div style="color:#9CC3B2;font-size:12px;margin-top:2px">' . e($bannerLabel) . '</div>'
      . '</td></tr>'
      . '<tr><td style="padding:26px 24px">'
      . '<p style="margin:0 0 4px;font-size:15px;color:#141B17">Hi ' . e($firstName ?: 'there') . ',</p>'
      . '<p style="margin:0 0 18px;font-size:13.5px;line-height:1.6;color:#5F6B64">' . e($intro) . '</p>'
      . '<div style="margin:0 0 4px;padding:14px 16px;border-radius:12px;background:#F5F7F5;border:1px solid #EEF1EE">'
      . '<div style="font-size:13.5px;line-height:1.6;color:#141B17">' . nl2br(e($preview)) . '</div>'
      . '</div>'
      . '<table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:22px auto 0"><tr><td style="border-radius:11px;background:#176448">'
      . '<a href="' . e($url) . '" style="display:inline-block;padding:13px 30px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none">Reply on your portal</a>'
      . '</td></tr></table>'
      . '</td></tr>'
      . '<tr><td style="padding:16px 24px 22px;border-top:1px solid #EEF1EE">'
      . '<p style="margin:0;font-size:11.5px;line-height:1.6;color:#8A948D;text-align:center">Zebra Foundation Student Portal</p>'
      . '</td></tr>'
      . '</table></td></tr></table></body></html>';
}

/** Shared SMTP setup for both notification emails below. */
function message_notification_mailer(string $toEmail, string $firstName, string $subject, string $body, string $altBody, string $replyToEmail = ''): bool
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USER;
        $mail->Password   = MAIL_PASS;
        $mail->SMTPSecure = 'tls';
        $mail->Port       = MAIL_PORT;
        $mail->Timeout    = 12;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(MAIL_USER, MAIL_FROM_NAME);
        zf_mail_reply_to_admin($mail);   // replies go to the admin inbox, not noreply@
        if ($replyToEmail !== '') {
            $mail->clearReplyTos();
            $mail->addReplyTo($replyToEmail, MAIL_FROM_NAME);
        }
        $mail->addAddress($toEmail, $firstName ?: $toEmail);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = $altBody;
        $mail->send();
        return true;
    } catch (PHPMailerException $e) {
        return false;
    }
}

/**
 * Email one student that the foundation sent them a portal message.
 * $replyToEmail (the sending admin's own address, from admin_users) is set
 * as Reply-To so a student replying from their inbox reaches that admin.
 * Returns true when the email went out.
 */
function zfms_message_notification_send(string $toEmail, string $firstName, string $content, string $replyToEmail = ''): bool
{
    $url     = message_notification_portal_url();
    $preview = mb_strimwidth(trim($content), 0, 400, '…');
    $body    = message_notification_html($firstName, 'New message',
        'The Zebra Foundation team sent you a new message:', $preview, $url);
    $altBody = 'New message from Zebra Foundation: ' . $preview . ' — reply at ' . $url;

    return message_notification_mailer($toEmail, $firstName, 'New message from Zebra Foundation', $body, $altBody, $replyToEmail);
}

/**
 * Email one student that the foundation replied in an existing message
 * thread. Same Reply-To contract as zfms_message_notification_send().
 * Returns true when the email went out.
 */
function zfms_reply_notification_send(string $toEmail, string $firstName, string $replyContent, string $replyToEmail = ''): bool
{
    $url     = message_notification_portal_url();
    $preview = mb_strimwidth(trim($replyContent), 0, 400, '…');
    $body    = message_notification_html($firstName, 'New reply',
        'The Zebra Foundation team replied to your message:', $preview, $url);
    $altBody = 'New reply from Zebra Foundation: ' . $preview . ' — view it at ' . $url;

    return message_notification_mailer($toEmail, $firstName, 'New reply from Zebra Foundation', $body, $altBody, $replyToEmail);
}
