<?php
/**
 * Email sent to every registered student when a new scholarship is
 * published. Used by admin_add_scholarship.php.
 */
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/mail_image.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../PHPMailer/src/Exception.php';

/** Where the "Apply Now" button always points, regardless of environment. */
const SCHOLARSHIP_APPLY_URL = 'https://www.zebrafoundation.in/zebra/student_scholarship.php';

/** Absolute filesystem path of the brand logo embedded in the email header. */
function scholarship_mail_logo_path(): string
{
    return __DIR__ . '/../assets/imgg/zebra.png';
}

/** Every registered student with an email on file. */
function scholarship_mail_recipients(mysqli $conn): array
{
    $out = [];
    if ($res = @$conn->query("SELECT first_name, email FROM users WHERE email <> ''")) {
        while ($r = $res->fetch_assoc()) {
            $out[] = $r;
        }
        $res->close();
    }
    return $out;
}

/**
 * Build the announcement HTML. $imageCid is the PHPMailer CID of the
 * embedded scholarship photo ('' when the post has no usable image),
 * $logoCid the CID of the embedded brand logo ('' if it couldn't be read).
 */
function scholarship_announcement_html(array $sch, string $imageCid, string $logoCid): string
{
    $title = e((string) $sch['title']);

    $desc = trim((string) $sch['description']);
    if (mb_strlen($desc) > 260) {
        $desc = mb_substr($desc, 0, 260) . '…';
    }
    $desc = nl2br(e($desc));

    $eligibility = nl2br(e(trim((string) $sch['eligibility'])));
    $deadline    = e(format_date($sch['deadline'] ?? null));
    $country     = e((string) $sch['country']);
    $level       = e((string) $sch['study_type']);
    $url         = SCHOLARSHIP_APPLY_URL;

    $logo = $logoCid !== ''
        ? '<img src="cid:' . $logoCid . '" alt="Zebra Foundation" width="160" style="display:block;width:160px;max-width:55%;height:auto;margin:0 auto">'
        : '<div style="font-family:Segoe UI,Arial,sans-serif;font-size:20px;font-weight:700;letter-spacing:.03em;color:#0E3B2C;text-align:center">ZEBRA FOUNDATION</div>';

    $photo = $imageCid !== ''
        ? '<img src="cid:' . $imageCid . '" alt="' . $title . '" width="552" style="display:block;width:100%;max-width:552px;height:auto;border-radius:12px;margin:0 0 20px">'
        : '';

    $detailRow = function (string $label, string $value): string {
        if ($value === '') {
            return '';
        }
        return '<tr>'
             . '<td style="padding:7px 0;font-size:12px;letter-spacing:.06em;text-transform:uppercase;color:#8A948D;white-space:nowrap;vertical-align:top">' . $label . '</td>'
             . '<td style="padding:7px 0 7px 18px;font-size:14px;font-weight:600;color:#141B17">' . $value . '</td>'
             . '</tr>';
    };

    return '<!DOCTYPE html><html><head><meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<style>@media only screen and (max-width:600px){.zf-wrap{width:100% !important}.zf-pad{padding:18px !important}.zf-btn a{display:block !important;text-align:center !important}}</style>'
        . '</head><body style="margin:0;padding:0;background:#F5F7F5">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7F5;padding:28px 12px"><tr><td align="center">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" class="zf-wrap" style="max-width:600px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;font-family:Segoe UI,Arial,sans-serif">'

        // Logo header
        . '<tr><td class="zf-pad" style="padding:26px 24px 20px;border-bottom:1px solid #EEF1EE">'
        . $logo
        . '</td></tr>'

        // Eyebrow accent bar
        . '<tr><td style="background:#0E3B2C;padding:10px 24px">'
        . '<div style="color:#9CC3B2;font-size:11.5px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;text-align:center">New scholarship opportunity</div>'
        . '</td></tr>'

        // Body
        . '<tr><td class="zf-pad" style="padding:26px 24px 24px">'
        . $photo
        . '<h1 style="margin:0 0 10px;font-size:22px;line-height:1.3;color:#141B17">' . $title . '</h1>'
        . '<p style="margin:0 0 18px;font-size:14px;line-height:1.65;color:#5F6B64">' . $desc . '</p>'

        . '<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;border-top:1px solid #EEF1EE;border-bottom:1px solid #EEF1EE;margin:0 0 18px">'
        . $detailRow('Country', $country)
        . $detailRow('Study level', $level)
        . $detailRow('Application deadline', $deadline)
        . '</table>'

        . '<div style="padding:14px 16px;border-radius:12px;background:#F5F7F5;border:1px solid #EEF1EE;margin:0 0 24px">'
        . '<div style="font-size:11.5px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#8A948D;margin-bottom:6px">Eligibility</div>'
        . '<div style="font-size:13.5px;line-height:1.6;color:#141B17">' . $eligibility . '</div>'
        . '</div>'

        . '<table role="presentation" cellpadding="0" cellspacing="0" align="center" class="zf-btn" style="margin:0 auto"><tr><td style="border-radius:11px;background:#176448">'
        . '<a href="' . e($url) . '" style="display:inline-block;padding:14px 34px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none">Apply Now</a>'
        . '</td></tr></table>'
        . '<p style="margin:18px 0 0;font-size:12px;color:#8A948D;text-align:center">Or open <a href="' . e($url) . '" style="color:#176448">' . e($url) . '</a></p>'
        . '</td></tr>'

        // Footer
        . '<tr><td style="padding:16px 24px 22px;border-top:1px solid #EEF1EE">'
        . '<p style="margin:0;font-size:11.5px;line-height:1.6;color:#8A948D;text-align:center">'
        . 'You are receiving this because you have an account with Zebra Foundation.'
        . '</p></td></tr>'

        . '</table></td></tr></table></body></html>';
}

