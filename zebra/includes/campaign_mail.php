<?php
/**
 * Admin > Email campaign — build and send a custom announcement email
 * (headline, message, highlights, optional image, one call-to-action button
 * that links anywhere, e.g. https://www.zebrafoundation.in/).
 *
 * Audiences: test (admin inbox only) · subscribers (active newsletter list,
 * each with their own unsubscribe link) · students (every registered student)
 * · everyone (both, no duplicates). Sent from the site mailbox
 * (MAIL_USER = noreply@…), replies go to the admin inbox.
 */
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/mail_image.php';
require_once __DIR__ . '/newsletter.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

const CAMPAIGN_DEFAULT_URL  = 'https://www.zebrafoundation.in/';
const CAMPAIGN_MAX_RECIPIENTS = 500;   // one campaign; well under typical mailbox sending limits

/** Validate + normalise the posted form. Returns [data, errors]. */
function zf_campaign_input(array $p): array
{
    $d = [
        'subject'  => trim(mb_substr((string) ($p['subject'] ?? ''), 0, 200)),
        'headline' => trim(mb_substr((string) ($p['headline'] ?? ''), 0, 160)),
        'message'  => trim(mb_substr((string) ($p['message'] ?? ''), 0, 6000)),
        'points'   => array_values(array_filter(array_map(fn ($l) => trim(mb_substr($l, 0, 160)), preg_split('/\R/', (string) ($p['points'] ?? ''))), fn ($l) => $l !== '')),
        'btn_text' => trim(mb_substr((string) ($p['btn_text'] ?? ''), 0, 60)),
        'btn_url'  => trim(mb_substr((string) ($p['btn_url'] ?? ''), 0, 500)),
        'greeting' => !empty($p['greeting']),
        'audience' => (string) ($p['audience'] ?? 'test'),
    ];
    $d['points'] = array_slice($d['points'], 0, 8);
    if ($d['btn_url'] === '') {
        $d['btn_url'] = CAMPAIGN_DEFAULT_URL;
    }
    if ($d['btn_text'] === '') {
        $d['btn_text'] = 'Visit Zebra Foundation';
    }
    $errors = [];
    if ($d['subject'] === '') {
        $errors[] = 'Please write a subject line.';
    }
    if ($d['message'] === '' && $d['headline'] === '') {
        $errors[] = 'Please write a headline or a message.';
    }
    if (!preg_match('~^https?://[^\s<>"]+$~i', $d['btn_url']) || !filter_var($d['btn_url'], FILTER_VALIDATE_URL)) {
        $errors[] = 'The button link must be a full web address starting with https:// (for example https://www.zebrafoundation.in/).';
    }
    if (!in_array($d['audience'], ['test', 'subscribers', 'students', 'everyone'], true)) {
        $d['audience'] = 'test';
    }
    return [$d, $errors];
}

/** Message text -> safe HTML paragraphs with clickable links. */
function zf_campaign_text_html(string $text): string
{
    $out = '';
    foreach (preg_split('/\R{2,}/', trim($text)) as $para) {
        if (trim($para) === '') {
            continue;
        }
        $h = nl2br(e($para));
        $h = preg_replace('~(https?://[^\s<]+[^\s<.,;:!?)\]])~i',
            '<a href="$1" style="color:#176448;font-weight:600">$1</a>', $h);
        $out .= '<p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#3E4A43">' . $h . '</p>';
    }
    return $out;
}

/**
 * Email HTML. $imgSrc: 'cid:…' when sending, a data:/blob: URL in the preview, '' for none.
 * $name: recipient first name ('' = no personal greeting). $unsubUrl: '' for non-subscribers.
 */
