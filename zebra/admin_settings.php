<?php
/**
 * Admin account settings — change password, change sign-in email, and
 * manage who has console access (add / remove admin accounts).
 */
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once __DIR__ . '/includes/email_verification.php'; // verification_email_problem()

/** Current admin's stored password hash. */
function za_admin_hash(mysqli $conn, int $adminId): string
{
    $stmt = $conn->prepare('SELECT password FROM admin_users WHERE id = ?');
    $stmt->bind_param('i', $adminId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (string) ($row['password'] ?? '');
}

/* ---- Change password ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_change_password'])) {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!password_verify($current, za_admin_hash($conn, $admin_id))) {
        flash_set('error', 'Your current password is not right.');
    } elseif (strlen($new) < 8) {
        flash_set('error', 'The new password must be at least 8 characters.');
    } elseif ($new !== $confirm) {
        flash_set('error', 'The new passwords do not match.');
    } elseif ($new === $current) {
        flash_set('warning', 'That is already your password — nothing changed.');
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE admin_users SET password = ? WHERE id = ?');
        $stmt->bind_param('si', $hash, $admin_id);
        $stmt->execute()
            ? flash_set('success', 'Password updated. Use the new one next time you sign in.')
            : flash_set('error', 'The password could not be updated. Please try again.');
        $stmt->close();
    }
    header('Location: admin_settings.php');
    exit;
}

/* ---- Profile photo (shown in the sidebar and topbar) ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_change_photo'])) {
    $up = handle_upload($_FILES['photo'] ?? [], ['jpg', 'jpeg', 'png', 'webp'], 'admin');
    if (!$up['ok']) {
        flash_set('error', $up['error']);
    } else {
        // First upload on a fresh deploy: the column may not exist yet.
        $conn->query('ALTER TABLE admin_users ADD COLUMN photo VARCHAR(255) NULL DEFAULT NULL');
        $stmt = $conn->prepare('UPDATE admin_users SET photo = ? WHERE id = ?');
        $stmt->bind_param('si', $up['path'], $admin_id);
        if ($stmt->execute()) {
            if ($admin_photo !== '' && str_starts_with(basename($admin_photo), 'admin_')
                && is_file(__DIR__ . '/' . $admin_photo)) {
                @unlink(__DIR__ . '/' . $admin_photo);
            }
            flash_set('success', 'Profile photo updated.');
        } else {
            flash_set('error', 'The photo could not be saved. Please try again.');
        }
        $stmt->close();
    }
    header('Location: admin_settings.php');
    exit;
}

/* ---- Remove profile photo ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_remove_photo'])) {
    if ($admin_photo !== '') {
        $stmt = $conn->prepare('UPDATE admin_users SET photo = NULL WHERE id = ?');
        $stmt->bind_param('i', $admin_id);
        if ($stmt->execute()) {
            if (str_starts_with(basename($admin_photo), 'admin_') && is_file(__DIR__ . '/' . $admin_photo)) {
                @unlink(__DIR__ . '/' . $admin_photo);
            }
            flash_set('success', 'Profile photo removed — back to initials.');
        } else {
            flash_set('error', 'The photo could not be removed. Please try again.');
        }
        $stmt->close();
    }
    header('Location: admin_settings.php');
    exit;
}

/* ---- Change sign-in email ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_change_email'])) {
    $newEmail = strtolower(trim($_POST['new_email'] ?? ''));
    $password = $_POST['email_password'] ?? '';

    if (!password_verify($password, za_admin_hash($conn, $admin_id))) {
        flash_set('error', 'Your password is not right — email unchanged.');
    } elseif (($problem = verification_email_problem($newEmail)) !== '') {
        flash_set('error', $problem);
    } elseif ($newEmail === strtolower($admin_email)) {
        flash_set('warning', 'That is already your sign-in email — nothing changed.');
    } else {
        $stmt = $conn->prepare('SELECT id FROM admin_users WHERE email = ? AND id != ?');
        $stmt->bind_param('si', $newEmail, $admin_id);
        $stmt->execute();
        $taken = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($taken) {
            flash_set('error', 'Another admin already uses that email.');
        } else {
            $stmt = $conn->prepare('UPDATE admin_users SET email = ? WHERE id = ?');
            $stmt->bind_param('si', $newEmail, $admin_id);
            if ($stmt->execute()) {
                $_SESSION['admin_email'] = $newEmail;
                flash_set('success', 'Sign-in email changed to ' . $newEmail . '.');
            } else {
                flash_set('error', 'The email could not be updated. Please try again.');
            }
            $stmt->close();
        }
    }
    header('Location: admin_settings.php');
    exit;
}

/* ---- Add a new admin ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_add_admin'])) {
    $newEmail = strtolower(trim($_POST['admin_email_new'] ?? ''));
    $newPass  = $_POST['admin_password_new'] ?? '';
    $myPass   = $_POST['admin_confirm_own'] ?? '';

    if (!password_verify($myPass, za_admin_hash($conn, $admin_id))) {
        flash_set('error', 'Your own password is not right — no admin was added.');
    } elseif (($problem = verification_email_problem($newEmail)) !== '') {
        flash_set('error', $problem);
    } elseif (strlen($newPass) < 8) {
        flash_set('error', 'The new admin\'s password must be at least 8 characters.');
    } else {
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO admin_users (email, password) VALUES (?, ?)');
        $stmt->bind_param('ss', $newEmail, $hash);
        if ($stmt->execute()) {
            flash_set('success', $newEmail . ' can now sign in to the console.');
        } elseif ($conn->errno === 1062) {
            flash_set('error', 'An admin with that email already exists.');
        } else {
            flash_set('error', 'The admin could not be added. Please try again.');
        }
        $stmt->close();
    }
    header('Location: admin_settings.php');
    exit;
}

/* ---- Remove another admin (confirm modal) ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_admin_id'])) {
    $delId = (int) $_POST['delete_admin_id'];
    if ($delId === $admin_id) {
        flash_set('error', 'You cannot remove your own account while signed in with it.');
    } elseif ($delId > 0) {
        $stmt = $conn->prepare('DELETE FROM admin_users WHERE id = ?');
        $stmt->bind_param('i', $delId);
        $stmt->execute() && $stmt->affected_rows > 0
            ? flash_set('success', 'Admin access removed.')
            : flash_set('error', 'That admin account no longer exists.');
        $stmt->close();
    }
    header('Location: admin_settings.php');
    exit;
}

$admins = [];
if ($res = $conn->query('SELECT id, email FROM admin_users ORDER BY id ASC')) {
    while ($r = $res->fetch_assoc()) {
        $admins[] = $r;
    }
    $res->close();
}

require __DIR__ . '/includes/views/admin_settings_view.php';
