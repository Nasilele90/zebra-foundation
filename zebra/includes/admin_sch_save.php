<?php
/**
 * POST handler shared by admin_add_scholarship.php (new) and
 * admin_scholarship.php (edit). Include after auth_admin.php (which has
 * already verified the CSRF token). Always redirects.
 *
 * Buttons (name="action"):
 *   draft   – save, status = draft
 *   publish – save, status = published
 *   save    – save with the status chosen in the Publishing tab
 *   preview – save (status as chosen), then open the in-console preview
 */
require_once dirname(__DIR__, 2) . '/includes/scholarships-lib.php';
require_once __DIR__ . '/scholarship_mail.php';
require_once __DIR__ . '/newsletter.php';

function zsch_fail(string $back, array $errors, string $message): never
{
    $old = $_POST;
    unset($old['csrf_token']);
    $_SESSION['zsch_old'] = $old;
    $_SESSION['zsch_err'] = $errors;
    flash_set('error', $message);
    header('Location: ' . $back);
    exit;
}

$editId = (int) ($_POST['id'] ?? 0) ?: null;
$back   = $editId ? 'admin_scholarship.php?id=' . $editId : 'admin_add_scholarship.php';
$action = in_array($_POST['action'] ?? '', ['draft', 'publish', 'save', 'preview'], true) ? $_POST['action'] : 'save';

/* Existing record (edit) */
$existing = null;
if ($editId) {
    $stmt = $conn->prepare('SELECT * FROM scholarships WHERE id = ?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$existing) {
        flash_set('error', 'That scholarship no longer exists.');
        header('Location: scholarships_list.php');
        exit;
    }
}

if ($action === 'draft')   $_POST['status'] = 'draft';
if ($action === 'publish') $_POST['status'] = 'published';

[$data, $errors, $fields, $docs] = zf_sch_from_post($_POST);

/* Publishing a scholarship that is already past its deadline is almost always a mistake */
if (!$errors && $data['status'] === 'published' && $data['deadline'] < date('Y-m-d') && empty($data['is_closed'])
    && (!$existing || $existing['deadline'] !== $data['deadline'])) {
    $errors['deadline'] = 'The deadline is in the past: students would see this as closed. Pick a future date or save as a draft.';
}
if ($errors) {
    zsch_fail($back, $errors, 'Please fix the highlighted fields (' . count($errors) . ').');
}

/* ---------- Images (featured / logo / banner) ---------- */
$media = [];
$replaced = [];
$imageInputs = ['image' => 'image_path', 'university_logo' => 'university_logo', 'banner_image' => 'banner_image'];
foreach ($imageInputs as $input => $col) {
    $current = (string) ($existing[$col] ?? '');
    if (!empty($_FILES[$input]['name'])) {
        $up = handle_upload($_FILES[$input], ['jpg', 'jpeg', 'png', 'webp'], $col === 'image_path' ? 'scholarship' : str_replace('_', '', $col));
        if (!$up['ok']) {
            zsch_fail($back, [$input => $up['error']], $up['error']);
        }
        $media[$col] = $up['path'];
        if ($current !== '') $replaced[] = $current;
    } elseif (!empty($_POST['remove_' . $input]) && $current !== '') {
        $media[$col] = null;
        $replaced[] = $current;
    } else {
        $media[$col] = $current !== '' ? $current : null;
    }
}

/* ---------- Save ---------- */
try {
    $id = zf_sch_save($conn, $data, $fields, $docs, $editId, $admin_email, $media);
} catch (mysqli_sql_exception $e) {
    foreach ($media as $col => $path) {        // roll back freshly uploaded images
        if ($path && $path !== ($existing[$col] ?? null)) zf_sch_unlink($path);
    }
    if ((int) $e->getCode() === 1062) {
        zsch_fail($back, ['reference_number' => 'Another scholarship already uses this reference ID.'], 'That reference ID is already in use.');
    }
    error_log('Scholarship save failed: ' . $e->getMessage());
    zsch_fail($back, [], 'The scholarship could not be saved because of a database error. Please try again.');
}
foreach ($replaced as $old) {
    zf_sch_unlink($old);
}

