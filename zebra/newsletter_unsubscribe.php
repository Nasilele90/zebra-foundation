<?php
/**
 * One-click unsubscribe endpoint for newsletter emails.
 * Public — reached from the "Unsubscribe" link in every announcement email.
 */
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/connect.php';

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
        if ($sub['status'] === 'unsubscribed') {
            $already = true;
            $ok = true;
        } else {
            $stmt = $conn->prepare("UPDATE newsletter_subscribers SET status = 'unsubscribed' WHERE id = ?");
            $stmt->bind_param('i', $sub['id']);
            $ok = $stmt->execute();
            $stmt->close();
        }
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $ok ? 'Unsubscribed' : 'Invalid link' ?> · Zebra Foundation</title>
<link rel="icon" type="image/png" sizes="32x32" href="../assets/brand/favicon-32.png">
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
      <h1>You're already unsubscribed</h1>
      <p>This email address no longer receives Zebra Foundation scholarship alerts.</p>
    <?php elseif ($ok): ?>
      <h1>You've been unsubscribed</h1>
      <p>You will no longer receive scholarship alerts from Zebra Foundation.
         Changed your mind? Contact us and we'll add you back.</p>
    <?php else: ?>
      <h1>Invalid unsubscribe link</h1>
      <p>This link is incomplete or has expired. Please use the unsubscribe link
         from a recent Zebra Foundation email.</p>
    <?php endif; ?>
  </div>
</body>
</html>
