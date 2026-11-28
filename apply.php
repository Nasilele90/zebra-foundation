<?php
/**
 * Scholarship details + application (public).
 *
 * apply.php?id=N shows scholarship N from the admin-managed catalogue
 * (old public-site ids such as 10 resolve to the record they were merged
 * into) and its full details (sections A–F).
 *
 * Since 2026-11-05 students apply ONLY through their student account
 * (ZF_APPLY_PORTAL_URL). The old public form has been replaced by an
 * "Apply now" button; any direct POST is redirected there too.
 *
 * Error display is controlled centrally by connect.php.
 */
require_once __DIR__ . '/connect.php';
session_start();   // anti-bot / CSRF token; also recognises signed-in students and admins
require_once __DIR__ . '/includes/scholarships-lib.php';
require_once __DIR__ . '/includes/scholarship-details.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

$e = 'zf_sch_h';

/* ---------- Who is looking? ---------- */
$isAdmin = isset($_SESSION['admin_id']);
$preview = $isAdmin && isset($_GET['preview']);       // admins may preview drafts
$studentId = null;
if (isset($_SESSION['user_id'], $_SESSION['user_email'])) {
    $expired = empty($_SESSION['remember']) && isset($_SESSION['login_time']) && time() - (int) $_SESSION['login_time'] > 1800;
    if (!$expired) $studentId = (int) $_SESSION['user_id'];
}

/* ---------- Scholarship ---------- */
$id = (int) ($_GET['id'] ?? 0);
$s  = zf_sch_find($conn, $id, !$preview);
if (!$s) {
    http_response_code(404);
}
$st = $s ? zf_sch_state($s) : null;
$canApply = $s && $st['can_apply'];
$sid = $s ? (int) $s['id'] : 0;

/* Where every "Apply now" button goes: students must sign in / create an account to apply. */
const ZF_APPLY_PORTAL_URL = 'https://www.zebrafoundation.in/zebra/student_scholarship.php';

