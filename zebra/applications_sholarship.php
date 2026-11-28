<?php
require_once __DIR__ . '/includes/auth_student.php';
require_once __DIR__ . '/includes/ui.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/PHPMailer/src/Exception.php';

/** Email the foundation's inbox whenever a student submits a new application. */
function notify_admin_of_application(array $app): bool
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USER;
        $mail->Password   = MAIL_PASS;
        $mail->SMTPSecure = 'tls';
        $mail->Port       = MAIL_PORT;
        $mail->setFrom(MAIL_USER, MAIL_FROM_NAME);
        $mail->addAddress(MAIL_ADMIN_INBOX);
        $mail->addReplyTo($app['email'], $app['name']);
        $mail->isHTML(true);
        $mail->Subject = 'New scholarship application: ' . $app['name'];
        $mail->Body =
            '<div style="font-family:Segoe UI,Arial,sans-serif;max-width:560px;margin:auto;color:#1e293b">'
          . '<h2 style="color:#1E6B4F;margin-bottom:4px">Zebra Foundation</h2>'
          . '<p>A new scholarship application has just been submitted.</p>'
          . '<div style="border:1px solid #e2e8f0;border-radius:8px;padding:16px;margin:16px 0">'
          . '<p style="margin:4px 0"><strong>Name:</strong> ' . e($app['name']) . '</p>'
          . '<p style="margin:4px 0"><strong>Email:</strong> ' . e($app['email']) . '</p>'
          . '<p style="margin:4px 0"><strong>Phone:</strong> ' . e($app['phone']) . '</p>'
          . '<p style="margin:4px 0"><strong>Degree type:</strong> ' . e($app['degree']) . '</p>'
          . '<p style="margin:4px 0"><strong>Admission country:</strong> ' . e($app['admission_country']) . '</p>'
          . '<p style="margin:4px 0"><strong>Course:</strong> ' . e($app['course']) . '</p>'
          . '</div>'
          . '<p>Open the admin console to review the full application and download the PDF.</p>'
          . '</div>';
        $mail->send();
        return true;
    } catch (PHPMailerException $e) {
        return false;
    }
}

$uid   = (int) $student['id'];
$email = $student['email'];

require_once dirname(__DIR__) . '/includes/scholarships-lib.php';

/* Scholarship preselected from an Apply button (POST from the catalogue, or ?id= from the details page) */
$picked = null;
$pickId = !isset($_POST['submit']) ? (int) ($_POST['scholarship_id'] ?? $_GET['id'] ?? 0) : 0;
if ($pickId > 0) {
    $picked = zf_sch_find($conn, $pickId, true);
    if (!$picked) {
        flash_set('error', 'That scholarship is not available.');
        header('Location: student_scholarship.php');
        exit;
    }
    if (!zf_sch_state($picked)['can_apply']) {
        flash_set('error', 'Applications for “' . zf_sch_title($picked['title']) . '” are closed, so you can’t apply for it.');
        header('Location: student_scholarship.php?id=' . (int) $picked['id']);
        exit;
    }
}

/* Open scholarships, for choosing one when none was preselected */
$openList = [];
if (!$picked) {
    $res = zf_sch_search($conn, zf_sch_filters(['status' => 'open', 'sort' => 'deadline']), 1, 200);
    $openList = $res['rows'];
}

/* Map the scholarship's study_type to the degree-type select's option values */
$pickedDegreeValue = null;
if ($picked) {
    $degreeMap = ['Bachelor' => 'Bachelor', 'Masters' => 'Master', 'PhD' => 'PhD', 'Diploma' => 'Diploma', 'Certificate' => 'Short'];
    $pickedDegreeValue = $degreeMap[$picked['study_type']] ?? null;
}

