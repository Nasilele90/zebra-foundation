<?php
/**
 * Read-only detail view for one student_applications row.
 * Reachable from save_scholarship.php / admin_applications.php ("View").
 */
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once __DIR__ . '/includes/application_mail.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    flash_set('error', 'Invalid application.');
    header('Location: save_scholarship.php');
    exit;
}

$stmt = $conn->prepare(
    'SELECT sa.*, u.photo AS user_photo, s.title AS scholarship_title, s.reference_number AS scholarship_ref
     FROM student_applications sa
     LEFT JOIN users u ON u.id = sa.user_id
     LEFT JOIN scholarships s ON s.id = sa.scholarship_id
     WHERE sa.id = ?'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$a = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$a) {
    flash_set('error', 'That application no longer exists.');
    header('Location: save_scholarship.php');
    exit;
}

/* Opening an application clears its "new" alert (bell + side menu) for the whole team.
   Done before the shell renders, so this page's badges are already up to date. */
zfms_seen_mark($conn, 'app', (string) $id, (int) $admin_id);

/* ---- Update status / remarks ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_update_status'])) {
    $status  = (string) ($_POST['status'] ?? '');
    $remarks = trim((string) ($_POST['remarks'] ?? ''));

    if (!in_array($status, zfms_app_statuses(), true)) {
        flash_set('error', 'Choose a valid status.');
    } elseif ($status === 'Rejected' && $remarks === '') {
        flash_set('error', 'Please write the rejection reason in the remarks — the student will see it.');
    } else {
        $stmt = $conn->prepare('UPDATE student_applications
                                SET status = ?, admin_remarks = ?, status_updated_at = NOW()
                                WHERE id = ?');
        $stmt->bind_param('ssi', $status, $remarks, $id);
        if ($stmt->execute()) {
            if (!empty($a['user_id'])) {
                zfms_sync_latest_status($conn, (int) $a['user_id']);
            }
            $statusChanged = $status !== (string) $a['status'];
            if ($statusChanged) {
                $h = $conn->prepare('INSERT INTO application_status_history (application_id, status, remarks)
                                     VALUES (?, ?, ?)');
                $h->bind_param('iss', $id, $status, $remarks);
                $h->execute();
                $h->close();
            }

            $msg      = 'Application marked as “' . $status . '” — the student sees this immediately.';
            $flashType = 'success';
            if ($statusChanged && trim((string) $a['email']) !== '') {
                $refNo = 'ZF-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
                $sent  = application_status_send(
                    (string) $a['email'],
                    (string) $a['first_name'],
                    (string) $a['course_name'],
                    $refNo,
                    $status,
                    $remarks
                );
                if ($sent) {
                    $msg .= ' An email notification was sent to ' . $a['email'] . '.';
                } else {
                    $msg .= ' The email notification could not be sent — check the mail settings.';
                    $flashType = 'warning';
                }
            }
            flash_set($flashType, $msg);
        } else {
            flash_set('error', 'The status could not be saved. Please try again.');
        }
        $stmt->close();
    }
    header('Location: admin_view_application.php?id=' . $id);
    exit;
}

/* ---- Upload / replace offer letter ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_upload_offer'])) {
    $up = handle_upload($_FILES['offer_letter'] ?? [], ['pdf', 'doc', 'docx'], 'offer', 'offers');
    if (!$up['ok']) {
        flash_set('error', $up['error']);
    } else {
        $stmt = $conn->prepare('UPDATE student_applications SET offer_letter = ? WHERE id = ?');
        $stmt->bind_param('si', $up['path'], $id);
        if ($stmt->execute()) {
            $old = (string) ($a['offer_letter'] ?? '');
            if ($old !== '' && str_starts_with(basename($old), 'offer_') && is_file(__DIR__ . '/' . $old)) {
                @unlink(__DIR__ . '/' . $old);
            }

            $msg = 'Offer letter uploaded — the student can download it from their portal now.';
            $flashType = 'success';
            if (trim((string) $a['email']) !== '') {
                $refNo = 'ZF-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
                $sent  = application_offer_letter_send(
                    (string) $a['email'],
                    (string) $a['first_name'],
                    (string) $a['course_name'],
                    $refNo,
                    __DIR__ . '/' . $up['path']
                );
                if ($sent) {
                    $msg .= ' A copy was emailed to ' . $a['email'] . '.';
                } else {
                    $msg .= ' The email with the attached letter could not be sent — check the mail settings.';
                    $flashType = 'warning';
                }
            }
            flash_set($flashType, $msg);
        } else {
            flash_set('error', 'The offer letter could not be saved. Please try again.');
        }
        $stmt->close();
    }
    header('Location: admin_view_application.php?id=' . $id);
    exit;
}

$fullName = trim($a['first_name'] . ' ' . $a['last_name']);
$genderLabel = match ($a['gender']) {
    'm', 'M' => 'Male',
    'f', 'F' => 'Female',
    'o', 'O' => 'Prefer not to say',
    default  => $a['gender'] ? ucfirst((string) $a['gender']) : '',
};

$dobLabel = '';
if (!empty($a['birth_date'])) {
    $dobTs = safe_strtotime($a['birth_date']);
    if ($dobTs !== false) {
        $age = floor((time() - $dobTs) / 31556926);
        $dobLabel = format_date($a['birth_date'], 'F j, Y') . ' (Age ' . $age . ')';
    }
}

$admissionLabels = ['New-Admission' => 'New admission', 'transfer' => 'Lateral-entry admission'];
$admissionLabel  = $admissionLabels[$a['admission_type']] ?? ($a['admission_type'] ?: '');

$refNo = 'ZF-' . str_pad((string) $a['id'], 6, '0', STR_PAD_LEFT);

$docFilename = $a['document_path'] ? basename((string) $a['document_path']) : '';
$docExists   = $docFilename !== '' && file_exists(__DIR__ . '/uploads/' . $docFilename);

$email = trim((string) $a['email']);
$phone = trim((string) $a['phone_number']);
/* tel: needs digits and an optional leading + only */
$phoneHref = $phone !== '' ? preg_replace('/[^0-9+]/', '', $phone) : '';

