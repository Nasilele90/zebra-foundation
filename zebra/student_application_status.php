<?php
/**
 * Application status — the student's own applications only:
 * a stage-by-stage journey rail, notes from the admissions team,
 * status history and the offer letter download once one is uploaded.
 */
require_once __DIR__ . '/includes/auth_student.php';
require_once __DIR__ . '/includes/ui.php';

$uid   = (int) $student['id'];
$email = (string) $student['email'];

$apps = [];
$stmt = $conn->prepare('SELECT a.*, s.title AS scholarship_title, s.reference_number AS scholarship_ref
                        FROM student_applications a LEFT JOIN scholarships s ON s.id = a.scholarship_id
                        WHERE a.user_id = ? OR (a.user_id IS NULL AND a.email = ?)
                        ORDER BY a.submitted_at DESC');
$stmt->bind_param('is', $uid, $email);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $apps[] = $row;
}
$stmt->close();

/* Status history for all listed applications, oldest first. */
$history = [];
if ($apps) {
    $ids = array_map('intval', array_column($apps, 'id'));
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("SELECT application_id, status, remarks, changed_at
                            FROM application_status_history
                            WHERE application_id IN ($in)
                            ORDER BY changed_at ASC, id ASC");
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $history[(int) $row['application_id']][] = $row;
    }
    $stmt->close();
}

/** The 7 stages of the journey rail, in order. */
const TRACK_STAGES = ['Submitted', 'Under Review', 'Processing', 'Accepted', 'Offer Letter', 'Visa', 'Completed'];

/** Which rail stage a status sits at. */
function track_stage(string $status): int
{
    return match ($status) {
        'Under Review'        => 1,
        'Under Process'       => 2,
        'Accepted', 'Rejected'=> 3,
        'Offer Letter Issued' => 4,
        'Visa Processing'     => 5,
        'Completed'           => 6,
        default               => 0, // Pending
    };
}

/** Timeline dot tone for a status ('' = royal default). */
function tl_tone(string $status): string
{
    return match (zfms_status_tone($status)) {
        'green' => 'emerald',
        'red'   => 'red',
        'amber' => 'gold',
        default => '',
    };
}

$name = trim($student['first_name'] . ' ' . $student['last_name']);

/* Page layout lives in includes/views/student_status.php */
require __DIR__ . '/includes/views/student_status.php';
