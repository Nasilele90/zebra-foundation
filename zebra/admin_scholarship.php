<?php
require_once __DIR__ . '/includes/helpers.php';

/* Oversized upload: PHP drops the whole body (and CSRF token) — explain instead of failing. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES)
    && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    flash_set('error', 'That upload was too large for the server to accept (limit: '
        . ini_get('post_max_size') . '). Please use files under ' . (MAX_UPLOAD_BYTES / 1048576) . ' MB each.');
    header('Location: ' . (isset($_GET['id']) ? 'admin_scholarship.php?id=' . (int) $_GET['id'] : 'scholarships_list.php'));
    exit;
}

require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once __DIR__ . '/includes/newsletter.php';
require_once dirname(__DIR__) . '/includes/scholarships-lib.php';
require_once dirname(__DIR__) . '/includes/scholarship-details.php';

/* Save changes to an existing scholarship */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ((int) ($_POST['id'] ?? 0) <= 0) {
        flash_set('error', 'That scholarship no longer exists.');
        header('Location: scholarships_list.php');
        exit;
    }
    require __DIR__ . '/includes/admin_sch_save.php';   // validates, saves, redirects
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
$scholarship = $id > 0 ? zf_sch_find($conn, $id, false) : null;
if ($id > 0 && (!$scholarship || (int) $scholarship['id'] !== $id)) {
    flash_set('error', 'That scholarship no longer exists.');
    header('Location: scholarships_list.php');
    exit;
}

/* No scholarship picked yet — show the catalogue in "choose to edit" mode */
if (!$scholarship) {
    $scholarships = [];
    if ($res = $conn->query('SELECT * FROM scholarships ORDER BY created_at DESC')) {
        $scholarships = $res->fetch_all(MYSQLI_ASSOC);
        $res->close();
    }
    $appCounts = zf_sch_app_counts($conn);
    za_head('Edit scholarship');
    za_shell_start('editsch', ['title' => 'Edit scholarship', 'sub' => $admin_email]);
    echo za_flashes();
    $chooser = true;
    require __DIR__ . '/includes/views/admin_sch_list.php';
    za_shell_end();
    exit;
}

$appCount = zf_sch_app_counts($conn)[$id] ?? 0;

/* In-console preview: exactly what students and visitors see */
if (($_GET['view'] ?? '') === 'preview') {
    $st = zf_sch_state($scholarship);
    za_head('Preview · ' . zf_sch_title($scholarship['title']));
    za_shell_start('editsch', ['title' => 'Preview', 'sub' => $admin_email]);
    echo za_flashes();
    ?>
<link rel="stylesheet" href="assets/css/zsch-admin.css?v=20261105">
<link rel="stylesheet" href="../assets/css/zf-scholarships.css?v=20261105">
<div class="zsc-preview-bar">
  <i class="fa-solid fa-display"></i>
  <b>Preview — <?= $scholarship['status'] === 'published' ? 'this is live' : 'draft, not visible to students' ?> · <?= e($st['label']) ?></b>
  <a class="zst-act" href="admin_scholarship.php?id=<?= $id ?>"><i class="fa-solid fa-pen"></i> Back to editing</a>
  <?php if ($scholarship['status'] === 'published'): ?><a class="zst-act" href="../apply.php?id=<?= $id ?>" target="_blank" rel="noopener"><i class="fa-solid fa-up-right-from-square"></i> Open public page</a><?php endif; ?>
</div>
<div class="zsc-preview zf-sch-scope">
  <?= zf_sch_details_html($scholarship, ['media_base' => '', 'file_url' => 'scholarship_file.php']) ?>
</div>
<?php
    za_shell_end();
    exit;
}

$old  = $_SESSION['zsch_old'] ?? [];
$errs = $_SESSION['zsch_err'] ?? [];
unset($_SESSION['zsch_old'], $_SESSION['zsch_err']);
$activeSubs = count(newsletter_active_subscribers($conn));

za_head('Edit scholarship');
za_shell_start('editsch', ['title' => 'Edit scholarship', 'sub' => $admin_email]);
echo za_flashes();
$st = zf_sch_state($scholarship);
?>
<section class="zs-head">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span><?= $scholarship['status'] === 'published' ? 'Published' : 'Draft' ?> · <?= e($st['label']) ?></span>
    <h1><?= e(zf_sch_title($scholarship['title'])) ?></h1>
    <p>Changes appear on the public scholarships page, the student portal and the application page as soon as you save.</p>
  </div>
  <div class="zsf-head-actions">
    <a href="admin_scholarship.php?id=<?= $id ?>&amp;view=preview" class="zst-act"><i class="fa-solid fa-display"></i> Preview</a>
    <a href="scholarships_list.php" class="zst-act"><i class="fa-solid fa-list"></i> All scholarships</a>
  </div>
</section>
<?php
$mode = 'edit';
$sch  = $scholarship;
require __DIR__ . '/includes/views/admin_sch_form.php';
za_shell_end();