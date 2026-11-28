<?php
/**
 * Newsletter helpers — subscriber lookups and the "new scholarship posted"
 * announcement email. Used by admin_add_scholarship.php (send on publish) and
 * admin_newsletter.php (subscriber management).
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/mail_image.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../PHPMailer/src/Exception.php';

/** Public site the announcement points readers to — always the live domain,
 *  even when the announcement is triggered from a local dev environment. */
const NEWSLETTER_SCHOLARSHIPS_URL = 'https://www.zebrafoundation.in/scholarships.php';

/** Base for per-subscriber unsubscribe links. */
function newsletter_unsubscribe_base(): string
{
    return SITE_URL . '/newsletter_unsubscribe.php';
}

/** All subscribers still opted in, oldest first. */
function newsletter_active_subscribers(mysqli $conn): array
{
    $out = [];
    if ($res = @$conn->query("SELECT id, name, email, token FROM newsletter_subscribers
                              WHERE status = 'active' ORDER BY created_at ASC")) {
        while ($r = $res->fetch_assoc()) {
            $out[] = $r;
        }
        $res->close();
    }
    return $out;
}

/**
 * Build the announcement HTML. $embedCid is the PHPMailer CID of the
 * scholarship photo ('' when the post has no image).
 */
function newsletter_scholarship_html(array $sch, string $embedCid, string $unsubUrl): string
{
    $title    = e($sch['title'] ?? '');
    $desc     = trim((string) ($sch['description'] ?? ''));
    if (mb_strlen($desc) > 300) {
        $desc = mb_substr($desc, 0, 300) . '…';
    }
    $desc     = nl2br(e($desc));
    $country  = e($sch['country'] === 'all' ? 'All countries' : ucfirst((string) $sch['country']));
    $level    = e($sch['degree_level'] === 'all' ? 'All levels' : ucwords(str_replace('_', ' ', (string) $sch['degree_level'])));
    $funding  = e(ucwords(str_replace('_', ' ', (string) $sch['funding_type'])));
    $amount   = e((string) ($sch['amount'] ?? ''));
    $deadline = e(format_date($sch['deadline'] ?? null));
    $url      = NEWSLETTER_SCHOLARSHIPS_URL;

    $detailRow = function (string $label, string $value): string {
        if ($value === '') {
            return '';
        }
        return '<tr>'
             . '<td style="padding:7px 0;font-size:12px;letter-spacing:.06em;text-transform:uppercase;color:#8A948D;white-space:nowrap;vertical-align:top">' . $label . '</td>'
             . '<td style="padding:7px 0 7px 18px;font-size:14px;font-weight:600;color:#141B17">' . $value . '</td>'
             . '</tr>';
    };

    $photo = $embedCid !== ''
        ? '<img src="cid:' . $embedCid . '" alt="' . $title . '" width="552" style="display:block;width:100%;max-width:552px;height:auto;border-radius:12px;margin:0 0 20px">'
        : '';

    return '<!DOCTYPE html><html><body style="margin:0;padding:0;background:#F5F7F5">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7F5;padding:28px 12px"><tr><td align="center">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;font-family:Segoe UI,Arial,sans-serif">'

        // Header band
        . '<tr><td style="background:#0E3B2C;padding:22px 24px">'
        . '<div style="color:#ffffff;font-size:18px;font-weight:700;letter-spacing:.04em">ZEBRA FOUNDATION</div>'
        . '<div style="color:#9CC3B2;font-size:12px;margin-top:2px">New scholarship opportunity</div>'
        . '</td></tr>'

        // Body
        . '<tr><td style="padding:24px">'
        . $photo
        . '<h1 style="margin:0 0 10px;font-size:22px;line-height:1.3;color:#141B17">' . $title . '</h1>'
        . '<p style="margin:0 0 18px;font-size:14px;line-height:1.65;color:#5F6B64">' . $desc . '</p>'
        . '<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;border-top:1px solid #EEF1EE;border-bottom:1px solid #EEF1EE;margin:0 0 22px">'
        . $detailRow('Country', $country)
        . $detailRow('Degree level', $level)
        . $detailRow('Funding', $funding)
        . $detailRow('Amount', $amount)
        . $detailRow('Deadline', $deadline)
        . '</table>'
        . '<table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:0 auto"><tr><td style="border-radius:11px;background:#176448">'
        . '<a href="' . $url . '" style="display:inline-block;padding:13px 30px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none">View scholarship &amp; apply</a>'
        . '</td></tr></table>'
        . '<p style="margin:18px 0 0;font-size:12px;color:#8A948D;text-align:center">Or open <a href="' . $url . '" style="color:#176448">' . $url . '</a></p>'
        . '</td></tr>'

        // Footer
        . '<tr><td style="padding:16px 24px 22px;border-top:1px solid #EEF1EE">'
        . '<p style="margin:0;font-size:11.5px;line-height:1.6;color:#8A948D;text-align:center">'
        . 'You are receiving this because you subscribed to Zebra Foundation scholarship alerts.<br>'
        . '<a href="' . e($unsubUrl) . '" style="color:#8A948D;text-decoration:underline">Unsubscribe</a>'
        . '</p></td></tr>'

        . '</table></td></tr></table></body></html>';
}

/**
 * Email every active subscriber about a newly posted scholarship.
 * $imageAbsPath: filesystem path of the uploaded cover photo ('' for none) —
 * embedded into the email so it displays without loading remote images.
 * Returns [sent, failed].
 */
function newsletter_announce_scholarship(mysqli $conn, array $sch, string $imageAbsPath = ''): array
{
    $subscribers = newsletter_active_subscribers($conn);
    if (!$subscribers) {
        return [0, 0];
    }

    $imageAbsPath = zf_mail_image($imageAbsPath);   // email-sized copy, not the full upload
    $embed = $imageAbsPath !== '' && file_exists($imageAbsPath) && @getimagesize($imageAbsPath);
    $unsubBase = newsletter_unsubscribe_base();

    zf_mail_batch_begin();
    $mail = new PHPMailer(true);
    $sent = 0;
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
        $mail->Subject = 'New scholarship: ' . ($sch['title'] ?? 'Zebra Foundation');

        if ($embed) {
            $mail->addEmbeddedImage($imageAbsPath, 'schphoto');
        }

        foreach ($subscribers as $sub) {
            try {
                $mail->clearAddresses();
                $mail->addAddress($sub['email'], $sub['name'] ?: $sub['email']);
                $unsubUrl = $unsubBase . '?t=' . $sub['token'];
                $mail->Body = newsletter_scholarship_html($sch, $embed ? 'schphoto' : '', $unsubUrl);
                $mail->AltBody = 'New scholarship posted: ' . ($sch['title'] ?? '')
                    . '. View and apply at ' . NEWSLETTER_SCHOLARSHIPS_URL
                    . ' — Unsubscribe: ' . $unsubUrl;
                $mail->send();
                $sent++;
            } catch (PHPMailerException $e) {
                $failed++;
            }
        }
        $mail->smtpClose();
    } catch (PHPMailerException $e) {
        // connection-level failure: everyone not yet sent counts as failed
        $failed = count($subscribers) - $sent;
    }

    return [$sent, $failed];
}