/**
 * Plain-text fallback for clients that don't render HTML.
 */
function scholarship_announcement_text(array $sch): string
{
    $deadline = format_date($sch['deadline'] ?? null);
    return "New scholarship opportunity: " . $sch['title'] . "\n\n"
        . trim((string) $sch['description']) . "\n\n"
        . "Eligibility:\n" . trim((string) $sch['eligibility']) . "\n\n"
        . "Country: " . $sch['country'] . "\n"
        . "Study level: " . $sch['study_type'] . "\n"
        . "Application deadline: " . $deadline . "\n\n"
        . "Apply now: " . SCHOLARSHIP_APPLY_URL;
}

/**
 * Email every registered student that a new scholarship has been
 * published. Sends one-by-one over a kept-alive SMTP connection, address
 * fields cleared between sends so recipients are never exposed to each
 * other; a failed recipient is skipped rather than aborting the batch.
 *
 * $scholarship keys: title, description, eligibility, country, study_type,
 * deadline, image_path (web-relative path, e.g. "uploads/scholarship_x.jpg",
 * or '' when the post has no cover image).
 *
 * @return array{0:int,1:int} [sent, failed]
 */
function notify_students_of_new_scholarship(mysqli $conn, array $scholarship): array
{
    $recipients = scholarship_mail_recipients($conn);
    if (!$recipients) {
        return [0, 0];
    }

    $imagePath    = trim((string) ($scholarship['image_path'] ?? ''));
    /* email-sized copy (≈100 KB), not the full upload — see includes/mail_image.php */
    $imageAbsPath = $imagePath !== '' ? zf_mail_image(__DIR__ . '/../' . $imagePath) : '';
    $embedImage   = $imageAbsPath !== '' && is_file($imageAbsPath) && @getimagesize($imageAbsPath);

    $logoAbsPath = scholarship_mail_logo_path();
    $embedLogo   = is_file($logoAbsPath) && @getimagesize($logoAbsPath);

    zf_mail_batch_begin();
    $mail   = new PHPMailer(true);
    $sent   = 0;
    $failed = 0;
    try {
        $mail->isSMTP();
        $mail->Host          = MAIL_HOST;
        $mail->SMTPAuth      = true;
        $mail->Username      = MAIL_USER;
        $mail->Password      = MAIL_PASS;
        $mail->SMTPSecure    = 'tls';
        $mail->Port          = MAIL_PORT;
        $mail->SMTPKeepAlive = true;      // one connection for the whole batch
        $mail->Timeout       = 12;
        $mail->Timelimit     = 30;        // max wait for any single SMTP reply (default 300)
        $mail->CharSet       = 'UTF-8';
        $mail->setFrom(MAIL_USER, MAIL_FROM_NAME);
        zf_mail_reply_to_admin($mail);   // replies go to the admin inbox, not noreply@
        $mail->isHTML(true);
        $mail->Subject = 'New scholarship opportunity: ' . $scholarship['title'];

        if ($embedLogo) {
            $mail->addEmbeddedImage($logoAbsPath, 'zflogo');
        }
        if ($embedImage) {
            $mail->addEmbeddedImage($imageAbsPath, 'schphoto');
        } elseif ($imageAbsPath !== '' && is_file($imageAbsPath)) {
            // Image on record but not embeddable inline (unreadable as an
            // image) — attach the raw file rather than silently dropping it.
            $mail->addAttachment($imageAbsPath, 'scholarship.' . pathinfo($imageAbsPath, PATHINFO_EXTENSION));
        }

        $mail->Body    = scholarship_announcement_html($scholarship, $embedImage ? 'schphoto' : '', $embedLogo ? 'zflogo' : '');
        $mail->AltBody = scholarship_announcement_text($scholarship);

        foreach ($recipients as $r) {
            try {
                $mail->clearAddresses();
                $mail->addAddress($r['email'], $r['first_name'] ?: $r['email']);
                $mail->send();
                $sent++;
            } catch (PHPMailerException $e) {
                $failed++;
            }
        }
        $mail->smtpClose();
    } catch (PHPMailerException $e) {
        // Connection-level failure: everyone not yet sent counts as failed.
        $failed = count($recipients) - $sent;
    }

    return [$sent, $failed];
}
