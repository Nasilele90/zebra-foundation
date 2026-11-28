<?php
/**
 * Admin > Homepage popup — upload a photo with a link; it pops up ONCE for
 * each visitor of the homepage (index.php). Publishing a new one (or turning
 * an old one back on) shows it once again to everybody.
 * Layout: includes/views/admin_announcement_view.php.
 */
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once dirname(__DIR__) . '/includes/announcement.php';

const ANNOUNCE_DEFAULT_URL = 'https://www.zebrafoundation.in/scholarships.php';

function za_announce_valid_url(string $u): bool
{
    return (bool) preg_match('~^https?://[^\s<>"]+$~i', $u) && filter_var($u, FILTER_VALIDATE_URL);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /* ---- Publish a new popup ---- */
    if (isset($_POST['publish'])) {
        $title = trim(mb_substr((string) ($_POST['title'] ?? ''), 0, 160));
        $link  = trim(mb_substr((string) ($_POST['link_url'] ?? ''), 0, 500));
        $f     = $_FILES['image'] ?? null;
        $err   = '';
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $err = 'Please choose a photo to upload.';
        } elseif ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 10 * 1024 * 1024) {
            $err = 'The photo must be at most 10 MB.';
        } elseif ($link !== '' && !za_announce_valid_url($link)) {
            $err = 'The link must be a full web address starting with https:// (for example https://www.zebrafoundation.in/).';
        }
        $saved = '';
        if ($err === '') {
            $saved = zf_announce_store_image($f['tmp_name'], __DIR__ . '/uploads', 'announce_' . bin2hex(random_bytes(8)));
            if ($saved === '') {
                $err = 'That file is not a JPG, PNG or WebP photo we can read.';
            }
        }
        if ($err !== '') {
            flash_set('error', $err);
        } else {
            $rel = 'zebra/uploads/' . basename($saved);   // relative to the site root (index.php)
            $conn->query('UPDATE site_announcements SET is_active = 0 WHERE is_active = 1');
            $stmt = $conn->prepare('INSERT INTO site_announcements (title, image_path, link_url, is_active, published_at, created_by) VALUES (?, ?, ?, 1, NOW(), ?)');
            $aid = (int) $admin_id;
            $stmt->bind_param('sssi', $title, $rel, $link, $aid);
            $stmt->execute();
            $stmt->close();
            flash_set('success', 'Popup published. Every visitor will see it once the next time they open the homepage.');
        }
    }

    /* ---- Turn on / off ---- */
    if (isset($_POST['toggle_id'])) {
        $id = (int) $_POST['toggle_id'];
        $on = ($_POST['state'] ?? '') === 'on';
        if ($on) {
            $conn->query('UPDATE site_announcements SET is_active = 0 WHERE is_active = 1');
            $stmt = $conn->prepare('UPDATE site_announcements SET is_active = 1, published_at = NOW() WHERE id = ?');
        } else {
            $stmt = $conn->prepare('UPDATE site_announcements SET is_active = 0 WHERE id = ?');
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        flash_set('success', $on ? 'Popup turned on — visitors will see it once again.' : 'Popup turned off. It no longer appears on the homepage.');
    }

    /* ---- Delete ---- */
    if (isset($_POST['delete_id'])) {
        $id = (int) $_POST['delete_id'];
        $stmt = $conn->prepare('SELECT image_path FROM site_announcements WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row) {
            $stmt = $conn->prepare('DELETE FROM site_announcements WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            $file = dirname(__DIR__) . '/' . $row['image_path'];
            if (preg_match('~^zebra/uploads/announce_[a-f0-9]+\.(jpg|png)$~', (string) $row['image_path']) && is_file($file)) {
                @unlink($file);
            }
            flash_set('success', 'Popup deleted.');
        }
    }
    header('Location: admin_announcement.php');
    exit;
}

$items = [];
if ($res = @$conn->query('SELECT a.*, u.email AS by_email FROM site_announcements a LEFT JOIN admin_users u ON u.id = a.created_by ORDER BY a.is_active DESC, a.id DESC LIMIT 30')) {
    while ($r = $res->fetch_assoc()) {
        $items[] = $r;
    }
    $res->close();
}
$active = $items && (int) $items[0]['is_active'] === 1 ? $items[0] : null;

require __DIR__ . '/includes/views/admin_announcement_view.php';
