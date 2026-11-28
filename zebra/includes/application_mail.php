<?php
/**
 * Email sent to a student when the admissions team changes their
 * scholarship application status. Used by admin_view_application.php.
 */
require_once __DIR__ . '/helpers.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../PHPMailer/src/Exception.php';

/** Where the email points the student to review full details. */
function application_status_portal_url(): string
{
    return SITE_URL . '/student_application_status.php';
}

/** Short line under the headline, tailored to the new status. */
function application_status_intro(string $status): string
{
    return match ($status) {
        'Under Review'        => "Your application has entered review — our team is now reading through what you submitted.",
        'Under Process'       => 'Your documents are verified and your application is being processed.',
        'Accepted'            => "Congratulations — your application has been accepted!",
        'Rejected'            => "We're sorry to say your application was not successful this time.",
        'Offer Letter Issued' => 'Great news — your offer letter is ready to download.',
        'Visa Processing'     => 'Your visa process has now started.',
        'Completed'           => 'Your application journey is complete. Welcome aboard!',
        default                => 'Your application status has been updated.',
    };
}

/** Accent color per status, matching the student-portal tone system. */
function application_status_color(string $status): string
{
    return match (zfms_status_tone($status)) {
        'green' => '#12503B',
        'red'   => '#8A2E26',
        'blue'  => '#1D3E8A',
        default => '#946A17',
    };
}

/**
 * Email one student that their application status changed.
 * Returns true when the email went out.
 */
function application_status_send(string $toEmail, string $firstName, string $courseName,
    string $refNo, string $status, string $remarks): bool
{
    $color  = application_status_color($status);
    $intro  = application_status_intro($status);
    $url    = application_status_portal_url();
    $course = $courseName !== '' ? $courseName : 'your scholarship application';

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
        $mail->addAddress($toEmail, $firstName ?: $toEmail);
        $mail->isHTML(true);
        $mail->Subject = 'Application update: ' . $status . ' — ' . $refNo;

        $remarksBlock = '';
        if (trim($remarks) !== '') {
            $label = $status === 'Rejected' ? 'Reason' : 'Message from the admissions team';
            $remarksBlock =
                '<div style="margin:18px 0 0;padding:14px 16px;border-radius:12px;background:#F5F7F5;border:1px solid #EEF1EE">'
              . '<div style="font-size:11.5px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#8A948D;margin-bottom:5px">' . e($label) . '</div>'
              . '<div style="font-size:13.5px;line-height:1.6;color:#141B17">' . nl2br(e(trim($remarks))) . '</div>'
              . '</div>';
        }

        $offerNote = $status === 'Offer Letter Issued'
            ? '<p style="margin:14px 0 0;font-size:13.5px;line-height:1.6;color:#5F6B64">Sign in to your portal to download the offer letter.</p>'
            : '';

        $mail->Body =
            '<!DOCTYPE html><html><body style="margin:0;padding:0;background:#F5F7F5">'
          . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7F5;padding:28px 12px"><tr><td align="center">'
          . '<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;font-family:Segoe UI,Arial,sans-serif">'
          . '<tr><td style="background:#0E3B2C;padding:22px 24px">'
          . '<div style="color:#ffffff;font-size:18px;font-weight:700;letter-spacing:.04em">ZEBRA FOUNDATION</div>'
          . '<div style="color:#9CC3B2;font-size:12px;margin-top:2px">Application update</div>'
          . '</td></tr>'
          . '<tr><td style="padding:26px 24px">'
          . '<p style="margin:0 0 4px;font-size:15px;color:#141B17">Hi ' . e($firstName ?: 'there') . ',</p>'
          . '<p style="margin:0 0 18px;font-size:13.5px;line-height:1.6;color:#5F6B64">' . e($intro) . '</p>'
          . '<div style="display:inline-block;padding:7px 16px;border-radius:999px;background:' . $color . '11;color:' . $color . ';'
          . 'font-size:12.5px;font-weight:700;letter-spacing:.02em">' . e($status) . '</div>'
          . '<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:16px 0 0;border-top:1px solid #EEF1EE;border-bottom:1px solid #EEF1EE">'
          . '<tr><td style="padding:10px 0;font-size:12px;letter-spacing:.05em;text-transform:uppercase;color:#8A948D">Reference</td>'
          . '<td style="padding:10px 0;font-size:13.5px;font-weight:600;color:#141B17;text-align:right">' . e($refNo) . '</td></tr>'
          . '<tr><td style="padding:0 0 10px;font-size:12px;letter-spacing:.05em;text-transform:uppercase;color:#8A948D">Programme</td>'
          . '<td style="padding:0 0 10px;font-size:13.5px;font-weight:600;color:#141B17;text-align:right">' . e($course) . '</td></tr>'
          . '</table>'
          . $remarksBlock
          . $offerNote
          . '<table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:22px auto 0"><tr><td style="border-radius:11px;background:#176448">'
          . '<a href="' . e($url) . '" style="display:inline-block;padding:13px 30px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none">View application status</a>'
          . '</td></tr></table>'
          . '</td></tr>'
          . '<tr><td style="padding:16px 24px 22px;border-top:1px solid #EEF1EE">'
          . '<p style="margin:0;font-size:11.5px;line-height:1.6;color:#8A948D;text-align:center">Zebra Foundation Student Portal</p>'
          . '</td></tr>'
          . '</table></td></tr></table></body></html>';

        $mail->AltBody = $intro . ' Status: ' . $status . ' (' . $refNo . ').'
            . (trim($remarks) !== '' ? ' Note: ' . trim($remarks) . '.' : '')
            . ' View details at ' . $url;

        $mail->send();
        return true;
    } catch (PHPMailerException $e) {
        return false;
    }
}