/* Public applications are no longer accepted here — send any old/bookmarked
   form post to the student portal instead of processing it. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Location: ' . ZF_APPLY_PORTAL_URL, true, 303);
    exit;
}

/* ---------- Submission (legacy public form — unreachable since 2026-11-05, kept for reference) ---------- */
$formErrors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$s) {
        $formErrors[] = 'This scholarship does not exist or is no longer available.';
    } elseif (!$canApply) {
        $formErrors[] = $st['key'] === 'upcoming' ? 'Applications for this scholarship have not opened yet.' : 'Applications for this scholarship are closed.';
    } elseif (!zf_form_token_ok('apply', $_POST['zf_form'] ?? null, 5)) {
        $formErrors[] = "We couldn't verify your submission. Please reload the page and try again.";
    } elseif (!empty($_POST['website'])) {
        $formErrors[] = "We couldn't verify your submission. Please reload the page and try again.";   // honeypot
    } elseif (zf_throttle_blocked($conn, 'apply-ip', zf_client_ip(), 5, 3600)) {
        $formErrors[] = 'Too many applications from your network. Please try again in an hour.';
    }

    $in = [
        'first_name' => zf_post_str('first_name', 100), 'last_name' => zf_post_str('last_name', 100),
        'email' => zf_post_str('email', 150), 'phone' => zf_post_str('phone', 30), 'birth_date' => zf_post_str('birth_date', 10),
        'gender' => zf_post_str('gender', 1), 'address1' => zf_post_str('address1', 255), 'address2' => zf_post_str('address2', 255),
        'city' => zf_post_str('city', 100), 'postal_code' => zf_post_str('postal_code', 20), 'country' => zf_post_str('country', 100),
        'religion' => zf_post_str('religion', 60), 'degree_type' => zf_post_str('degree_type', 60), 'admission_type' => zf_post_str('admission_type', 30),
        'course_name' => zf_post_str('course_name', 150), 'about' => zf_post_str('about', 5000),
    ];
    foreach (['first_name', 'last_name', 'city', 'country'] as $k) $in[$k] = str_replace(["\r", "\n"], ' ', $in[$k]);

    if (!$formErrors) {
        $required = ['first_name' => 'First name', 'last_name' => 'Last name', 'email' => 'Email', 'phone' => 'Phone', 'birth_date' => 'Date of birth',
                     'gender' => 'Gender', 'address1' => 'Address', 'country' => 'Country of residence',
                     'admission_type' => 'Admission type', 'course_name' => 'Course', 'about' => 'Personal statement'];
        if ($s['study_type'] === 'Any') $required['degree_type'] = 'Degree type';   // otherwise fixed by the scholarship
        foreach ($required as $k => $label) {
            if ($in[$k] === '') $formErrors[] = $label . ' is required.';
        }
        if ($in['email'] !== '' && !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) $formErrors[] = 'Please enter a valid email address.';
        if ($in['phone'] !== '' && !preg_match('/^[0-9+()\-\s.]{5,30}$/', $in['phone'])) $formErrors[] = 'Please enter a valid phone number.';
        if ($in['gender'] !== '' && !in_array($in['gender'], ['m', 'f', 'o'], true)) $formErrors[] = 'Please choose a gender option.';
        if (!in_array($in['admission_type'], ['New-Admission', 'Transfer', ''], true)) $formErrors[] = 'Please choose an admission type.';
        $dob = DateTime::createFromFormat('Y-m-d', $in['birth_date']);
        if ($in['birth_date'] !== '' && (!$dob || $dob->format('Y-m-d') !== $in['birth_date'] || $dob > new DateTime('-10 years') || $dob < new DateTime('-100 years'))) {
            $formErrors[] = 'Please enter a valid date of birth.';
        }
        if (mb_strlen($in['about']) > 0 && mb_strlen($in['about']) < 40) $formErrors[] = 'Please write a little more in your personal statement (at least 40 characters).';
        // Gender restriction set by the scholarship (only where officially applicable)
        if (!empty($s['gender_restriction']) && $in['gender'] !== '' && $in['gender'] !== ($s['gender_restriction'] === 'female' ? 'f' : 'm')) {
            $formErrors[] = 'This scholarship is only open to ' . ($s['gender_restriction'] === 'female' ? 'women' : 'men') . '.';
        }
    }

    // One active application per person per scholarship
    if (!$formErrors) {
        $stmt = $conn->prepare("SELECT id FROM student_applications WHERE scholarship_id = ? AND (email = ? OR (user_id IS NOT NULL AND user_id = ?)) AND status <> 'Rejected' LIMIT 1");
        $uidCheck = $studentId ?? -1;
        $stmt->bind_param('isi', $sid, $in['email'], $uidCheck);
        $stmt->execute();
        $dup = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($dup) $formErrors[] = 'You have already applied for this scholarship (reference ZF-' . str_pad((string) $dup['id'], 6, '0', STR_PAD_LEFT) . '). Sign in to the student portal to follow its progress.';
    }

    /* Photo (passport style) */
    $photoRel = null;
    $photoAbs = null;
    if (!$formErrors) {
        $ph = $_FILES['photo'] ?? null;
        if (!$ph || ($ph['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $formErrors[] = 'Please upload a passport-style photo.';
        } elseif ($ph['size'] > MAX_UPLOAD_BYTES) {
            $formErrors[] = 'Photo is too large. Maximum size is ' . (MAX_UPLOAD_BYTES / 1048576) . ' MB.';
        } else {
            $ext  = strtolower(pathinfo((string) $ph['name'], PATHINFO_EXTENSION));
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($ph['tmp_name']);
            $map  = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
            if (!isset($map[$ext]) || $map[$ext] !== $mime || @getimagesize($ph['tmp_name']) === false) {
                $formErrors[] = 'The photo must be a real JPG, PNG or WebP image.';
            } else {
                $dir = __DIR__ . '/uploads/applicants/';
                if (!is_dir($dir)) @mkdir($dir, 0755, true);
                $name = 'applicant_' . bin2hex(random_bytes(8)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
                if (move_uploaded_file($ph['tmp_name'], $dir . $name)) {
                    $photoRel = 'uploads/applicants/' . $name;
                    $photoAbs = $dir . $name;
                } else {
                    $formErrors[] = 'Your photo could not be saved. Please try again.';
                }
            }
        }
    }

    if (!$formErrors) {
        $levelLabel = zf_sch_level($s['study_type']);
        $degree     = $s['study_type'] === 'Any' ? $in['degree_type'] : $levelLabel;      // locked to the scholarship's level
        $admCountry = zf_sch_country($s['country']);                                     // locked to the destination
        $stmt = $conn->prepare('INSERT INTO student_applications
            (user_id, scholarship_id, first_name, last_name, email, phone_number, birth_date, gender,
             address_line1, address_line2, city, postal_code, country, religion,
             degree_type, admission_type, admission_country, course_name, bio, photo_path)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('iissssssssssssssssss', $studentId, $sid, $in['first_name'], $in['last_name'], $in['email'], $in['phone'],
            $in['birth_date'], $in['gender'], $in['address1'], $in['address2'], $in['city'], $in['postal_code'], $in['country'],
            $in['religion'], $degree, $in['admission_type'], $admCountry, $in['course_name'], $in['about'], $photoRel);
        $ok = $stmt->execute();
        $appId = (int) $conn->insert_id;
        $stmt->close();

        if (!$ok) {
            error_log('apply.php insert failed: ' . $conn->error);
            if ($photoAbs) @unlink($photoAbs);
            $formErrors[] = 'Sorry, your application could not be saved. Please try again later.';
        } else {
            zf_throttle_hit($conn, 'apply-ip', zf_client_ip(), 3600);
            unset($_SESSION['zf_form']['apply']);
            if ($studentId) {
                require_once __DIR__ . '/zebra/includes/helpers.php';
                zfms_sync_latest_status($conn, $studentId);
            }
            $ref = 'ZF-' . str_pad((string) $appId, 6, '0', STR_PAD_LEFT);

            /* Email the foundation (all applicant input escaped) */
            require_once __DIR__ . '/PHPMailer-master/src/Exception.php';
            require_once __DIR__ . '/PHPMailer-master/src/PHPMailer.php';
            require_once __DIR__ . '/PHPMailer-master/src/SMTP.php';
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = MAIL_HOST;
                $mail->SMTPAuth = true;
                $mail->Username = MAIL_USER;
                $mail->Password = CONTACT_MAIL_PASS;
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = MAIL_PORT;
                $mail->CharSet = 'UTF-8';
                $mail->setFrom(MAIL_USER, 'Zebra Foundation');
                $mail->addAddress(MAIL_ADMIN_INBOX);
                $mail->addReplyTo($in['email'], $in['first_name'] . ' ' . $in['last_name']);
                $mail->isHTML(true);
                $mail->Subject = 'New application ' . $ref . ': ' . zf_sch_title($s['title']);
                $row = static fn($l, $v) => '<tr><td style="padding:6px 12px 6px 0;color:#66776D;white-space:nowrap">' . zf_sch_h($l) . '</td><td style="padding:6px 0"><b>' . nl2br(zf_sch_h($v)) . '</b></td></tr>';
                $mail->Body = '<div style="font-family:Segoe UI,Arial,sans-serif;max-width:620px;color:#13221A">'
                    . '<h2 style="color:#1C5C36;margin:0 0 4px">New scholarship application</h2>'
                    . '<p style="margin:0 0 16px">' . zf_sch_h(zf_sch_title($s['title'])) . ' · ' . zf_sch_h($s['reference_number']) . ' · application ' . $ref . '</p>'
                    . '<table style="border-collapse:collapse;font-size:14px">'
                    . $row('Name', $in['first_name'] . ' ' . $in['last_name']) . $row('Email', $in['email']) . $row('Phone', $in['phone'])
                    . $row('Date of birth', $in['birth_date']) . $row('Gender', ['m' => 'Male', 'f' => 'Female', 'o' => 'Prefer not to say'][$in['gender']] ?? '')
                    . $row('Address', trim($in['address1'] . "\n" . $in['address2'] . "\n" . $in['city'] . ' ' . $in['postal_code']))
                    . $row('Country', $in['country']) . $row('Religion', $in['religion']) . $row('Degree', $degree)
                    . $row('Admission', $in['admission_type']) . $row('Destination', $admCountry) . $row('Course', $in['course_name'])
                    . $row('Account', $studentId ? 'Signed-in student #' . $studentId : 'Guest')
                    . '</table><h3 style="margin:18px 0 6px">Personal statement</h3><p style="line-height:1.6">' . nl2br(zf_sch_h($in['about'])) . '</p>'
                    . '<p style="color:#66776D">Open the admin console → Applications to review it. Photo attached.</p></div>';
                $mail->AltBody = 'New application ' . $ref . ' for ' . zf_sch_title($s['title']) . ' from ' . $in['first_name'] . ' ' . $in['last_name'] . '.';
                if ($photoAbs) $mail->addAttachment($photoAbs, 'applicant_photo.' . pathinfo($photoAbs, PATHINFO_EXTENSION));
                $mail->send();
            } catch (PHPMailerException $ex) {
                error_log('Application email failed: ' . $mail->ErrorInfo);
            }

            header('Location: apply.php?id=' . $sid . '&submitted=' . rawurlencode($ref) . '#apply', true, 303);
            exit;
        }
    }
}

/* ---------- Pre-fill for signed-in students ---------- */
$prefill = [];
$student = null;
if ($studentId) {
    $stmt = $conn->prepare('SELECT first_name, last_name, email, country, dob, phone FROM users WHERE id = ?');
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();
    if ($student) $prefill = ['first_name' => $student['first_name'], 'last_name' => $student['last_name'], 'email' => $student['email'],
                              'country' => $student['country'], 'birth_date' => $student['dob'], 'phone' => $student['phone']];
}
$pv = static function (string $k) use ($prefill) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST[$k]) && is_string($_POST[$k])) return zf_sch_h($_POST[$k]);
    return zf_sch_h($prefill[$k] ?? '');
};
$submitted = isset($_GET['submitted']) && preg_match('/^ZF-\d{6}$/', (string) $_GET['submitted']) ? $_GET['submitted'] : null;
$token = $canApply ? zf_form_token('apply') : '';
$pageTitle = $s ? zf_sch_title($s['title']) : 'Scholarship not found';

