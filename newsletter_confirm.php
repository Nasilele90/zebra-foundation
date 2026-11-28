<?php
/**
 * Newsletter double opt-in confirmation endpoint.
 * Public — reached from the "Confirm subscription" link emailed by
 * subscribe.php. Flips the subscriber from 'pending' to 'active'.
 */
require_once 'connect.php';

$token = (string) ($_GET['t'] ?? '');
$ok = false;
$already = false;

if (preg_match('/^[a-f0-9]{32}$/', $token)) {
    $stmt = $conn->prepare('SELECT id, status FROM newsletter_subscribers WHERE token = ?');
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $sub = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($sub) {
        if ($sub['status'] === 'active') {
            $already = true;
            $ok = true;
        } elseif ($sub['status'] === 'pending') {
            $stmt = $conn->prepare("UPDATE newsletter_subscribers SET status = 'active' WHERE id = ?");
            $stmt->bind_param('i', $sub['id']);
            $ok = $stmt->execute();
            $stmt->close();
        }
        // 'unsubscribed' tokens stay invalid — re-subscribing issues a new one
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $ok ? 'Subscription confirmed' : 'Invalid link' ?> · Zebra Foundation</title>
<style>
  body { margin: 0; font-family: 'Segoe UI', Arial, sans-serif; background: #F5F7F5;
         display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; box-sizing: border-box; }
  .card { max-width: 430px; width: 100%; background: #fff; border-radius: 18px; padding: 38px 32px;
          text-align: center; box-shadow: 0 2px 4px rgba(16,22,19,.05), 0 18px 40px -18px rgba(16,22,19,.18); }
  .ico { width: 64px; height: 64px; margin: 0 auto 18px; border-radius: 20px; display: flex;
         align-items: center; justify-content: center; font-size: 26px;
         background: <?= $ok ? '#EAF3EE' : '#F7E6E4' ?>; color: <?= $ok ? '#176448' : '#AC3A31' ?>; }
  h1 { font-size: 20px; margin: 0 0 8px; color: #141B17; }
  p  { font-size: 14px; line-height: 1.65; color: #5F6B64; margin: 0; }
  a  { color: #176448; }
</style>
</head>
<body>
  <div class="card">
    <div class="ico"><?= $ok ? '&#10003;' : '&#33;' ?></div>
    <?php if ($ok && $already): ?>
      <h1>You're already subscribed</h1>
      <p>This email address already receives Zebra Foundation scholarship alerts.
         <a href="index.php">Back to the website</a>.</p>
    <?php elseif ($ok): ?>
      <h1>Subscription confirmed</h1>
      <p>Thank you! You will now receive scholarship opportunities and program
         announcements from Zebra Foundation.
         <a href="index.php">Back to the website</a>.</p>
    <?php else: ?>
      <h1>Invalid confirmation link</h1>
      <p>This link is incomplete or has expired. Please subscribe again from the
         website footer to receive a fresh confirmation email.</p>
    <?php endif; ?>
  </div>
</body>
</html>
