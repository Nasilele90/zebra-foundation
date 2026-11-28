<?php
/**
 * Ephemeral certificate preview — builds the PDF from the submitted form
 * values and streams it inline, without touching the database. Reached via
 * the "Preview PDF" button's formaction/formtarget on the generate form in
 * admin_bonafide.php, so it opens in a new tab.
 */
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/bonafide_pdf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$studentId = (int) ($_POST['user_id'] ?? 0);
$stmt = $conn->prepare('SELECT first_name, last_name, country, photo FROM users WHERE id = ?');
$stmt->bind_param('i', $studentId);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    http_response_code(404);
    exit('Student not found.');
}

$photoAbs = null;
if (!empty($student['photo'])) {
    $candidate = __DIR__ . '/' . ltrim((string) $student['photo'], '/');
    if (file_exists($candidate) && @getimagesize($candidate)) {
        $photoAbs = $candidate;
    }
}

$bytes = zfms_build_certificate_pdf([
    'cert_number'       => 'PREVIEW',
    'verification_code' => 'PREVIEW - NOT VALID',
    'student_name'      => trim($student['first_name'] . ' ' . $student['last_name']),
    'student_id'        => $studentId,
    'nationality'       => trim((string) ($_POST['nationality'] ?? $student['country'])),
    'passport_number'   => trim((string) ($_POST['passport_number'] ?? '')),
    'university_name'   => trim((string) ($_POST['university_name'] ?? '')),
    'course_name'       => trim((string) ($_POST['course_name'] ?? '')),
    'intake'            => trim((string) ($_POST['intake'] ?? '')),
    'academic_year'     => trim((string) ($_POST['academic_year'] ?? '')),
    'admission_number'  => trim((string) ($_POST['admission_number'] ?? '')),
    'issue_date'        => format_date((string) ($_POST['issue_date'] ?? date('Y-m-d'))),
    'photo_abs_path'    => (isset($_POST['include_photo']) && $_POST['include_photo'] === '1') ? $photoAbs : null,
]);

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="Certificate_Preview.pdf"');
header('Content-Length: ' . strlen($bytes));
header('X-Content-Type-Options: nosniff');
echo $bytes;