/**
 * Email a student their offer letter, attached directly to the message.
 * $offerAbsPath: filesystem path of the uploaded offer letter.
 * Returns true when the email went out.
 */
function application_offer_letter_send(string $toEmail, string $firstName, string $courseName,
    string $refNo, string $offerAbsPath): bool
{
    if (!is_file($offerAbsPath)) {
        return false;
    }
    $course = $courseName !== '' ? $courseName : 'your scholarship application';
    $ext    = strtolower(pathinfo($offerAbsPath, PATHINFO_EXTENSION));
    $attachName = preg_replace('/[^A-Za-z0-9 ._-]/', '', 'Offer Letter - ' . ($firstName ?: 'Student')) . '.' . $ext;

    $mail = new PHPMailer(true);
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
        $mail->addAttachment($offerAbsPath, $attachName);
        $mail->isHTML(true);
        $mail->Subject = 'Your offer letter is here — ' . $refNo;

        $url = application_status_portal_url();

        $mail->Body =
            '<!DOCTYPE html><html><body style="margin:0;padding:0;background:#F5F7F5">'
          . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7F5;padding:28px 12px"><tr><td align="center">'
          . '<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;font-family:Segoe UI,Arial,sans-serif">'
          . '<tr><td style="background:#0E3B2C;padding:22px 24px">'
          . '<div style="color:#ffffff;font-size:18px;font-weight:700;letter-spacing:.04em">ZEBRA FOUNDATION</div>'
          . '<div style="color:#9CC3B2;font-size:12px;margin-top:2px">Offer letter</div>'
          . '</td></tr>'
          . '<tr><td style="padding:26px 24px">'
          . '<p style="margin:0 0 4px;font-size:15px;color:#141B17">Hi ' . e($firstName ?: 'there') . ',</p>'
          . '<p style="margin:0 0 18px;font-size:13.5px;line-height:1.6;color:#5F6B64">Congratulations! Your offer letter for ' . e($course) . ' is attached to this email as a ' . strtoupper(e($ext)) . ' file. You can also download it any time from your student portal.</p>'
          . '<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 4px;border-top:1px solid #EEF1EE;border-bottom:1px solid #EEF1EE">'
          . '<tr><td style="padding:10px 0;font-size:12px;letter-spacing:.05em;text-transform:uppercase;color:#8A948D">Reference</td>'
          . '<td style="padding:10px 0;font-size:13.5px;font-weight:600;color:#141B17;text-align:right">' . e($refNo) . '</td></tr>'
          . '<tr><td style="padding:0 0 10px;font-size:12px;letter-spacing:.05em;text-transform:uppercase;color:#8A948D">Programme</td>'
          . '<td style="padding:0 0 10px;font-size:13.5px;font-weight:600;color:#141B17;text-align:right">' . e($course) . '</td></tr>'
          . '</table>'
          . '<p style="margin:14px 0 0;font-size:12.5px;line-height:1.6;color:#8A948D">Keep a copy of the attached letter somewhere safe — you\'ll need it for your visa and travel arrangements.</p>'
          . '<table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:22px auto 0"><tr><td style="border-radius:11px;background:#176448">'
          . '<a href="' . e($url) . '" style="display:inline-block;padding:13px 30px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none">Open student portal</a>'
          . '</td></tr></table>'
          . '</td></tr>'
          . '<tr><td style="padding:16px 24px 22px;border-top:1px solid #EEF1EE">'
          . '<p style="margin:0;font-size:11.5px;line-height:1.6;color:#8A948D;text-align:center">Zebra Foundation Student Portal</p>'
          . '</td></tr>'
          . '</table></td></tr></table></body></html>';

        $mail->AltBody = 'Congratulations! Your offer letter for ' . $course . ' is attached to this email ('
            . $refNo . '). You can also download it from your student portal: ' . $url;

        $mail->send();
        return true;
    } catch (PHPMailerException $e) {
        return false;
    }
}
