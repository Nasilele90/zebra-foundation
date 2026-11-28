<?php
require_once __DIR__ . '/includes/auth_student.php';
require_once __DIR__ . '/includes/ui.php';

$uid = (int) $student['id'];

/* Submit a testimonial (goes to the review queue as 'pending') */
if (isset($_POST['submit_testimonial'])) {
    $text   = trim($_POST['testimonial'] ?? '');
    $rating = min(5, max(1, (int) ($_POST['rating'] ?? 0)));
    $course = trim($_POST['course'] ?? '');

    if ($text === '' || (int) ($_POST['rating'] ?? 0) < 1) {
        flash_set('error', 'Please write your story and pick a star rating before submitting.');
    } else {
        $stmt = $conn->prepare("INSERT INTO testimonials (user_id, testimonial, rating, course, status, created_at)
                                VALUES (?, ?, ?, ?, 'pending', NOW())");
        $stmt->bind_param('isis', $uid, $text, $rating, $course);
        if ($stmt->execute()) {
            flash_set('success', 'Thank you for sharing. Your story is now waiting for approval by the team.');
        } else {
            flash_set('error', 'Your testimonial could not be submitted. Please try again.');
        }
        $stmt->close();
    }
    header('Location: student_Testemonials.php');
    exit;
}

/* Approved testimonials from all students */
$approved = [];
if ($res = $conn->query("SELECT t.testimonial, t.rating, t.course, t.created_at,
                                u.first_name, u.last_name, u.photo, u.country
                         FROM testimonials t
                         JOIN users u ON t.user_id = u.id
                         WHERE t.status = 'approved'
                         ORDER BY t.created_at DESC LIMIT 12")) {
    while ($r = $res->fetch_assoc()) {
        $approved[] = $r;
    }
    $res->close();
}

/* My own submissions and their review status */
$mine = [];
$stmt = $conn->prepare('SELECT testimonial, rating, course, status, created_at
                        FROM testimonials WHERE user_id = ? ORDER BY created_at DESC');
$stmt->bind_param('i', $uid);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    $mine[] = $r;
}
$stmt->close();

$name = trim($student['first_name'] . ' ' . $student['last_name']);

/* Page layout lives in includes/views/student_stories.php */
require __DIR__ . '/includes/views/student_stories.php';