function zf_campaign_html(array $d, string $imgSrc, string $name = '', string $unsubUrl = '', string $audienceNote = ''): string
{
    $btnUrl = e($d['btn_url']);
    $points = '';
    if ($d['points']) {
        $points = '<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:4px 0 22px;background:#F3F8F4;border-radius:12px"><tr><td style="padding:14px 18px">';
        foreach ($d['points'] as $pt) {
            $points .= '<div style="padding:5px 0;font-size:14px;line-height:1.5;color:#141B17">'
                . '<span style="color:#2E8B50;font-weight:700;margin-right:8px">&#10003;</span>' . e($pt) . '</div>';
        }
        $points .= '</td></tr></table>';
    }
    $hello = ($d['greeting'] && $name !== '') ? '<p style="margin:0 0 12px;font-size:15px;color:#141B17">Hi ' . e($name) . ',</p>' : '';
    $photo = $imgSrc !== ''
        ? '<img src="' . e($imgSrc) . '" alt="" width="552" style="display:block;width:100%;max-width:552px;height:auto;border-radius:12px;margin:0 0 20px">'
        : '';
    $foot = $unsubUrl !== ''
        ? 'You are receiving this because you subscribed to Zebra Foundation updates.<br><a href="' . e($unsubUrl) . '" style="color:#8A948D;text-decoration:underline">Unsubscribe</a>'
        : e($audienceNote ?: 'You are receiving this because you have a Zebra Foundation student account.');

    return '<!DOCTYPE html><html><body style="margin:0;padding:0;background:#F5F7F5">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7F5;padding:28px 12px"><tr><td align="center">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;font-family:Segoe UI,Arial,sans-serif">'
        . '<tr><td style="background:#0E3B2C;padding:22px 24px">'
        . '<a href="' . e(CAMPAIGN_DEFAULT_URL) . '" style="text-decoration:none"><div style="color:#ffffff;font-size:18px;font-weight:700;letter-spacing:.04em">ZEBRA FOUNDATION</div></a>'
        . '<div style="color:#9CC3B2;font-size:12px;margin-top:2px">Scholarships &middot; Study abroad &middot; Student support</div>'
        . '</td></tr>'
        . '<tr><td style="padding:26px 24px 24px">'
        . $photo . $hello
        . ($d['headline'] !== '' ? '<h1 style="margin:0 0 14px;font-size:23px;line-height:1.3;color:#141B17">' . e($d['headline']) . '</h1>' : '')
        . zf_campaign_text_html($d['message'])
        . $points
        . '<table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:6px auto 0"><tr><td style="border-radius:11px;background:#176448">'
        . '<a href="' . $btnUrl . '" style="display:inline-block;padding:14px 32px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none">' . e($d['btn_text']) . ' &rarr;</a>'
        . '</td></tr></table>'
        . '<p style="margin:16px 0 0;font-size:12px;color:#8A948D;text-align:center">Or open <a href="' . $btnUrl . '" style="color:#176448">' . e($d['btn_url']) . '</a></p>'
        . '</td></tr>'
        . '<tr><td style="padding:16px 24px 22px;border-top:1px solid #EEF1EE"><p style="margin:0;font-size:11.5px;line-height:1.6;color:#8A948D;text-align:center">'
        . $foot . '<br><a href="' . e(CAMPAIGN_DEFAULT_URL) . '" style="color:#8A948D">zebrafoundation.in</a></p></td></tr>'
        . '</table></td></tr></table></body></html>';
}

/** Plain-text version (spam filters and text-only mail apps). */
function zf_campaign_text(array $d, string $name = '', string $unsubUrl = ''): string
{
    $t = ($d['greeting'] && $name !== '' ? "Hi $name,\n\n" : '')
       . ($d['headline'] !== '' ? $d['headline'] . "\n\n" : '')
       . $d['message'] . "\n\n";
    foreach ($d['points'] as $pt) {
        $t .= '- ' . $pt . "\n";
    }
    $t .= "\n" . $d['btn_text'] . ': ' . $d['btn_url'] . "\n\n— Zebra Foundation · zebrafoundation.in";
    if ($unsubUrl !== '') {
        $t .= "\nUnsubscribe: " . $unsubUrl;
    }
    return $t;
}

/**
 * Recipients for an audience, de-duplicated by email.
 * Each: email, name, unsub ('' for students / test).
 */
