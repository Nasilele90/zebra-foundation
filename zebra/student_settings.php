<?php
require_once __DIR__ . '/includes/auth_student.php';
require_once __DIR__ . '/includes/ui.php';

$uid = (int) $student['id'];

/* Update profile details */
if (isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name'] ?? '');
    $country    = trim($_POST['country'] ?? '');
    $dob        = $_POST['dob'] ?? '';
    $error      = '';

    if ($first_name === '' || $last_name === '' || $country === '' || $dob === '') {
        $error = 'Please fill in every profile field.';
    }

    $photo_path = $student['photo'];
    if ($error === '' && !empty($_FILES['photo']['name'])) {
        $up = handle_upload($_FILES['photo'], ['jpg', 'jpeg', 'png', 'webp'], 'photo');
        if ($up['ok']) {
            $photo_path = $up['path'];
        } else {
            $error = $up['error'];
        }
    }

    if ($error === '') {
        $stmt = $conn->prepare('UPDATE users SET first_name = ?, last_name = ?, country = ?, dob = ?, photo = ? WHERE id = ?');
        $stmt->bind_param('sssssi', $first_name, $last_name, $country, $dob, $photo_path, $uid);
        if ($stmt->execute()) {
            flash_set('success', 'Profile updated.');
        } else {
            $error = 'Your profile could not be updated. Please try again.';
        }
        $stmt->close();
    }
    if ($error !== '') {
        flash_set('error', $error);
    }
    header('Location: student_settings.php');
    exit;
}

/* Change password */
if (isset($_POST['update_password'])) {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $stmt = $conn->prepare('SELECT password FROM users WHERE id = ?');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row || !password_verify($current, $row['password'])) {
        flash_set('error', 'Your current password is incorrect.');
    } elseif (strlen($new) < 8) {
        flash_set('error', 'Your new password must be at least 8 characters.');
    } elseif ($new !== $confirm) {
        flash_set('error', 'New password and confirmation do not match.');
    } else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->bind_param('si', $hashed, $uid);
        if ($stmt->execute()) {
            flash_set('success', 'Password updated — use it next time you sign in.');
        } else {
            flash_set('error', 'Your password could not be updated. Please try again.');
        }
        $stmt->close();
    }
    header('Location: student_settings.php');
    exit;
}

$name = trim($student['first_name'] . ' ' . $student['last_name']);

/* Page layout lives in includes/views/student_settings_view.php */
require __DIR__ . '/includes/views/student_settings_view.php';
