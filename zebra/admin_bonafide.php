<?php
/**
 * Bonafide Certificates — search for a student, review/complete their
 * profile, and generate/preview/send a bonafide certificate. Dual-mode:
 * no ?id= shows the search picker; ?id=<student> shows everything for
 * that student. Kept as one file since (unlike payments) there's no
 * "browse every certificate ever issued" requirement to justify a
 * separate list page.
 */
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once __DIR__ . '/includes/bonafide_helpers.php';
require_once __DIR__ . '/includes/bonafide_pdf.php';
require_once __DIR__ . '/includes/bonafide_mail.php';

/**
 * Read-only key/value tile — same markup/CSS as admin_view_application.php's
 * za_kv(), duplicated with a distinct name rather than moved into the
 * shared includes/admin_ui.php, since that file defines za_kv() locally
 * and a same-named function in the shared library would fatal-error with
 * "cannot redeclare" wherever both get loaded.
 */
function za_bc_kv(string $label, string $value, bool $span2 = false, string $html = ''): string
{
    $cls   = 'za-kv' . ($span2 ? ' span-2' : '');
    $inner = $html !== '' ? $html : ($value !== '' ? e($value) : '<span class="muted">Not provided</span>');
    return '<div class="' . $cls . '"><label>' . e($label) . '</label><div class="v">' . $inner . '</div></div>';
}

$studentId = (int) ($_GET['id'] ?? 0);

