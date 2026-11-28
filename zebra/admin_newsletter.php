<?php
/**
 * Newsletter subscribers — manage the mailing list that receives an email
 * (with the scholarship photo) whenever a scholarship is published via
 * admin_add_scholarship.php with "Also email newsletter subscribers" ticked.
 */
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once __DIR__ . '/includes/newsletter.php'; // NEWSLETTER_SCHOLARSHIPS_URL

/* Add a subscriber manually */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_email'])) {
    $name  = trim($_POST['add_name'] ?? '');
    $email = strtolower(trim($_POST['add_email'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash_set('error', 'Please enter a valid email address.');
    } else {
        $token = bin2hex(random_bytes(16));
        $stmt = $conn->prepare('INSERT INTO newsletter_subscribers (name, email, token) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $name, $email, $token);
        if ($stmt->execute()) {
            flash_set('success', $email . ' added to the newsletter.');
        } elseif ($conn->errno === 1062) {
            flash_set('warning', $email . ' is already on the list.');
        } else {
            flash_set('error', 'Could not add the subscriber. Please try again.');
        }
        $stmt->close();
    }
    header('Location: admin_newsletter.php');
    exit;
}

/* Remove a subscriber (confirm modal) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_subscriber_id'])) {
    $delId = (int) $_POST['delete_subscriber_id'];
    if ($delId > 0) {
        $stmt = $conn->prepare('DELETE FROM newsletter_subscribers WHERE id = ?');
        $stmt->bind_param('i', $delId);
        $stmt->execute()
            ? flash_set('success', 'Subscriber removed.')
            : flash_set('error', 'Could not remove the subscriber.');
        $stmt->close();
    }
    header('Location: admin_newsletter.php');
    exit;
}

$subscribers = [];
if ($res = $conn->query('SELECT id, name, email, status, created_at FROM newsletter_subscribers ORDER BY created_at DESC')) {
    while ($r = $res->fetch_assoc()) {
        $subscribers[] = $r;
    }
    $res->close();
}

$active = count(array_filter($subscribers, fn ($s) => $s['status'] === 'active'));
$unsub  = count($subscribers) - $active;
$thisMonth = count(array_filter($subscribers, function ($s) {
    $ts = safe_strtotime($s['created_at']);
    return $ts !== false && date('Y-m', $ts) === date('Y-m');
}));

/* Page layout lives in includes/views/admin_newsletter_view.php */
require __DIR__ . '/includes/views/admin_newsletter_view.php';
