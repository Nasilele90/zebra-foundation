<?php
/**
 * Student account access — reset a student's password or change their
 * sign-in email on their behalf (lost access, typo at registration, etc).
 */
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once __DIR__ . '/includes/email_verification.php'; // verification_email_problem()

/** Fetch a student by id, or null. */
function za_find_student(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare('SELECT id, first_name, last_name, email FROM users WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/* ---- Reset a student's password ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_change_password'])) {
    $studentId = (int) ($_POST['student_id'] ?? 0);
    $new       = $_POST['new_password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $student   = za_find_student($conn, $studentId);

    if (!$student) {
        flash_set('error', 'That student no longer exists.');
    } elseif (strlen($new) < 8) {
        flash_set('error', 'The new password must be at least 8 characters.');
    } elseif ($new !== $confirm) {
        flash_set('error', 'The new passwords do not match.');
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->bind_param('si', $hash, $studentId);
        $name = trim($student['first_name'] . ' ' . $student['last_name']);
        $stmt->execute()
            ? flash_set('success', "Password updated for {$name}.")
            : flash_set('error', 'The password could not be updated. Please try again.');
        $stmt->close();
    }
    header('Location: manage-student-access.php');
    exit;
}

/* ---- Change a student's sign-in email ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_change_email'])) {
    $studentId = (int) ($_POST['student_id'] ?? 0);
    $newEmail  = strtolower(trim($_POST['new_email'] ?? ''));
    $student   = za_find_student($conn, $studentId);

    if (!$student) {
        flash_set('error', 'That student no longer exists.');
    } elseif (($problem = verification_email_problem($newEmail)) !== '') {
        flash_set('error', $problem);
    } elseif ($newEmail === strtolower($student['email'])) {
        flash_set('warning', 'That is already their sign-in email — nothing changed.');
    } else {
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $stmt->bind_param('si', $newEmail, $studentId);
        $stmt->execute();
        $taken = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($taken) {
            flash_set('error', 'Another student already uses that email.');
        } else {
            // Force re-verification of the new address before the student can sign in again.
            $stmt = $conn->prepare('UPDATE users SET email = ?, email_verified = 0, verify_code = NULL, verify_expires = NULL WHERE id = ?');
            $stmt->bind_param('si', $newEmail, $studentId);
            $name = trim($student['first_name'] . ' ' . $student['last_name']);
            $stmt->execute()
                ? flash_set('success', "Email updated for {$name}. They'll need to verify {$newEmail} the next time they sign in.")
                : flash_set('error', 'The email could not be updated. Please try again.');
            $stmt->close();
        }
    }
    header('Location: manage-student-access.php');
    exit;
}

$students = [];
if ($res = $conn->query('SELECT id, first_name, last_name, email, country, photo FROM users ORDER BY first_name, last_name')) {
    while ($r = $res->fetch_assoc()) {
        $students[] = $r;
    }
    $res->close();
}

/* Page layout lives in includes/views/admin_students_access.php */
require __DIR__ . '/includes/views/admin_students_access.php';