/* ---------- Attachments (PDF) ---------- */
$removeIds = array_map('intval', (array) ($_POST['remove_attachments'] ?? []));
if ($removeIds) {
    $in = implode(',', array_fill(0, count($removeIds), '?'));
    $stmt = $conn->prepare("SELECT id, file_path FROM scholarship_attachments WHERE scholarship_id = ? AND id IN ($in)");
    $stmt->bind_param('i' . str_repeat('i', count($removeIds)), $id, ...$removeIds);
    $stmt->execute();
    $gone = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    foreach ($gone as $g) {
        zf_sch_unlink($g['file_path']);
        $d = $conn->prepare('DELETE FROM scholarship_attachments WHERE id = ?');
        $d->bind_param('i', $g['id']);
        $d->execute();
        $d->close();
    }
}
$attErrors = [];
if (!empty($_FILES['attachments']['name']) && is_array($_FILES['attachments']['name'])) {
    $kinds = zf_sch_options()['doc_kinds'];
    $kind  = isset($kinds[$_POST['attachment_kind'] ?? '']) ? $_POST['attachment_kind'] : 'other';
    $label = mb_substr(trim((string) ($_POST['attachment_label'] ?? '')), 0, 200);
    $count = count($_FILES['attachments']['name']);
    for ($i = 0; $i < min($count, 10); $i++) {
        if (($_FILES['attachments']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        $file = [];
        foreach (['name', 'type', 'tmp_name', 'error', 'size'] as $k) $file[$k] = $_FILES['attachments'][$k][$i];
        $up = handle_upload($file, ['pdf'], 'schdoc', 'scholarship_docs');
        if (!$up['ok']) {
            $attErrors[] = mb_substr((string) $file['name'], 0, 60) . ': ' . $up['error'];
            continue;
        }
        $orig = mb_substr(basename((string) $file['name']), 0, 255);
        $lab  = $label !== '' ? ($count > 1 ? $label . ' (' . ($i + 1) . ')' : $label) : mb_substr(pathinfo($orig, PATHINFO_FILENAME), 0, 200);
        $stmt = $conn->prepare('INSERT INTO scholarship_attachments (scholarship_id, kind, label, file_path, original_name) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('issss', $id, $kind, $lab, $up['path'], $orig);
        $stmt->execute();
        $stmt->close();
    }
}

/* ---------- Notifications on first publish ---------- */
$nowPublished = $data['status'] === 'published';
$wasPublished = $existing && $existing['status'] === 'published';
if ($nowPublished && !$wasPublished) {
    $imagePath = (string) ($media['image_path'] ?? '');
    [$emailed, ] = notify_students_of_new_scholarship($conn, [
        'title'       => $data['title'],
        'description' => zf_sch_excerpt($data['overview'] ?: $data['description'], 600),
        'eligibility' => $data['eligibility'],
        'country'     => $data['country'],
        'study_type'  => $data['study_type'],
        'deadline'    => $data['deadline'],
        'image_path'  => $imagePath,
    ]);
    flash_set('success', 'Scholarship published — it is now live on the website and in the student portal. '
        . ($emailed > 0 ? 'Notified ' . $emailed . ' student' . ($emailed === 1 ? '' : 's') . ' by email.' : 'No student emails could be sent.'));
    if (!empty($_POST['notify_subscribers'])) {
        [$sent, $failedMails] = newsletter_announce_scholarship($conn, [
            'title'        => $data['title'],
            'description'  => zf_sch_excerpt($data['overview'] ?: $data['description'], 600),
            'country'      => $data['country'],
            'degree_level' => $data['study_type'],
            'funding_type' => (string) $data['funding_type'],
            'amount'       => (string) ($data['award_summary'] ?? ''),
            'deadline'     => $data['deadline'],
        ], $imagePath !== '' ? __DIR__ . '/../' . $imagePath : '');
        if ($sent > 0)        flash_set('success', 'Newsletter sent to ' . $sent . ' subscriber' . ($sent === 1 ? '' : 's') . '.');
        if ($failedMails > 0) flash_set('warning', $failedMails . ' newsletter email' . ($failedMails === 1 ? '' : 's') . ' could not be sent.');
    }
} else {
    flash_set('success', $nowPublished ? 'Changes saved — the live scholarship is updated everywhere.' : 'Saved as a draft (hidden from students).');
}
foreach ($attErrors as $msg) {
    flash_set('warning', 'Attachment skipped — ' . $msg);
}

unset($_SESSION['zsch_old'], $_SESSION['zsch_err']);
header('Location: ' . ($action === 'preview' ? 'admin_scholarship.php?id=' . $id . '&view=preview' : ($editId ? 'admin_scholarship.php?id=' . $id : 'scholarships_list.php')));
exit;
