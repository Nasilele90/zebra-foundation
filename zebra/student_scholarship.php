<?php
/**
 * Student portal — scholarships.
 *   student_scholarship.php          catalogue (search + advanced filters)
 *   student_scholarship.php?id=N     full details (sections A–F) + apply
 * Same records as the public scholarships page (published rows of `scholarships`).
 */
require_once __DIR__ . '/includes/auth_student.php';
require_once __DIR__ . '/includes/ui.php';
require_once dirname(__DIR__) . '/includes/scholarships-lib.php';
require_once dirname(__DIR__) . '/includes/scholarship-details.php';

$name = trim($student['first_name'] . ' ' . $student['last_name']);
$uid  = (int) $student['id'];

/* This student's applications per scholarship (latest first) */
$myApps = [];
$stmt = $conn->prepare('SELECT id, scholarship_id, status FROM student_applications
                        WHERE scholarship_id IS NOT NULL AND (user_id = ? OR (user_id IS NULL AND email = ?))
                        ORDER BY submitted_at DESC');
$stmt->bind_param('is', $uid, $student['email']);
$stmt->execute();
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $a) {
    $myApps[(int) $a['scholarship_id']] ??= $a;
}
$stmt->close();

$hintStudent = ['dob' => $student['dob'] ?? null, 'country' => $student['country'] ?? null];

/* ---------------- Details view ---------------- */
$id = (int) ($_GET['id'] ?? 0);
if ($id > 0) {
    $s = zf_sch_find($conn, $id, true);
    if (!$s) {
        flash_set('error', 'That scholarship is not available.');
        header('Location: student_scholarship.php');
        exit;
    }
    $st   = zf_sch_state($s);
    $mine = $myApps[(int) $s['id']] ?? null;
    if ($mine) {
        $cta = '<a class="zfx-btn" href="student_application_status.php"><i class="fa-solid fa-circle-check"></i> Applied · ' . e($mine['status']) . '</a>'
             . '<span class="zsd-cta__note">Reference ZF-' . str_pad((string) $mine['id'], 6, '0', STR_PAD_LEFT) . '</span>';
    } elseif ($st['can_apply']) {
        $cta = '<form action="applications_sholarship.php" method="POST" style="display:inline">' . csrf_field()
             . '<input type="hidden" name="scholarship_id" value="' . (int) $s['id'] . '">'
             . '<button type="submit" class="zfx-btn"><i class="fa-solid fa-paper-plane"></i> Apply now</button></form>'
             . ($st['days'] !== null ? '<span class="zsd-cta__note"><i class="fa-regular fa-clock"></i> ' . e($st['label'] === 'Open' ? $st['days'] . ' days left' : $st['label']) . '</span>' : '');
    } else {
        $cta = '<span class="zfx-btn is-disabled"><i class="fa-solid fa-lock"></i> ' . e($st['key'] === 'upcoming' ? $st['label'] : 'Applications closed') . '</span>';
    }

    zfms_head(zf_sch_title($s['title']));
    zfms_shell_start('student', 'scholarships', ['title' => 'Scholarship', 'who' => $name, 'sub' => $student['email'], 'photo' => $student['photo']]);
    ?>
    <link rel="stylesheet" href="../assets/css/zf-scholarships.css?v=20261105">
    <?= ui_flashes() ?>
    <p style="margin:0 0 14px"><a class="zd-btn zd-btn--line" href="student_scholarship.php"><i class="fa-solid fa-arrow-left"></i> All scholarships</a></p>
    <div class="zf-sch-scope zsp-detail">
      <?= zf_sch_details_html($s, ['media_base' => '', 'file_url' => 'scholarship_file.php', 'apply_html' => $cta,
                                    'hints' => zf_sch_eligibility_hints($s, $hintStudent)]) ?>
    </div>
    <?php
    zfms_shell_end();
    exit;
}

/* ---------------- Catalogue ---------------- */
$all = zf_sch_search($conn, zf_sch_filters(['sort' => 'recommended']), 1, 500);
$scholarships = $all['rows'];
$facets = zf_sch_facets($conn);

/* Page layout lives in includes/views/student_scholarships.php */
require __DIR__ . '/includes/views/student_scholarships.php';
