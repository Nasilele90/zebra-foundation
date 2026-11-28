<?php
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';

/* Delete a student (and their stored photo) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = (int) $_POST['delete_id'];

    $stmt = $conn->prepare('SELECT photo FROM users WHERE id = ?');
    $stmt->bind_param('i', $delete_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        flash_set('error', 'That student no longer exists.');
    } else {
        $photo = trim((string) $row['photo']);
        if ($photo !== '' && !preg_match('~^https?://~i', $photo) && file_exists(__DIR__ . '/' . $photo)) {
            @unlink(__DIR__ . '/' . $photo);
        }
        $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
        $stmt->bind_param('i', $delete_id);
        if ($stmt->execute()) {
            flash_set('success', 'Student account deleted.');
        } else {
            flash_set('error', 'The student could not be deleted. Please try again.');
        }
        $stmt->close();
    }
    header('Location: manage-student.php');
    exit;
}

$users = [];
if ($res = $conn->query('SELECT id, first_name, last_name, email, country, dob, photo
                         FROM users ORDER BY id DESC')) {
    while ($r = $res->fetch_assoc()) {
        $users[] = $r;
    }
    $res->close();
}

/* Page layout lives in includes/views/admin_students_manage.php */
require __DIR__ . '/includes/views/admin_students_manage.php';
