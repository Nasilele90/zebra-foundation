<?php
/**
 * Newsletter subscription endpoint.
 * Accepts POST { email } from the footer newsletter form on every page
 * (via newsletter.js) and stores it in `newsletter_subscribers` — the same
 * table managed in zebra/admin_newsletter.php and used for scholarship
 * announcement emails.
 *
 * Subscribing is instant: a valid address becomes 'active' immediately and
 * no confirmation email is sent.
 *
 * Protection against junk sign-ups:
 *   1. Syntax validation (FILTER_VALIDATE_EMAIL) + length limit
 *   2. Disposable / throwaway email domains are rejected
 *   3. The domain must have MX (or A) DNS records
 *   4. Rate limit: 10 sign-up attempts per visitor IP per hour
 * Each subscriber still gets a private token, used by the one-click
 * unsubscribe link in every newsletter.
 *
 * Always responds with JSON: { ok: bool, message: string }
 */
require_once 'connect.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

function respond(bool $ok, string $message, int $status = 200): void
{
    http_response_code($status);
    echo json_encode(['ok' => $ok, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request.', 405);
}

/* Rate limit per visitor IP — every attempt counts, valid or not
   (stops scripted mass sign-ups and junk floods) */
if (zf_throttle_blocked($conn, 'subscribe-ip', zf_client_ip(), 10, 3600)) {
    respond(false, 'Too many subscription attempts. Please try again later.', 429);
}
zf_throttle_hit($conn, 'subscribe-ip', zf_client_ip(), 3600);

$email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));

if ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Please enter a valid email address.', 422);
}

$domain = substr(strrchr($email, '@'), 1);

/* Disposable / temporary email providers */
$disposableDomains = [
    'mailinator.com', 'yopmail.com', 'guerrillamail.com', 'sharklasers.com',
    'tempmail.com', 'temp-mail.org', 'tempail.com', '10minutemail.com',
    'trashmail.com', 'getnada.com', 'maildrop.cc', 'dispostable.com',
    'fakeinbox.com', 'mintemail.com', 'mohmal.com', 'emailondeck.com',
    'mailnesia.com', 'throwawaymail.com', 'mytemp.email', 'tmpmail.net',
];
if (in_array($domain, $disposableDomains, true)) {
    respond(false, 'Temporary email addresses are not accepted. Please use your real email.', 422);
}

/* The domain must exist and be able to receive mail
   (trailing dot prevents the resolver appending a local search suffix) */
if (!checkdnsrr($domain . '.', 'MX') && !checkdnsrr($domain . '.', 'A')) {
    respond(false, 'That email domain does not exist. Please check for typos.', 422);
}

/* Subscribe immediately */
try {
    $stmt = $conn->prepare('SELECT id, status FROM newsletter_subscribers WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing && $existing['status'] === 'active') {
        respond(true, 'You are already subscribed. Thank you!');
    }

    $token = bin2hex(random_bytes(16));   // used only for the unsubscribe link
    if ($existing) {
        // Previously pending or unsubscribed: switch back on with a fresh token
        $stmt = $conn->prepare("UPDATE newsletter_subscribers SET status = 'active', token = ? WHERE id = ?");
        $stmt->bind_param('si', $token, $existing['id']);
    } else {
        $name = '';
        $stmt = $conn->prepare("INSERT INTO newsletter_subscribers (name, email, token, status) VALUES (?, ?, ?, 'active')");
        $stmt->bind_param('sss', $name, $email, $token);
    }
    $stmt->execute();
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {      // two requests at the same moment
        respond(true, 'You are subscribed. Thank you!');
    }
    error_log('Newsletter subscribe failed: ' . $e->getMessage());
    respond(false, 'Something went wrong. Please try again later.', 500);
}

respond(true, 'You are subscribed! You will receive new scholarship opportunities and announcements by email.');
