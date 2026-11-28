<?php
/**
 * Admin > Email campaign — write an announcement with a button link
 * (default https://www.zebrafoundation.in/) and send it to a test inbox,
 * newsletter subscribers, all students, or everyone.
 * Layout: includes/views/admin_campaign_view.php. Logic: includes/campaign_mail.php.
 */
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once __DIR__ . '/includes/campaign_mail.php';

/* ---------- Live preview (AJAX, CSRF-checked by auth_admin.php) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['preview'])) {
    [$d] = zf_campaign_input($_POST);
    $firstName = 'Mubiana';   // sample name for the greeting in the preview
    header('Content-Type: text/html; charset=utf-8');
    echo zf_campaign_html($d, !empty($_POST['has_image']) ? '__ZF_PREVIEW_IMAGE__' : '', $firstName,
        $d['audience'] === 'students' ? '' : '#unsubscribe-preview');
    exit;
}

/* ---------- Send ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_campaign'])) {
    [$d, $errors] = zf_campaign_input($_POST);
    $draft = $_SESSION['campaign_draft'] ?? [];

    /* Optional image: new upload, or keep the one from the previous (test) send */
    $imagePath = '';
    $f = $_FILES['image'] ?? null;
    if ($f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $info = ($f['error'] === UPLOAD_ERR_OK && $f['size'] <= 8 * 1024 * 1024) ? @getimagesize($f['tmp_name']) : false;
        $ext  = $info ? (['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$info['mime']] ?? '') : '';
        if ($ext === '') {
            $errors[] = 'The image must be a JPG, PNG, WebP or GIF of at most 8 MB.';
        } else {
            $rel = 'uploads/campaign_' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (move_uploaded_file($f['tmp_name'], __DIR__ . '/' . $rel)) {
                $imagePath = $rel;
            } else {
                $errors[] = 'The image could not be saved. Please try again.';
            }
        }
    } elseif (!empty($_POST['keep_image']) && !empty($draft['image']) && is_file(__DIR__ . '/' . $draft['image'])) {
        $imagePath = $draft['image'];
    }

    if ($d['audience'] !== 'test' && empty($_POST['confirm_send'])) {
        $errors[] = 'Tick the confirmation box to send to real recipients.';
    }

    /* Remember the draft so a test send can be followed by the real one without retyping */
    $_SESSION['campaign_draft'] = [
        'subject' => $d['subject'], 'headline' => $d['headline'], 'message' => $d['message'],
        'points' => implode("\n", $d['points']), 'btn_text' => $d['btn_text'], 'btn_url' => $d['btn_url'],
        'greeting' => $d['greeting'], 'audience' => $d['audience'], 'image' => $imagePath,
    ];

    if ($errors) {
        foreach ($errors as $err) {
            flash_set('error', $err);
        }
    } else {
        [$sent, $failed, $total] = zf_campaign_send($conn, $d, $imagePath === '' ? '' : __DIR__ . '/' . $imagePath, (int) $admin_id);
        $who = ['test' => 'your inbox (' . MAIL_ADMIN_INBOX . ')', 'subscribers' => 'newsletter subscribers', 'students' => 'students', 'everyone' => 'students and subscribers'][$d['audience']];
        if ($total === 0) {
            flash_set('warning', 'Nobody to send to in that list yet.');
        } elseif ($sent > 0) {
            flash_set('success', ($d['audience'] === 'test' ? 'Test sent to ' : 'Campaign sent to ') . ($d['audience'] === 'test' ? $who : $sent . ' of ' . $total . ' ' . $who) . '.'
                . ($failed ? ' ' . $failed . ' could not be delivered.' : '')
                . ($d['audience'] === 'test' ? ' Check it, then choose an audience and send for real.' : ''));
            if ($d['audience'] !== 'test') {
                unset($_SESSION['campaign_draft']);   // done — start fresh next time
            }
        } else {
            flash_set('error', 'The email could not be sent. Check the mail settings and try again.');
        }
    }
    header('Location: admin_campaign.php');
    exit;
}

$draft   = $_SESSION['campaign_draft'] ?? [];
$counts  = zf_campaign_counts($conn);
$history = zf_campaign_history($conn);

require __DIR__ . '/includes/views/admin_campaign_view.php';