function zf_campaign_recipients(mysqli $conn, string $audience): array
{
    $list = [];
    $add = function (string $email, string $name, string $unsub) use (&$list) {
        $key = strtolower(trim($email));
        if ($key === '' || !filter_var($key, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        if (!isset($list[$key]) || ($unsub !== '' && $list[$key]['unsub'] === '')) {   // keep the unsubscribe link if they're a subscriber
            $list[$key] = ['email' => trim($email), 'name' => $name !== '' ? $name : ($list[$key]['name'] ?? ''), 'unsub' => $unsub];
        }
    };
    if ($audience === 'test') {
        $add(MAIL_ADMIN_INBOX, 'Admin', '');
        return array_values($list);
    }
    if ($audience === 'students' || $audience === 'everyone') {
        if ($res = @$conn->query("SELECT first_name, email FROM users WHERE email <> ''")) {
            while ($r = $res->fetch_assoc()) {
                $add((string) $r['email'], trim((string) $r['first_name']), '');
            }
            $res->close();
        }
    }
    if ($audience === 'subscribers' || $audience === 'everyone') {
        $base = newsletter_unsubscribe_base();
        foreach (newsletter_active_subscribers($conn) as $s) {
            $add((string) $s['email'], trim((string) strtok((string) ($s['name'] ?? ''), ' ')), $base . '?t=' . $s['token']);
        }
    }
    return array_values($list);
}

/** Audience sizes for the form. */
function zf_campaign_counts(mysqli $conn): array
{
    return [
        'test'        => 1,
        'subscribers' => count(zf_campaign_recipients($conn, 'subscribers')),
        'students'    => count(zf_campaign_recipients($conn, 'students')),
        'everyone'    => count(zf_campaign_recipients($conn, 'everyone')),
    ];
}

/** Send the campaign. $imageAbsPath: uploaded image ('' none). Returns [sent, failed, total]. */
function zf_campaign_send(mysqli $conn, array $d, string $imageAbsPath, int $adminId): array
{
    $recipients = array_slice(zf_campaign_recipients($conn, $d['audience']), 0, CAMPAIGN_MAX_RECIPIENTS);
    $total = count($recipients);
    $sent = 0;
    $failed = 0;
    if ($total > 0) {
        $img = $imageAbsPath !== '' ? zf_mail_image($imageAbsPath) : '';
        $embed = $img !== '' && is_file($img) && @getimagesize($img);
        zf_mail_batch_begin();
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host          = MAIL_HOST;
            $mail->SMTPAuth      = true;
            $mail->Username      = MAIL_USER;
            $mail->Password      = MAIL_PASS;
            $mail->SMTPSecure    = 'tls';
            $mail->Port          = MAIL_PORT;
            $mail->SMTPKeepAlive = true;
            $mail->Timeout       = 12;
            $mail->Timelimit     = 30;
            $mail->CharSet       = 'UTF-8';
            $mail->setFrom(MAIL_USER, MAIL_FROM_NAME);
            zf_mail_reply_to_admin($mail);
            $mail->isHTML(true);
            $mail->Subject = ($d['audience'] === 'test' ? '[TEST] ' : '') . $d['subject'];
            if ($embed) {
                $mail->addEmbeddedImage($img, 'campaignimg');
            }
            foreach ($recipients as $r) {
                try {
                    $mail->clearAddresses();
                    $mail->clearCustomHeaders();
                    $mail->addAddress($r['email'], $r['name'] ?: $r['email']);
                    if ($r['unsub'] !== '') {
                        $mail->addCustomHeader('List-Unsubscribe', '<' . $r['unsub'] . '>');
                    }
                    $note = $d['audience'] === 'test' ? 'Test copy — only sent to the admin inbox.' : '';
                    $mail->Body    = zf_campaign_html($d, $embed ? 'cid:campaignimg' : '', $r['name'], $r['unsub'], $note);
                    $mail->AltBody = zf_campaign_text($d, $r['name'], $r['unsub']);
                    $mail->send();
                    $sent++;
                } catch (PHPMailerException $e) {
                    $failed++;
                    error_log('Campaign send failed for a recipient: ' . $mail->ErrorInfo);
                }
            }
            $mail->smtpClose();
        } catch (PHPMailerException $e) {
            $failed = $total - $sent;
            error_log('Campaign SMTP failure: ' . $mail->ErrorInfo);
        }
    }
    if ($stmt = $conn->prepare('INSERT INTO email_campaigns (subject, audience, button_url, recipients, sent, failed, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)')) {
        $stmt->bind_param('sssiiii', $d['subject'], $d['audience'], $d['btn_url'], $total, $sent, $failed, $adminId);
        $stmt->execute();
        $stmt->close();
    }
    return [$sent, $failed, $total];
}

/** Last campaigns for the history list. */
function zf_campaign_history(mysqli $conn, int $limit = 8): array
{
    $rows = [];
    if ($res = @$conn->query('SELECT c.*, a.email AS by_email FROM email_campaigns c LEFT JOIN admin_users a ON a.id = c.created_by
                              ORDER BY c.id DESC LIMIT ' . max(1, $limit))) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
        $res->close();
    }
    return $rows;
}