/* SEO: absolute self-referencing canonical on the preferred www domain
   (legacy ids such as ?id=10 point to the record they were merged into),
   and a description that is never empty. */
$canonicalUrl = $s ? 'https://www.zebrafoundation.in/apply.php?id=' . (int) $sid : '';
$metaDesc = $s ? zf_sch_excerpt(($s['overview'] ?? '') ?: ($s['description'] ?? ''), 155) : '';
if (mb_strlen($metaDesc) < 50) {   // empty or too thin to be a useful snippet
    $metaDesc = $s
        ? 'Eligibility, benefits, deadlines and how to apply for ' . $pageTitle . ' with Zebra Foundation.'
        : 'Scholarship details and online application.';
}
/* Share image: the scholarship's own banner/image when it has one
   (zf_sch_media only accepts existing files under zebra/uploads/),
   otherwise the site's default share photo. */
$ogImage = '';
if ($s) {
    $ogBase  = 'https://www.zebrafoundation.in/zebra/';
    $ogImage = zf_sch_media($s['banner_image'] ?? '', $ogBase) ?: zf_sch_media($s['image_path'] ?? '', $ogBase);
}
if ($ogImage === '') {
    $ogImage = 'https://www.zebrafoundation.in/assets/images/review/impact/impact-a.jpg';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <!-- Essential Meta Tags -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $e($pageTitle) ?> | Zebra Foundation Scholarships</title>
<?php if ($canonicalUrl !== ''): ?>
  <link rel="canonical" href="<?= $e($canonicalUrl) ?>"><?php endif; ?><?php if (!$s || $preview): ?>
  <meta name="robots" content="noindex"><?php endif; ?>
  <meta name="description" content="<?= $e($metaDesc) ?>">
  <meta name="theme-color" content="#000000">

  <!-- Open Graph / Social Sharing -->
  <meta property="og:title" content="<?= $e($pageTitle) ?> | Zebra Foundation Scholarships">
  <meta property="og:description" content="<?= $e($metaDesc) ?>">
  <meta property="og:image" content="<?= $e($ogImage) ?>">
  <meta property="og:url" content="<?= $e($canonicalUrl !== '' ? $canonicalUrl : 'https://www.zebrafoundation.in/scholarships.php') ?>">
  <meta property="og:type" content="website">

  <!-- Twitter Card -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= $e($pageTitle) ?> | Zebra Foundation Scholarships">
  <meta name="twitter:description" content="<?= $e($metaDesc) ?>">
  <meta name="twitter:image" content="<?= $e($ogImage) ?>">

  <!-- Preconnect for Performance -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <!-- Google Fonts: Raleway -->
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Raleway:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

  <!-- Animate.css -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">

  <!-- AOS (Animate On Scroll) -->
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

  <!-- Custom CSS -->
  <link rel="stylesheet" href="g.css">

  <!-- Favicons -->
  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">

  <style>

         :root {
           --primaryy: #38a169;
            --secondaryy: #51BE78; 
            --accent: #51BE78;
            --light: #f8f9fa;
            --dark: #2d3748;
            --success: #38a169;
            --warning: #d69e2e;
            --danger: #e53e3e;
            --gray: #718096;
            --light-gray: #e2e8f0;
        }
    /* Login Button Styles */
.login-btn {
  /*   background: linear-gradient(135deg, #51BE78, #3FA865); */
    background-color: transparent;
    color: #51BE78;
    border: 1px solid #51BE78;
    padding: 8px 18px;          /* slightly larger padding */
    border-radius: 20px;
    font-weight: 600;
    font-size: 1rem;            /* standard readable size */
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;                   /* a bit more spacing between icon/text */
    /* box-shadow: 0 3px 6px rgba(63, 168, 101, 0.3); */
    margin-top: 1rem;           /* consistent with nav links */
    height: auto;
    line-height: 1.2;
}


        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(63, 168, 101, 0.4);
            background: linear-gradient(135deg, #3FA865, #2E8B50);
            color:white;
        }


  /* ============ Scholarship Section ============ */
        .scholarship-section {
            padding: 5rem 2rem 6rem;
            max-width: 1360px;
            margin: 0 auto;
            animation: fadeUp 1s ease-out;
        }

        .section-header {
            text-align: center;
            max-width: 680px;
            margin: 0 auto 48px;
        }

        .section-header .section-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--z-teal-dark, #3FA865);
            font-size: 0.8rem;
            font-weight: 800;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            margin-bottom: 14px;
        }

        .section-header .section-eyebrow::before,
        .section-header .section-eyebrow::after {
            content: '';
            width: 28px;
            height: 2px;
            border-radius: 999px;
            background: var(--z-teal, #51BE78);
        }

        .section-header h2 {
            font-size: clamp(1.9rem, 3vw, 2.5rem);
            color: var(--z-navy, #0B2447);
            margin-bottom: 14px;
            font-weight: 800;
            letter-spacing: -0.02em;
        }

        .section-header p {
            font-size: 1.02rem;
            color: var(--z-slate, #51617A);
            line-height: 1.7;
            max-width: 680px;
            margin: 0 auto;
        }

        .scholarship-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 2rem;
        }

        .scholarship-card {
            background: var(--z-white, #fff);
            border-radius: var(--z-r-lg, 22px);
            overflow: hidden;
            box-shadow: var(--z-shadow-sm, 0 2px 8px rgba(11,36,71,.06));
            border: 1px solid var(--z-border, #E4EAF2);
            display: flex;
            flex-direction: column;
            transition: transform 0.35s var(--z-ease, ease), box-shadow 0.35s var(--z-ease, ease);
        }

        .scholarship-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--z-shadow-lg, 0 28px 56px -16px rgba(11,36,71,.2));
        }

        /* Media */
        .card-media {
            position: relative;
            height: 200px;
            overflow: hidden;
        }

        .card-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s var(--z-ease, ease);
        }

        .scholarship-card:hover .card-media img {
            transform: scale(1.06);
        }

        .card-media-scrim {
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(7,26,54,0.55) 0%, rgba(7,26,54,0) 45%, rgba(7,26,54,0.05) 100%);
            pointer-events: none;
        }

        .card-media-top {
            position: absolute;
            top: 14px;
            left: 14px;
            right: 14px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
        }

        .card-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 0.4rem 0.85rem;
            background: rgba(11, 36, 71, 0.55);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            border: 1px solid rgba(255,255,255,0.25);
            color: #fff;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            white-space: nowrap;
        }

        .card-badge i {
            color: #8FE0AB;
        }

        .card-save-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            flex-shrink: 0;
            border-radius: 50%;
            border: 1px solid rgba(255,255,255,0.3);
            background: rgba(11, 36, 71, 0.55);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            color: #fff;
            cursor: pointer;
            transition: all 0.25s ease;
        }

        .card-save-btn:hover {
            background: var(--z-teal, #51BE78);
            border-color: var(--z-teal, #51BE78);
            transform: translateY(-2px);
        }

        .card-save-btn.is-saved {
            background: var(--z-teal, #51BE78);
            border-color: var(--z-teal, #51BE78);
        }

        .card-urgency {
            position: absolute;
            left: 14px;
            bottom: 14px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 0.35rem 0.75rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            color: #fff;
            background: rgba(81, 190, 120, 0.92);
        }

        .card-urgency.is-urgent { background: rgba(229, 62, 62, 0.92); }
        .card-urgency.is-soon { background: rgba(214, 158, 46, 0.92); }
        .card-urgency.is-closed { background: rgba(113, 128, 150, 0.92); }

        /* Body */
        .card-body {
            padding: 1.5rem 1.5rem 1.75rem;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .card-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 0.85rem;
        }

        .card-tag {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 0.3rem 0.7rem;
            background: var(--z-teal-soft, rgba(81, 190, 120,.1));
            color: var(--z-teal-dark, #3FA865);
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .card-title {
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--z-navy, #0B2447);
            line-height: 1.35;
            letter-spacing: -0.01em;
            margin: 0 0 0.6rem;
        }

        .card-desc {
            font-size: 0.92rem;
            color: var(--z-slate, #51617A);
            line-height: 1.65;
            margin: 0 0 0.75rem;
        }

        .card-field {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 0.85rem;
            color: var(--z-slate-light, #7C8CA5);
            margin: 0 0 1.1rem;
        }

        .card-field i {
            margin-top: 3px;
            color: var(--z-teal, #51BE78);
        }

        .card-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            padding: 0.9rem 1rem;
            margin-top: auto;
            margin-bottom: 1.1rem;
            background: var(--z-bg, #F5F8FB);
            border: 1px solid var(--z-border, #E4EAF2);
            border-radius: var(--z-r-md, 16px);
        }

        .card-stat {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .card-stat + .card-stat {
            border-left: 1px solid var(--z-border, #E4EAF2);
            padding-left: 12px;
        }

        .card-stat-value {
            font-size: 0.95rem;
            font-weight: 800;
            color: var(--z-navy, #0B2447);
        }

        .card-stat-label {
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--z-slate-light, #7C8CA5);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .card-posted {
            font-size: 0.78rem;
            color: var(--z-slate-light, #7C8CA5);
        }

        /* Apply Button */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            padding: 0.8rem 1.5rem;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.9rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-primary {
            background: var(--z-teal, #51BE78);
            color: #fff;
            box-shadow: var(--z-shadow-teal, 0 10px 24px -8px rgba(81, 190, 120,.45));
        }

        .btn-primary:hover {
            background: var(--z-teal-dark, #3FA865);
            transform: translateY(-2px);
            box-shadow: 0 14px 28px -8px rgba(81, 190, 120, 0.55);
            color: #fff;
        }

        .btn-primary i {
            transition: transform 0.25s ease;
        }

        .btn-primary:hover i {
            transform: translateX(3px);
        }

        /* No Scholarships Message */
        .scholarship-cards > .no-results {
            grid-column: 1 / -1;
            text-align: center;
            padding: 4rem 2rem;
            color: var(--z-slate, #51617A);
            font-size: 1.05rem;
            background: #fff;
            border-radius: var(--z-r-lg, 22px);
            border: 2px dashed var(--z-border, #E4EAF2);
        }

        .scholarship-cards > .no-results i {
            display: block;
            font-size: 2.2rem;
            color: var(--z-teal, #51BE78);
            margin-bottom: 1rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .scholarship-section {
                padding: 3rem 1.25rem 4rem;
            }

            .scholarship-cards {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }

            .card-media {
                height: 180px;
            }

            .card-body {
                padding: 1.25rem;
            }
        }

        @media (max-width: 480px) {
            .card-media {
                height: 160px;
            }

            .card-title {
                font-size: 1.125rem;
            }

            .card-footer {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }

            .card-footer .btn-primary {
                width: 100%;
                justify-content: center;
            }

            .card-posted {
                text-align: center;
            }
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Stats Section */
        .stats-section {
            background: linear-gradient(135deg, var(--primaryy) 0%, var(--secondaryy) 100%);
            background: whitesmoke;
            padding: 50px 0;
            margin-top: 50px;
            border-radius: 12px;
            box-shadow: #1a365d;
        }

        .stats-container {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 25px;
            
        }

        .stat-item {
            text-align: center;
            flex: 1;
            min-width: 150px;
              background: whitesmoke;
              border-radius: 10px;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        /* No Results State */
     
      
  </style>
  <link rel="stylesheet" href="premium.css?v=20261104e">
  <!-- Site header (shared) -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Mulish:wght@300;400;600;700&display=swap">
  <link rel="stylesheet" href="zf-header.css?v=20261104undo">
  <link rel="stylesheet" href="zf-sections.css?v=20261105f">
  <link rel="stylesheet" href="assets/css/zf-scholarships.css?v=20261105b">
</head>
<body>
    <div id="page-preloader">
        <div class="spinner"></div>
    </div>
    <!-- Scroll Progress Bar -->
    <div class="progress-container">
        <div class="progress-bar" id="progressBar"></div>
    </div>

    <!-- ZF-HEADER:START -->
    <?php include __DIR__ . '/includes/site-header.php'; ?>
    <!-- ZF-HEADER:END -->

    <section class="zf-pagetitle">
        <div class="container zf-pagetitle__inner">
            <h1 class="zf-pagetitle__title"><?= $s ? 'Scholarship details' : 'Scholarship not found' ?></h1>
            <nav aria-label="Breadcrumb">
                <ol class="zf-pagetitle__crumbs">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="scholarships.php">Scholarships</a></li>
                    <li aria-current="page"><?= $e(mb_strimwidth($pageTitle, 0, 48, '…')) ?></li>
                </ol>
            </nav>
        </div>
    </section>

    <main class="zfa">
      <div class="container">
        <a class="zfa-back" href="scholarships.php#scholarships"><i class="fas fa-arrow-left" aria-hidden="true"></i> All scholarships</a>

        <?php if (!$s): ?>
          <div class="zfa-closed">
            <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
            <h2>We couldn’t find that scholarship</h2>
            <p>It may have been removed, or it hasn’t been published yet. Browse the scholarships that are open right now.</p>
            <a class="zfx-btn" href="scholarships.php#scholarships">Browse scholarships</a>
          </div>
        <?php else: ?>

          <?php if ($preview && $s['status'] !== 'published'): ?>
            <div class="zfa-alert zfa-alert--warn"><i class="fas fa-eye-slash" aria-hidden="true"></i><div><b>Admin preview — draft</b>This scholarship is not visible to the public yet. The form below is disabled until it is published.</div></div>
          <?php endif; ?>
          <?php if ($formErrors && !$canApply): ?>
            <div class="zfa-alert zfa-alert--err" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i><div><b>Your application was not submitted</b><?= implode('<br>', array_map($e, $formErrors)) ?></div></div>
          <?php endif; ?>
          <?php if ($submitted): ?>
            <div class="zfa-alert zfa-alert--ok" role="status"><i class="fas fa-circle-check" aria-hidden="true"></i><div><b>Application submitted — reference <?= $e($submitted) ?></b>Thank you! The Zebra Foundation team will review your application and contact you by email. <?= $studentId ? 'You can follow its progress in your <a href="zebra/student_application_status.php">student portal</a>.' : 'Create a free <a href="zebra/login.php">student account</a> with the same email to follow its progress.' ?></div></div>
          <?php endif; ?>

          <?php
          $cta = $canApply
              ? '<a class="zfx-btn" href="' . $e(ZF_APPLY_PORTAL_URL) . '"><i class="fas fa-paper-plane" aria-hidden="true"></i> Apply now</a>'
              : '<span class="zfx-btn is-disabled"><i class="fas fa-lock" aria-hidden="true"></i> ' . ($st['key'] === 'upcoming' ? $e($st['label']) : 'Applications closed') . '</span>';
          if ($canApply && $st['days'] !== null) $cta .= '<span class="zsd-cta__note"><i class="far fa-clock"></i> ' . ($st['days'] === 0 ? 'Closes today' : $st['days'] . ' day' . ($st['days'] === 1 ? '' : 's') . ' left to apply') . '</span>';
          if (!empty($s['official_url'])) $cta .= '<a class="zfx-btn zfx-btn--ghost" href="' . $e($s['official_url']) . '" target="_blank" rel="noopener noreferrer nofollow"><i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i> Official page</a>';
          echo zf_sch_details_html($s, [
              'media_base'   => 'zebra/',
              'file_url'     => 'zebra/scholarship_file.php',
              'apply_html'   => $cta,
              'apply_anchor' => '#apply',
              'hints'        => zf_sch_eligibility_hints($s, $student ? ['dob' => $student['dob'], 'country' => $student['country']] : null),
          ]);
          ?>

          <section class="zfa-formwrap" id="apply" aria-labelledby="zfa-apply-h">
            <?php if (!$canApply): ?>
              <div class="zfa-closed">
                <i class="fas fa-lock" aria-hidden="true"></i>
                <h2 id="zfa-apply-h"><?= $st['key'] === 'upcoming' ? 'Applications open soon' : ($s['status'] !== 'published' ? 'Not open for applications' : 'Applications are closed') ?></h2>
                <p><?= $st['key'] === 'upcoming'
                    ? 'This scholarship starts accepting applications on ' . $e(date('j F Y', strtotime($s['opening_date']))) . '. Come back then — or subscribe to our newsletter to get a reminder.'
                    : 'This scholarship is no longer accepting new applications. Explore other opportunities that are open right now.' ?></p>
                <a class="zfx-btn" href="scholarships.php?status=available#scholarships">See open scholarships</a>
              </div>
            <?php else: ?>
              <div class="zfa-closed zfa-account">
                <i class="fas fa-user-graduate" aria-hidden="true"></i>
                <h2 id="zfa-apply-h">Apply through your student account</h2>
                <p>Applications for <b><?= $e($s['title']) ?></b> are submitted from the Zebra Foundation student portal, so you can upload your documents once, save your progress and follow every step of your application.</p>
                <ol class="zfa-steps zfa-account__steps">
                  <li>1 · Create a free account or sign in</li>
                  <li>2 · Find this scholarship</li>
                  <li>3 · Apply &amp; track your progress</li>
                </ol>
                <a class="zfx-btn" href="<?= $e(ZF_APPLY_PORTAL_URL) ?>"><i class="fas fa-paper-plane" aria-hidden="true"></i> Apply now</a>
              </div>
            <?php endif; ?>
          </section>
        <?php endif; ?>
      </div>
    </main>

<!-- ZF-FOOTER:START -->
<?php include __DIR__ . '/includes/site-footer.php'; ?>
<!-- ZF-FOOTER:END -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  var hamburger = document.querySelector('.hamburger'), navLinks = document.querySelector('.nav-links');
  if (hamburger && navLinks) hamburger.addEventListener('click', function () {
    navLinks.classList.toggle('active');
    hamburger.innerHTML = navLinks.classList.contains('active') ? '<i class="fas fa-times"></i>' : '<i class="fas fa-bars"></i>';
  });
  window.addEventListener('scroll', function () {
    var header = document.getElementById('header'); if (header) header.classList.toggle('scrolled', window.scrollY > 50);
    var bar = document.getElementById('progressBar');
    if (bar) { var h = document.documentElement.scrollHeight - document.documentElement.clientHeight; bar.style.width = (h > 0 ? (document.documentElement.scrollTop / h) * 100 : 0) + '%'; }
  }, { passive: true });

  var form = document.querySelector('[data-zfa]'); if (!form) return;
  var about = form.querySelector('#a-about'), count = form.querySelector('[data-zfa-count]');
  var upd = function () { count.textContent = about.value.length; }; about.addEventListener('input', upd); upd();
  var photo = form.querySelector('[data-zfa-photo]');
  photo.addEventListener('change', function () {
    var f = photo.files && photo.files[0]; if (!f) return;
    form.querySelector('[data-zfa-pname]').textContent = f.name;
    var r = new FileReader(); r.onload = function (e) { var t = form.querySelector('[data-zfa-thumb]'); t.innerHTML = ''; t.style.background = 'center/cover url(' + e.target.result + ')'; }; r.readAsDataURL(f);
  });
  // Client-side check first (server validates everything again)
  form.addEventListener('submit', function (e) {
    if (!form.checkValidity()) { e.preventDefault(); var bad = form.querySelector(':invalid'); if (bad) { bad.focus(); bad.reportValidity(); } return; }
    var b = form.querySelector('button[type=submit]'); setTimeout(function () { b.disabled = true; b.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Sending…'; }, 0);
  });
});
window.addEventListener('load', function () {
  var p = document.getElementById('page-preloader');
  if (p) { p.classList.add('fade-out'); setTimeout(function () { p.style.display = 'none'; }, 500); }
});
</script>
    <script src="newsletter.js" defer></script>
<script src="zf-header.js?v=20261104b" defer></script>
<!-- Cookie consent (Consent Mode v2) + Google Analytics, loaded only after consent -->
<script src="cookie-consent.js" defer></script>
<script src="zf-analytics.js?v=20261106" defer></script>
</body>
</html>