/* ---- Save the student's editable profile fields ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $uid = (int) ($_POST['user_id'] ?? 0);
    $gender     = trim((string) ($_POST['gender'] ?? ''));
    $passport   = trim((string) ($_POST['passport_number'] ?? ''));
    $address    = trim((string) ($_POST['address'] ?? ''));
    $university = trim((string) ($_POST['profile_university'] ?? ''));
    $intake     = trim((string) ($_POST['profile_intake'] ?? ''));
    $admission  = trim((string) ($_POST['profile_admission_number'] ?? ''));

    $stmt = $conn->prepare(
        'UPDATE users SET gender=?, passport_number=?, address=?, university_name=?, intake=?, admission_number=? WHERE id=?'
    );
    $stmt->bind_param('ssssssi', $gender, $passport, $address, $university, $intake, $admission, $uid);
    $stmt->execute() ? flash_set('success', 'Student profile updated.')
                     : flash_set('error', 'The profile could not be updated. Please try again.');
    $stmt->close();
    header('Location: admin_bonafide.php?id=' . $uid);
    exit;
}

/* ---- Generate (or regenerate) a certificate ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_generate_certificate'])) {
    $uid = (int) ($_POST['user_id'] ?? 0);

    $stmt = $conn->prepare('SELECT id, first_name, last_name, photo FROM users WHERE id = ?');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $nationality     = trim((string) ($_POST['nationality'] ?? ''));
    $passportNumber  = trim((string) ($_POST['passport_number'] ?? ''));
    $universityName  = trim((string) ($_POST['university_name'] ?? ''));
    $courseName      = trim((string) ($_POST['course_name'] ?? ''));
    $intake          = trim((string) ($_POST['intake'] ?? ''));
    $academicYear    = trim((string) ($_POST['academic_year'] ?? ''));
    $admissionNumber = trim((string) ($_POST['admission_number'] ?? ''));
    $issueDate       = (string) ($_POST['issue_date'] ?? date('Y-m-d'));
    $includePhoto    = isset($_POST['include_photo']) && $_POST['include_photo'] === '1';

    if (!$student) {
        flash_set('error', 'Please search for and select a student.');
    } elseif ($universityName === '' || $courseName === '') {
        flash_set('error', 'University and course are required.');
    } elseif (safe_strtotime($issueDate) === false) {
        flash_set('error', 'Enter a valid issue date.');
    } else {
        $countStmt = $conn->prepare('SELECT COUNT(*) c FROM bonafide_certificates WHERE user_id = ?');
        $countStmt->bind_param('i', $uid);
        $countStmt->execute();
        $existing = (int) ($countStmt->get_result()->fetch_assoc()['c'] ?? 0);
        $countStmt->close();

        $code = zfms_generate_certificate_code();
        $stmt = $conn->prepare(
            'INSERT INTO bonafide_certificates
                (user_id, university_name, course_name, intake, academic_year, nationality,
                 passport_number, admission_number, verification_code, file_path, issue_date, generated_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "", ?, ?)'
        );
        $stmt->bind_param(
            'isssssssssi',
            $uid, $universityName, $courseName, $intake, $academicYear, $nationality,
            $passportNumber, $admissionNumber, $code, $issueDate, $admin_id
        );
        if ($stmt->execute()) {
            $certId = $stmt->insert_id;
            $stmt->close();

            $photoAbs = null;
            if ($includePhoto && !empty($student['photo'])) {
                $candidate = __DIR__ . '/' . ltrim((string) $student['photo'], '/');
                if (file_exists($candidate) && @getimagesize($candidate)) {
                    $photoAbs = $candidate;
                }
            }

            $bytes = zfms_build_certificate_pdf([
                'cert_number'       => zfms_certificate_number($certId),
                'verification_code' => $code,
                'student_name'      => trim($student['first_name'] . ' ' . $student['last_name']),
                'student_id'        => $uid,
                'nationality'       => $nationality,
                'passport_number'   => $passportNumber,
                'university_name'   => $universityName,
                'course_name'       => $courseName,
                'intake'            => $intake,
                'academic_year'     => $academicYear,
                'admission_number'  => $admissionNumber,
                'issue_date'        => format_date($issueDate),
                'photo_abs_path'    => $photoAbs,
            ]);

            $filename = 'cert_' . $certId . '_' . bin2hex(random_bytes(6)) . '.pdf';
            $relPath  = 'uploads/certificates/' . $filename;
            file_put_contents(__DIR__ . '/' . $relPath, $bytes);

            $upd = $conn->prepare('UPDATE bonafide_certificates SET file_path = ? WHERE id = ?');
            $upd->bind_param('si', $relPath, $certId);
            $upd->execute();
            $upd->close();

            $action = $existing > 0 ? 'regenerated' : 'generated';
            $log = $conn->prepare('INSERT INTO bonafide_certificate_log (certificate_id, action, performed_by) VALUES (?, ?, ?)');
            $log->bind_param('isi', $certId, $action, $admin_id);
            $log->execute();
            $log->close();

            flash_set('success', 'Certificate ' . zfms_certificate_number($certId) . " generated — it's visible on the student's dashboard. Send it by email whenever you're ready.");
        } else {
            $stmt->close();
            flash_set('error', 'The certificate could not be generated. Please try again.');
        }
    }
    header('Location: admin_bonafide.php?id=' . $uid);
    exit;
}

/* ---- Send / resend a certificate by email ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_send_certificate'])) {
    $uid   = (int) ($_POST['user_id'] ?? 0);
    $certId = (int) ($_POST['certificate_id'] ?? 0);

    $stmt = $conn->prepare(
        'SELECT bc.file_path, u.email, u.first_name
         FROM bonafide_certificates bc JOIN users u ON u.id = bc.user_id
         WHERE bc.id = ? AND bc.user_id = ?'
    );
    $stmt->bind_param('ii', $certId, $uid);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row || $row['file_path'] === '') {
        flash_set('error', 'That certificate no longer exists.');
    } else {
        $emailOk = zfms_bonafide_email_send(
            $conn, $uid, (string) $row['email'], (string) $row['first_name'],
            zfms_certificate_number($certId), __DIR__ . '/' . $row['file_path'], $certId
        );

        $countStmt = $conn->prepare("SELECT COUNT(*) c FROM bonafide_certificate_log WHERE certificate_id = ? AND action IN ('sent','resent')");
        $countStmt->bind_param('i', $certId);
        $countStmt->execute();
        $already = (int) ($countStmt->get_result()->fetch_assoc()['c'] ?? 0);
        $countStmt->close();
        $action     = $already > 0 ? 'resent' : 'sent';
        $emailOkInt = $emailOk ? 1 : 0;

        $log = $conn->prepare(
            'INSERT INTO bonafide_certificate_log (certificate_id, action, performed_by, sent_to_email, email_ok)
             VALUES (?, ?, ?, ?, ?)'
        );
        $log->bind_param('isisi', $certId, $action, $admin_id, $row['email'], $emailOkInt);
        $log->execute();
        $log->close();

        flash_set($emailOk ? 'success' : 'warning',
            ($action === 'resent' ? 'Resent' : 'Sent') . ' the certificate to ' . $row['email'] . '.'
            . ($emailOk ? '' : ' (Email delivery failed — check the mail settings.)'));
    }
    header('Location: admin_bonafide.php?id=' . $uid);
    exit;
}

/* ---- Revoke / reactivate a certificate ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_toggle_status'])) {
    $uid    = (int) ($_POST['user_id'] ?? 0);
    $certId = (int) ($_POST['certificate_id'] ?? 0);

    $stmt = $conn->prepare('SELECT status FROM bonafide_certificates WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $certId, $uid);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        $newStatus = $row['status'] === 'Active' ? 'Revoked' : 'Active';
        $upd = $conn->prepare('UPDATE bonafide_certificates SET status = ? WHERE id = ?');
        $upd->bind_param('si', $newStatus, $certId);
        $upd->execute();
        $upd->close();

        if ($newStatus === 'Revoked') {
            $log = $conn->prepare('INSERT INTO bonafide_certificate_log (certificate_id, action, performed_by) VALUES (?, "revoked", ?)');
            $log->bind_param('ii', $certId, $admin_id);
            $log->execute();
            $log->close();
        }
        flash_set('success', 'Certificate marked as ' . strtolower($newStatus) . '.');
    }
    header('Location: admin_bonafide.php?id=' . $uid);
    exit;
}

/* =====================================================================
   Render
   ===================================================================== */

