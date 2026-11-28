<?php
require_once __DIR__ . '/includes/helpers.php';

/*
 * A file larger than post_max_size makes PHP silently drop the whole request
 * body before any userland code runs — $_POST, $_FILES, and the CSRF token
 * all vanish. Left unhandled, auth_admin.php's csrf_require() would kill the
 * request with a confusing "security token mismatch" error instead of
 * explaining the real problem, so this must run before that include.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES)
    && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    flash_set('error', 'That upload was too large for the server to accept (limit: '
        . ini_get('post_max_size') . '). Please use files under '
        . (MAX_UPLOAD_BYTES / 1048576) . ' MB each and try again.');
    header('Location: admin_add_scholarship.php');
    exit;
}

require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once __DIR__ . '/includes/newsletter.php';
require_once dirname(__DIR__) . '/includes/scholarships-lib.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    unset($_POST['id']);                       // this page only ever creates
    require __DIR__ . '/includes/admin_sch_save.php';   // validates, saves, redirects
    exit;
}

$old  = $_SESSION['zsch_old'] ?? [];
$errs = $_SESSION['zsch_err'] ?? [];
unset($_SESSION['zsch_old'], $_SESSION['zsch_err']);
$activeSubs = count(newsletter_active_subscribers($conn));

za_head('Add scholarship');
za_shell_start('addsch', ['title' => 'Add scholarship', 'sub' => $admin_email]);
echo za_flashes();
?>
<section class="zs-head">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>New programme</span>
    <h1>Add a scholarship</h1>
    <p>Work through the eight sections — only the basics are required. Save a draft at any time, preview it, then publish.</p>
  </div>
  <div class="zsf-head-actions"><a href="scholarships_list.php" class="zst-act"><i class="fa-solid fa-list"></i> All scholarships</a></div>
</section>
<?php
$mode = 'add';
$sch  = [];
require __DIR__ . '/includes/views/admin_sch_form.php';
za_shell_end();