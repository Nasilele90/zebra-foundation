<?php
require_once __DIR__ . '/includes/auth_student.php';
require_once __DIR__ . '/includes/ui.php';

/* Send a message to the team (contact inbox: `messages`) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cName   = trim($_POST['name'] ?? '');
    $cEmail  = trim($_POST['email'] ?? '');
    $tel     = trim($_POST['tel'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($cName === '' || $cEmail === '' || $tel === '' || $subject === '' || $message === '') {
        flash_set('error', 'Please fill in every field before sending.');
    } else {
        $stmt = $conn->prepare('INSERT INTO messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sssss', $cName, $cEmail, $tel, $subject, $message);
        if ($stmt->execute()) {
            flash_set('success', 'Message sent. The team usually responds within one working day.');
        } else {
            flash_set('error', 'Your message could not be sent. Please try again.');
        }
        $stmt->close();
    }
    header('Location: contact.php');
    exit;
}

$name = trim($student['first_name'] . ' ' . $student['last_name']);

/* Page layout lives in includes/views/student_support.php */
require __DIR__ . '/includes/views/student_support.php';