if ($studentId <= 0) {
    $bcStats = ['total' => 0, 'active' => 0, 'revoked' => 0, 'verified' => 0];
    if ($res = $conn->query("SELECT COUNT(*) total, COALESCE(SUM(status = 'Active'), 0) active,
                                    COALESCE(SUM(status = 'Revoked'), 0) revoked, COALESCE(SUM(verify_count), 0) verified
                             FROM bonafide_certificates")) {
        $bcStats = $res->fetch_assoc() ?: $bcStats;
        $res->close();
    }
    $recentCerts = [];
    if ($res = $conn->query('SELECT bc.id, bc.user_id, bc.university_name, bc.course_name, bc.status, bc.generated_at, bc.verify_count,
                                    u.first_name, u.last_name
                             FROM bonafide_certificates bc JOIN users u ON u.id = bc.user_id
                             ORDER BY bc.id DESC LIMIT 8')) {
        while ($r = $res->fetch_assoc()) {
            $recentCerts[] = $r;
        }
        $res->close();
    }
    require __DIR__ . '/includes/views/admin_bonafide_find.php';
    exit;
}

/* ---- Student view ---- */
$stmt = $conn->prepare('SELECT * FROM users WHERE id = ?');
$stmt->bind_param('i', $studentId);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    flash_set('error', 'That student no longer exists.');
    header('Location: admin_bonafide.php');
    exit;
}

/* Latest application, for course/status context and a course_name default. */
$stmt = $conn->prepare(
    'SELECT id, course_name, admission_country, status, submitted_at
     FROM student_applications WHERE user_id = ? ORDER BY submitted_at DESC, id DESC LIMIT 1'
);
$stmt->bind_param('i', $studentId);
$stmt->execute();
$latestApp = $stmt->get_result()->fetch_assoc() ?: null;
$stmt->close();

$certs = [];
$stmt = $conn->prepare('SELECT * FROM bonafide_certificates WHERE user_id = ? ORDER BY id DESC');
$stmt->bind_param('i', $studentId);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    $certs[] = $r;
}
$stmt->close();
$latestCert = $certs[0] ?? null;

$history = [];
if ($certs) {
    $ids = array_column($certs, 'id');
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("SELECT * FROM bonafide_certificate_log WHERE certificate_id IN ($in) ORDER BY id DESC");
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        $history[] = $r;
    }
    $stmt->close();
}

$studentName = trim($student['first_name'] . ' ' . $student['last_name']);

/* Smart defaults for the generate form: prefer the latest certificate's
   values (so "regenerate" starts from what was last printed), falling back
   to the student's profile / latest application. */
/* Profile fields win over what an earlier certificate happened to contain
   — editing the profile should immediately show up as the default for the
   *next* certificate. Only fall back to the last certificate's snapshot
   when the profile itself has nothing set. Nationality/course have no
   profile-level home of their own (they come from country / the latest
   application), so the last certificate is preferred for those two. */
$defNationality = $student['country'] ?: ($latestCert['nationality'] ?? '');
$defPassport    = $student['passport_number'] ?: ($latestCert['passport_number'] ?? '');
$defUniversity  = $student['university_name'] ?: ($latestCert['university_name'] ?? '');
$defCourse      = $latestCert['course_name'] ?? ($latestApp['course_name'] ?? '');
$defIntake      = $student['intake'] ?: ($latestCert['intake'] ?? '');
$defAcademicYr  = $latestCert['academic_year'] ?? (date('Y') . '/' . (date('Y') + 1));
$defAdmission   = $student['admission_number'] ?: ($latestCert['admission_number'] ?? '');

require __DIR__ . '/includes/views/admin_bonafide_student.php';
