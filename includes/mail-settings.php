<?php
/**
 * Outgoing-mail settings for the whole site (public site + zebra/ portal).
 * Loaded by connect.php and zebra/config/config.php after the secrets file.
 *
 * SENDING   — from the site's own mailbox (noreply@zebrafoundation.in on
 *             Hostinger) once its password is in the secrets file:
 *                 'smtp_user' => 'noreply@zebrafoundation.in',
 *                 'smtp_pass' => '…',
 *                 // optional: 'smtp_host' => 'smtp.hostinger.com', 'smtp_port' => 587,
 *             Until then it falls back to the old Gmail login, so nothing breaks.
 * RECEIVING — admin alerts (contact form, new applications) go to
 *             'admin_inbox' (defaults to the Gmail address), and every email
 *             to students carries Reply-To: admin_inbox, so replies land
 *             in that inbox — never in noreply@.
 */
if (!defined('MAIL_HOST')) {
    $zfMail = function_exists('zebra_secrets') ? zebra_secrets() : [];
    $zfUseDomain = !empty($zfMail['smtp_user']) && !empty($zfMail['smtp_pass']);

    define('MAIL_USES_DOMAIN', $zfUseDomain);
    define('MAIL_HOST', $zfUseDomain ? (string) ($zfMail['smtp_host'] ?? 'smtp.hostinger.com') : 'smtp.gmail.com');
    define('MAIL_PORT', $zfUseDomain ? (int) ($zfMail['smtp_port'] ?? 587) : 587);       // 587 + STARTTLS ('tls') on both
    define('MAIL_USER', $zfUseDomain ? (string) $zfMail['smtp_user'] : (string) ($zfMail['mail_user'] ?? ''));   // login AND From address
    define('MAIL_PASS', $zfUseDomain ? (string) $zfMail['smtp_pass'] : (string) ($zfMail['mail_pass'] ?? ''));
    // The public contact form used its own Gmail app password; with the domain mailbox it's the same login.
    define('CONTACT_MAIL_PASS', $zfUseDomain ? (string) $zfMail['smtp_pass'] : (string) ($zfMail['contact_mail_pass'] ?? ''));
    define('MAIL_FROM_NAME', 'ZEBRA FOUNDATION');
    // Where admin notifications are delivered and where student replies go.
    define('MAIL_ADMIN_INBOX', (string) ($zfMail['admin_inbox'] ?? ($zfMail['mail_user'] ?? MAIL_USER)));
    unset($zfMail, $zfUseDomain);
}

if (!function_exists('zf_mail_reply_to_admin')) {
    /** Replies to any site email go to the admin inbox (not to noreply@). */
    function zf_mail_reply_to_admin($mail): void
    {
        if (MAIL_ADMIN_INBOX !== '' && strcasecmp(MAIL_ADMIN_INBOX, MAIL_USER) !== 0) {
            $mail->clearReplyTos();
            $mail->addReplyTo(MAIL_ADMIN_INBOX, MAIL_FROM_NAME);
        }
    }
}
