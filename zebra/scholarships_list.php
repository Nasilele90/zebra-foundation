<?php
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once dirname(__DIR__) . '/includes/scholarships-lib.php';

/* ---------------------------------------------------------------------
   Actions (POST + CSRF, checked by auth_admin.php). Each redirects back.
   --------------------------------------------------------------------- */
function zsl_row(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare('SELECT * FROM scholarships WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $r ?: null;
}
function zsl_done(string $type, string $msg): never
{
    flash_set($type, $msg);
    header('Location: scholarships_list.php' . (isset($_POST['return']) && preg_match('/^[a-z]+$/', (string) $_POST['return']) ? '#' . $_POST['return'] : ''));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = (string) ($_POST['act'] ?? '');
    $id  = (int) ($_POST['id'] ?? 0);
    if (isset($_POST['delete_id'])) {        // from the shared za_confirm_modal
        $act = 'delete';
        $id  = (int) $_POST['delete_id'];
    }

    if ($act === 'close_expired') {
        $n = $conn->query("UPDATE scholarships SET status = 'draft' WHERE status = 'published' AND deadline < CURDATE()") ? $conn->affected_rows : 0;
        zsl_done('success', $n > 0 ? $n . ' expired scholarship' . ($n === 1 ? ' was' : 's were') . ' closed and hidden from students (kept as drafts with their applications).' : 'No published scholarships have passed their deadline.');
    }

    $row = $id > 0 ? zsl_row($conn, $id) : null;
    if (!$row) {
        zsl_done('error', 'That scholarship no longer exists.');
    }
    $title = zf_sch_title($row['title']);

    switch ($act) {
        case 'toggle':      // publish / unpublish
            $new = $row['status'] === 'published' ? 'draft' : 'published';
            $stmt = $conn->prepare('UPDATE scholarships SET status = ? WHERE id = ?');
            $stmt->bind_param('si', $new, $id);
            $stmt->execute();
            $stmt->close();
            $note = '';
            if ($new === 'published' && zf_sch_state(['status' => 'published'] + $row)['key'] === 'closed') {
                $note = ' Note: its deadline has passed, so it shows as closed — edit the deadline to reopen it.';
            }
            zsl_done('success', '“' . $title . '” is now ' . ($new === 'published' ? 'published.' : 'a draft (hidden).') . $note);

        case 'feature':
            $stmt = $conn->prepare('UPDATE scholarships SET is_featured = 1 - is_featured WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            zsl_done('success', '“' . $title . '” ' . ($row['is_featured'] ? 'is no longer featured.' : 'is now featured.'));

        case 'close':       // close early / reopen
            $stmt = $conn->prepare('UPDATE scholarships SET is_closed = 1 - is_closed WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            zsl_done('success', $row['is_closed'] ? '“' . $title . '” is open for applications again (until its deadline).' : 'Applications for “' . $title . '” are now closed.');

        case 'duplicate':
            $full = zf_sch_find($conn, $id, false);
            $data = array_intersect_key($full, zf_sch_spec());
            $data['title'] = mb_substr($full['title'] . ' (copy)', 0, 255);
            $data['reference_number'] = null;
            $data['status'] = 'draft';
            $data['is_featured'] = 0;
            $data['is_closed'] = 0;
            foreach ($data as $k => $v) {           // ints stay ints for bind types
                if (in_array(zf_sch_spec()[$k][0], ['int', 'bool'], true) && $v !== null) $data[$k] = (int) $v;
            }
            $docs = array_map(static fn($d) => ['name' => $d['document_name'], 'mandatory' => (int) $d['is_mandatory']], $full['documents']);
            $media = [];
            foreach (['image_path', 'university_logo', 'banner_image'] as $col) {
                $media[$col] = zf_sch_copy_file($full[$col] ?? null);    // own copy, so deleting one never breaks the other
            }
            try {
                $newId = zf_sch_save($conn, $data, $full['fields'], $docs, null, $admin_email, $media);
            } catch (Throwable $e) {
                error_log('Scholarship duplicate failed: ' . $e->getMessage());
                zsl_done('error', 'The scholarship could not be duplicated.');
            }
            foreach ($full['attachments'] as $a) {
                if ($copy = zf_sch_copy_file($a['file_path'])) {
                    $stmt = $conn->prepare('INSERT INTO scholarship_attachments (scholarship_id, kind, label, file_path, original_name) VALUES (?, ?, ?, ?, ?)');
                    $stmt->bind_param('issss', $newId, $a['kind'], $a['label'], $copy, $a['original_name']);
                    $stmt->execute();
                    $stmt->close();
                }
            }
            flash_set('success', 'Duplicated as a draft. Update the title and dates, then publish.');
            header('Location: admin_scholarship.php?id=' . $newId);
            exit;

        case 'delete':
            $apps = zf_sch_app_counts($conn)[$id] ?? 0;
            if ($apps > 0) {
                zsl_done('error', '“' . $title . '” has ' . $apps . ' application' . ($apps === 1 ? '' : 's') . ' linked to it, so it can’t be deleted (that would orphan student records). Unpublish it or close it instead.');
            }
            $full = zf_sch_find($conn, $id, false);
            $stmt = $conn->prepare('DELETE FROM scholarships WHERE id = ?');   // fields/documents/attachments cascade
            $stmt->bind_param('i', $id);
            if (!$stmt->execute()) {
                $stmt->close();
                zsl_done('error', 'The scholarship could not be deleted.');
            }
            $stmt->close();
            foreach (['image_path', 'university_logo', 'banner_image'] as $col) zf_sch_unlink($full[$col] ?? null);
            foreach ($full['attachments'] as $a) zf_sch_unlink($a['file_path']);
            zsl_done('success', '“' . $title . '” was deleted.');
    }
    zsl_done('error', 'Unknown action.');
}

/* ---------------------------------------------------------------------
   Data
   --------------------------------------------------------------------- */
$scholarships = [];
if ($res = $conn->query('SELECT * FROM scholarships ORDER BY created_at DESC')) {
    $scholarships = $res->fetch_all(MYSQLI_ASSOC);
    $res->close();
}
$appCounts = zf_sch_app_counts($conn);
$totalApps = 0;
if ($res = $conn->query('SELECT COUNT(*) FROM student_applications')) {
    $totalApps = (int) $res->fetch_row()[0];
    $res->close();
}

za_head('Scholarships');
za_shell_start('scholarships', ['title' => 'Scholarships', 'sub' => $admin_email]);
echo za_flashes();
$chooser = false;
require __DIR__ . '/includes/views/admin_sch_list.php';
za_shell_end();
