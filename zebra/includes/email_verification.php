<?php
/**
 * Student email verification — code generation + the verification email.
 * Used by login.php (registration), verify_email.php (code entry / resend)
 * and User.php (blocks unverified sign-ins).
 */

require_once __DIR__ . '/helpers.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../PHPMailer/src/Exception.php';

/** Minutes a verification code stays valid. */
const VERIFY_CODE_TTL_MIN = 15;

/**
 * Quick sanity checks that reject obviously fake addresses before we ever
 * create an account: syntax, then a DNS lookup that the domain can actually
 * receive mail. Returns '' when the address looks real, else an error text.
 */
function verification_email_problem(string $email): string
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }
    $domain = substr(strrchr($email, '@'), 1);
    // Trailing dot prevents the resolver appending local search domains.
    if (function_exists('checkdnsrr')
        && !checkdnsrr($domain . '.', 'MX')
        && !checkdnsrr($domain . '.', 'A')) {
        return 'The email domain "' . $domain . '" does not exist. Please use a real, working email address.';
    }
    return '';
}

/**
 * Store a fresh 6-digit code for the user and email it to them.
 * Returns true when the email went out.
 */
function verification_send_code(mysqli $conn, int $userId, string $email, string $firstName): bool
{
    $code    = (string) random_int(100000, 999999);
    $expires = date('Y-m-d H:i:s', time() + VERIFY_CODE_TTL_MIN * 60);

    $stmt = $conn->prepare('UPDATE users SET verify_code = ?, verify_expires = ? WHERE id = ?');
    $stmt->bind_param('ssi', $code, $expires, $userId);
    $stmt->execute();
    $stmt->close();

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
        $mail->addAddress($email, $firstName ?: $email);
        $mail->isHTML(true);
        $mail->Subject = $code . ' is your Zebra Foundation verification code';
        $mail->Body =
            '<!DOCTYPE html><html><body style="margin:0;padding:0;background:#F5F7F5">'
          . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7F5;padding:28px 12px"><tr><td align="center">'
          . '<table role="presentation" width="520" cellpadding="0" cellspacing="0" style="max-width:520px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;font-family:Segoe UI,Arial,sans-serif">'
          . '<tr><td style="background:#0E3B2C;padding:22px 24px">'
          . '<div style="color:#ffffff;font-size:18px;font-weight:700;letter-spacing:.04em">ZEBRA FOUNDATION</div>'
          . '<div style="color:#9CC3B2;font-size:12px;margin-top:2px">Confirm your email address</div>'
          . '</td></tr>'
          . '<tr><td style="padding:28px 24px;text-align:center">'
          . '<p style="margin:0 0 6px;font-size:15px;color:#141B17">Hi ' . e($firstName ?: 'there') . ',</p>'
          . '<p style="margin:0 0 22px;font-size:13.5px;line-height:1.6;color:#5F6B64">Enter this code to finish creating your student account:</p>'
          . '<div style="display:inline-block;padding:14px 28px;border-radius:14px;background:#EAF3EE;border:1px solid #DCEBE2;'
          . 'font-size:34px;font-weight:700;letter-spacing:.35em;color:#12503B;font-family:Consolas,monospace">' . $code . '</div>'
          . '<p style="margin:22px 0 0;font-size:12.5px;color:#8A948D">The code expires in ' . VERIFY_CODE_TTL_MIN . ' minutes.<br>'
          . 'If you didn\'t create a Zebra Foundation account, you can safely ignore this email.</p>'
          . '</td></tr>'
          . '</table></td></tr></table></body></html>';
        $mail->AltBody = 'Your Zebra Foundation verification code is ' . $code
            . '. It expires in ' . VERIFY_CODE_TTL_MIN . ' minutes.';
        $mail->send();
        return true;
    } catch (PHPMailerException $e) {
        return false;
    }
}