/**
 * Read-only "label above value" tile. Pass $html for pre-escaped markup
 * (links); otherwise $value is escaped here. Blank renders a muted note.
 */
function za_kv(string $label, string $value, bool $span2 = false, string $html = ''): string
{
    $cls = 'za-kv' . ($span2 ? ' span-2' : '');
    if ($html !== '') {
        $val = $html;
    } elseif ($value !== '') {
        $val = e($value);
    } else {
        $val = '<span class="muted">Not provided</span>';
    }
    return '<div class="' . $cls . '"><label>' . e($label) . '</label><div class="v">' . $val . '</div></div>';
}

/** Section banner matching the console's card language. */
function za_detail_section(string $icon, string $title, string $sub): string
{
    return '<div class="za-detail-section"><span class="za-detail-section-ico"><i class="' . e($icon) . '"></i></span>'
         . '<div><div class="za-detail-section-title">' . e($title) . '</div>'
         . '<div class="za-detail-section-sub">' . e($sub) . '</div></div>'
         . '<span class="za-detail-section-line"></span></div>';
}

/** Sidebar meta row: icon + label above value. */
function za_meta_row(string $icon, string $label, string $valueHtml): string
{
    return '<div class="za-meta-row"><span class="za-meta-ico"><i class="' . e($icon) . '"></i></span>'
         . '<div><div class="lbl">' . e($label) . '</div><div class="val">' . $valueHtml . '</div></div></div>';
}

/* Page layout lives in includes/views/admin_app_view.php */
require __DIR__ . '/includes/views/admin_app_view.php';