/* Handle submission */
if (isset($_POST['submit'])) {
    /* Every application must be for a valid, published scholarship that is open right now */
    $applyFor = zf_sch_find($conn, (int) ($_POST['scholarship_id'] ?? 0), true);
    if (!$applyFor) {
        flash_set('error', 'Please choose a scholarship to apply for.');
        header('Location: applications_sholarship.php');
        exit;
    }
    $applySid = (int) $applyFor['id'];
    if (!zf_sch_state($applyFor)['can_apply']) {
        flash_set('error', 'Applications for “' . zf_sch_title($applyFor['title']) . '” are closed. Your application was not submitted.');
        header('Location: student_scholarship.php?id=' . $applySid);
        exit;
    }
    $dup = $conn->prepare("SELECT id FROM student_applications WHERE scholarship_id = ? AND (user_id = ? OR email = ?) AND status <> 'Rejected' LIMIT 1");
    $dup->bind_param('iis', $applySid, $uid, $email);
    $dup->execute();
    $already = $dup->get_result()->fetch_assoc();
    $dup->close();
    if ($already) {
        flash_set('warning', 'You have already applied for this scholarship (ZF-' . str_pad((string) $already['id'], 6, '0', STR_PAD_LEFT) . '). Follow it on the Application status page.');
        header('Location: student_application_status.php');
        exit;
    }

    $fname       = trim($_POST['name'] ?? '');
    $lname       = trim($_POST['lname'] ?? '');
    $phone       = trim($_POST['number'] ?? '');
    $birth       = $_POST['date'] ?? '';
    $gender      = $_POST['gender'] ?? 'm';
    $address1    = trim($_POST['address'] ?? '');
    $address2    = trim($_POST['addresss'] ?? '');
    $city        = trim($_POST['city'] ?? '');
    $postal      = trim($_POST['code'] ?? '');
    $country     = trim($_POST['country'] ?? '');
    $religion    = trim($_POST['religion'] ?? '');
    $degree      = $_POST['selection'] ?? '';
    $admission   = $_POST['admi'] ?? '';
    $adm_country = $_POST['Admisioncountry'] ?? '';
    $course      = trim($_POST['coursename'] ?? '');
    $bio         = trim($_POST['subject'] ?? '');

    $up = handle_upload($_FILES['fileToUpload'] ?? [], ['pdf'], 'application');
    if (!$up['ok']) {
        flash_set('error', $up['error']);
    } else {
        $doc  = $up['path'];
        $stmt = $conn->prepare('INSERT INTO student_applications
            (user_id, scholarship_id, first_name, last_name, email, phone_number, birth_date, gender,
             address_line1, address_line2, city, postal_code, country, religion,
             degree_type, admission_type, admission_country, course_name, bio, document_path)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param(
            'iissssssssssssssssss',
            $uid, $applySid, $fname, $lname, $email, $phone, $birth, $gender,
            $address1, $address2, $city, $postal, $country,
            $religion, $degree, $admission, $adm_country,
            $course, $bio, $doc
        );
        if ($stmt->execute()) {
            zfms_sync_latest_status($conn, $uid);
            notify_admin_of_application([
                'name'              => trim($fname . ' ' . $lname),
                'email'             => $email,
                'phone'             => $phone,
                'degree'            => $degree,
                'admission_country' => $adm_country,
                'course'            => $course,
            ]);
            flash_set('success', 'Application submitted. The Zebra Foundation team will review it and get back to you.');
        } else {
            flash_set('error', 'Your application could not be saved. Please try again.');
            @unlink(UPLOAD_DIR . basename($doc));
        }
        $stmt->close();
    }
    header('Location: applications_sholarship.php');
    exit;
}

/* My previous applications */
$mine = [];
$stmt = $conn->prepare('SELECT a.id, a.course_name, a.degree_type, a.admission_country, a.submitted_at, a.status,
                               s.title AS scholarship_title
                        FROM student_applications a LEFT JOIN scholarships s ON s.id = a.scholarship_id
                        WHERE a.user_id = ? OR a.email = ?
                        ORDER BY a.submitted_at DESC');
$stmt->bind_param('is', $uid, $email);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    $mine[] = $r;
}
$stmt->close();

$name = trim($student['first_name'] . ' ' . $student['last_name']);

/* Page layout lives in includes/views/student_apply.php */
require __DIR__ . '/includes/views/student_apply.php';
