<?php
/**
 * ZEBRA CONSOLE — admin component library.
 * Every admin page renders through these; the student portal keeps ui.php.
 *
 * Layout:     za_head() · za_shell_start() · za_shell_end()
 * Components: za_stat · za_badge · za_avatar · za_alert · za_flashes(toasts)
 *             za_empty · za_stars · za_confirm_modal · za_mini_cal
 *             za_table_tools · za_pager
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/messaging.php';
require_once __DIR__ . '/contact_inbox.php';
require_once __DIR__ . '/admin_seen.php';

/**
 * Cache-bust a local asset URL with its file modification time, so browsers
 * and Hostinger's CDN (which cache assets/css & assets/js for 7 days) fetch
 * the new file the moment it's deployed instead of serving a stale copy.
 */
function za_asset(string $path): string
{
    $abs = __DIR__ . '/../' . $path;
    $v   = is_file($abs) ? filemtime($abs) : time();
    return $path . '?v=' . $v;
}

/* ---------------------------------------------------------------- <head> */

function za_head(string $title, bool $charts = false): void
{
    ?><!DOCTYPE html>
<html lang="en">
<head>
<script>(function(){try{if(localStorage.getItem('za-theme')==='dark'){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · Zebra Console</title>
<link rel="icon" type="image/png" sizes="32x32" href="../assets/brand/favicon-32.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="<?= e(za_asset('assets/css/zadmin.css')) ?>">
<!-- Green portal theme + floating header/rail shell shared with the student portal -->
<link rel="stylesheet" href="<?= e(za_asset('assets/css/zportal.css')) ?>">
<link rel="stylesheet" href="<?= e(za_asset('assets/css/zshell.css')) ?>">
<link rel="stylesheet" href="<?= e(za_asset('assets/css/zadmin-shell.css')) ?>">
<link rel="stylesheet" href="<?= e(za_asset('assets/css/zmotion.css')) ?>">
<link rel="stylesheet" href="<?= e(za_asset('assets/css/zsearch.css')) ?>">
<script>/* motion layer switch (assets/css/zmotion.css) */(function(d){try{if(matchMedia('(prefers-reduced-motion: reduce)').matches)return;d.classList.add('zm');try{if(!sessionStorage.getItem('zm-shell')){d.classList.add('zm-first');sessionStorage.setItem('zm-shell','1');}}catch(e){}var go=function(){d.classList.add('zm-go');};addEventListener('pagereveal',function(e){if(e.viewTransition){d.classList.add('zm-vt');go();}});addEventListener('load',function(){setTimeout(go,120);});setTimeout(go,4200);}catch(e){d.classList.add('zm-go');}})(document.documentElement);</script>
<?php if ($charts): ?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><?php endif; ?>
<style>
  /* Inline and self-contained (not zadmin.css) so it paints correctly on
     the very first frame, before fonts/CSS/JS have finished loading. */
  #za-preloader{position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;background:#F5F7F5;transition:opacity .5s cubic-bezier(.32,.72,0,1),visibility .5s}
  :root[data-theme="dark"] #za-preloader{background:#0B0F0D}
  #za-preloader.za-preloader-hide{opacity:0;visibility:hidden;pointer-events:none}
  .za-preloader-mark{position:relative;width:64px;height:64px;display:flex;align-items:center;justify-content:center}
  .za-preloader-mark::before{content:'';position:absolute;inset:0;border-radius:50%;border:3px solid rgba(23,100,72,.15);border-top-color:#176448;animation:za-preloader-spin .85s linear infinite}
  :root[data-theme="dark"] .za-preloader-mark::before{border-color:rgba(41,160,109,.18);border-top-color:#29A06D}
  .za-preloader-mark img{width:40px;height:40px;object-fit:contain;animation:za-preloader-pulse 1.6s ease-in-out infinite}
  @keyframes za-preloader-spin{to{transform:rotate(360deg)}}
  @keyframes za-preloader-pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.08)}}
</style>
</head>
<body>
<div id="za-preloader" role="status" aria-label="Loading">
  <div class="za-preloader-mark"><img src="../assets/img/logo-green.png" alt=""></div>
</div>
<script>
(function () {
  var el = document.getElementById('za-preloader');
  if (!el) return;
  var hidden = false;
  function hide() {
    if (hidden) return;
    hidden = true;
    el.classList.add('za-preloader-hide');
    setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 550);
  }
  if (document.readyState === 'complete') { hide(); } else { window.addEventListener('load', hide); }
  setTimeout(hide, 4000); // never trap the UI if a resource stalls
})();
</script>
<?php
}

/* ----------------------------------------------------------- Navigation */

function za_nav(array $counts = []): array
{
    return [
        'Overview' => [
            ['admin_dashboard.php', 'fa-solid fa-gauge-high', 'Dashboard', 'dashboard', 0],
        ],
        'Students' => [
            ['users.php',                  'fa-solid fa-users',     'All students',    'students', 0],
            ['manage-student.php',         'fa-solid fa-user-gear', 'Manage students', 'manage',   0],
            ['manage-student-access.php',  'fa-solid fa-user-lock', 'Account access',  'access',   0],
        ],
        'Scholarships' => [
            ['scholarships_list.php',    'fa-solid fa-award',        'Scholarships',  'scholarships', 0],
            ['admin_add_scholarship.php','fa-solid fa-circle-plus',  'Add scholarship','addsch',      0],
            ['admin_scholarship.php',    'fa-solid fa-pen-to-square','Edit scholarship','editsch',    0],
            ['save_scholarship.php',     'fa-solid fa-inbox',        'Applications',  'apps',  $counts['apps'] ?? 0],
            ['admin_applications.php',   'fa-solid fa-file-pdf',     'PDF export',    'apppdf', 0],
        ],
        'Communication' => [
            ['admin_messages.php',      'fa-solid fa-envelope',      'Contact inbox', 'inbox', $counts['inbox'] ?? 0],
            ['Admin_send_massages.php', 'fa-solid fa-paper-plane',   'Messages',      'send',  $counts['replies'] ?? 0],
            ['admin_newsletter.php',    'fa-solid fa-envelopes-bulk','Newsletter',    'newsletter', 0],
            ['admin_campaign.php',      'fa-solid fa-bullhorn',      'Email campaign','campaign', 0],
            ['admin_announcement.php',  'fa-solid fa-image',         'Homepage popup','announce', 0],
            ['admin_testimonials.php',  'fa-solid fa-comment-dots',  'Testimonials',  'testimonials', $counts['pending'] ?? 0],
        ],
        'Payments' => [
            ['admin_payments.php', 'fa-solid fa-credit-card', 'Payments', 'payments', 0],
        ],
        'Certificates' => [
            ['admin_bonafide.php', 'fa-solid fa-file-signature', 'Bonafide Certificates', 'bonafide', 0],
        ],
        'Account' => [
            ['admin_settings.php',      'fa-solid fa-gear',          'Settings',      'settings', 0],
        ],
    ];
}

/** Light nav/notification counters. Safe if a table is missing. */
function za_counts(?mysqli $conn): array
{
    $counts = ['pending' => 0, 'inbox' => 0, 'apps' => 0, 'replies' => 0];
    if (!$conn instanceof mysqli) {
        return $counts;
    }
    /* Everything here is "not handled yet", so each alert clears as soon as
       someone on the team opens the item (see includes/admin_seen.php). */
    $counts['replies'] = zfms_msg_admin_unread($conn);       // student replies nobody has opened
    $counts['inbox']   = zfms_unseen_contact_count($conn);   // contact enquiries nobody has opened
    $counts['apps']    = zfms_unseen_apps_count($conn);      // applications nobody has opened
    $q = [
        'pending' => "SELECT COUNT(*) c FROM testimonials WHERE status = 'pending'",
    ];
    foreach ($q as $k => $sql) {
        if ($res = @$conn->query($sql)) {
            $counts[$k] = (int) ($res->fetch_assoc()['c'] ?? 0);
            $res->close();
        }
    }
    return $counts;
}

/**
 * Open the console shell (sidebar + topbar + content).
 *
 * $active nav key ('dashboard', 'students', …)
 * $opts   ['title' => crumb, 'sub' => admin email, 'search' => row selector for global filter]
 */
function za_shell_start(string $active, array $opts = []): void
{
    global $conn, $admin_photo;
    $photo  = (string) ($admin_photo ?? '');
    $counts = za_counts($conn ?? null);
    $nav    = za_nav($counts);
    $title  = $opts['title'] ?? 'Dashboard';
    $email  = $opts['sub'] ?? '';
    $notif  = $counts['pending'] + $counts['inbox'] + $counts['apps'] + $counts['replies'];
    $latestReplies = $counts['replies'] > 0 && $conn instanceof mysqli ? zfms_msg_admin_latest_unread($conn, 3) : [];
    $latestApps    = $counts['apps'] > 0 && $conn instanceof mysqli ? zfms_unseen_apps_latest($conn, 3) : [];
    $hour   = (int) date('G');
    $hello  = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $tabs   = [
        ['admin_dashboard.php', 'Overview',     ['dashboard']],
        ['save_scholarship.php', 'Applications', ['apps', 'apppdf']],
        ['users.php',            'Students',     ['students', 'manage', 'access']],
    ];
    ?>
<div class="za-app sp zx zax">
  <div class="za-veil zax-veil"></div>

  <!-- ================= Floating header ================= -->
  <header class="zx-head">
    <button type="button" class="zx-burger" data-nav-toggle aria-label="Open menu"><i class="fa-solid fa-bars"></i></button>

    <a class="zx-brand" href="admin_dashboard.php" aria-label="Zebra Console home">
      <span class="zx-brand__logo"><img src="../assets/img/logo-green.png" alt=""></span>
      <span class="zx-brand__txt"><b>Zebra Console</b><small>Foundation admin</small></span>
    </a>

    <nav class="zx-tabs" aria-label="Sections">
      <?php foreach ($tabs as [$href, $label, $keys]): $on = in_array($active, $keys, true); ?>
        <a href="<?= e($href) ?>" class="<?= $on ? 'is-on' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= e($label) ?><?php if ($label === 'Applications' && $counts['apps'] > 0): ?><span class="zx-tabs__n"><?= (int) $counts['apps'] ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="zx-head__right">
      <?php if (!empty($opts['search'])): ?>
        <div class="zx-search" id="zaSearch" role="search">
          <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
          <input type="search" placeholder="Search students, applications, payments…" aria-label="Search this page and the whole console" data-global-search="<?= e($opts['search']) ?>" data-zsearch-endpoint="ajax_global_search.php" data-zsearch-key="admin" data-zsearch-actions='[{"label":"New scholarship","url":"admin_add_scholarship.php","icon":"fa-solid fa-circle-plus","keywords":"add create publish"},{"label":"Review applications","url":"save_scholarship.php","icon":"fa-solid fa-inbox","keywords":"applications approve status"},{"label":"Send a message to students","url":"Admin_send_massages.php","icon":"fa-solid fa-paper-plane","keywords":"message chat reply inbox"},{"label":"Contact inbox","url":"admin_messages.php","icon":"fa-solid fa-envelope","keywords":"enquiries contact website"},{"label":"Record or review payments","url":"admin_payments.php","icon":"fa-solid fa-credit-card","keywords":"payment receipt money fees"},{"label":"Issue a bonafide certificate","url":"admin_bonafide.php","icon":"fa-solid fa-file-signature","keywords":"certificate letter"},{"label":"Export applications to PDF","url":"admin_applications.php","icon":"fa-solid fa-file-pdf","keywords":"export download report"},{"label":"Homepage popup announcement","url":"admin_announcement.php","icon":"fa-solid fa-image","keywords":"popup banner photo announcement website homepage"},{"label":"Send an email campaign","url":"admin_campaign.php","icon":"fa-solid fa-bullhorn","keywords":"email announcement newsletter broadcast"},{"label":"Send newsletter","url":"admin_newsletter.php","icon":"fa-solid fa-envelopes-bulk","keywords":"email subscribers"},{"label":"Switch light / dark mode","url":"#","run":"theme","icon":"fa-solid fa-circle-half-stroke","keywords":"theme night dark light"},{"label":"Visit public website","url":"../index.php","icon":"fa-solid fa-globe","keywords":"site home"}]'>
          <kbd class="zx-search__kbd" aria-hidden="true">Ctrl K</kbd>
        </div>
      <?php else: ?>
        <form class="zx-search" id="zaSearch" action="users.php" method="get" role="search">
          <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
          <input type="search" name="q" placeholder="Search students, applications, payments…" aria-label="Search the whole console" data-global-search="" data-zsearch-endpoint="ajax_global_search.php" data-zsearch-key="admin" data-zsearch-actions='[{"label":"New scholarship","url":"admin_add_scholarship.php","icon":"fa-solid fa-circle-plus","keywords":"add create publish"},{"label":"Review applications","url":"save_scholarship.php","icon":"fa-solid fa-inbox","keywords":"applications approve status"},{"label":"Send a message to students","url":"Admin_send_massages.php","icon":"fa-solid fa-paper-plane","keywords":"message chat reply inbox"},{"label":"Contact inbox","url":"admin_messages.php","icon":"fa-solid fa-envelope","keywords":"enquiries contact website"},{"label":"Record or review payments","url":"admin_payments.php","icon":"fa-solid fa-credit-card","keywords":"payment receipt money fees"},{"label":"Issue a bonafide certificate","url":"admin_bonafide.php","icon":"fa-solid fa-file-signature","keywords":"certificate letter"},{"label":"Export applications to PDF","url":"admin_applications.php","icon":"fa-solid fa-file-pdf","keywords":"export download report"},{"label":"Send an email campaign","url":"admin_campaign.php","icon":"fa-solid fa-bullhorn","keywords":"email announcement newsletter broadcast"},{"label":"Send newsletter","url":"admin_newsletter.php","icon":"fa-solid fa-envelopes-bulk","keywords":"email subscribers"},{"label":"Switch light / dark mode","url":"#","run":"theme","icon":"fa-solid fa-circle-half-stroke","keywords":"theme night dark light"},{"label":"Visit public website","url":"../index.php","icon":"fa-solid fa-globe","keywords":"site home"}]'>
          <kbd class="zx-search__kbd" aria-hidden="true">Ctrl K</kbd>
        </form>
      <?php endif; ?>
      <button type="button" class="zx-round zx-round--search" data-zax-search aria-controls="zaSearch" aria-expanded="false" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
      <a class="zx-round zx-round--settings" href="admin_settings.php" title="Settings" aria-label="Settings"><i class="fa-solid fa-gear"></i></a>

      <div class="za-drop zax-drop">
        <button type="button" class="zx-round" data-drop aria-label="Notifications<?= $notif ? ' (' . $notif . ' new)' : '' ?>">
          <i class="fa-regular fa-bell"></i>
          <?php if ($notif > 0): ?><span class="zx-badge"><?= $notif ?></span><?php endif; ?>
        </button>
        <div class="za-drop-menu">
          <div class="za-drop-head">Notifications <span class="hint muted"><?= $notif ?> new</span></div>
          <?php foreach ($latestReplies as $lr): $lrName = trim(($lr['first_name'] ?? '') . ' ' . ($lr['last_name'] ?? '')) ?: 'A student'; ?>
          <a class="za-drop-item" href="view_replies.php?message_id=<?= (int) $lr['message_id'] ?>">
            <span class="ico" style="background:var(--green-100);color:var(--green-600)"><i class="fa-solid fa-reply"></i></span>
            <div><b><?= e($lrName) ?> replied</b><br><?= e(mb_strimwidth(preg_replace('/\s+/', ' ', (string) $lr['content']), 0, 60, '…')) ?> · <?= e(time_ago($lr['created_at'])) ?></div>
          </a>
          <?php endforeach; ?>
          <?php if ($counts['replies'] > count($latestReplies)): ?>
          <a class="za-drop-item" href="Admin_send_massages.php">
            <span class="ico" style="background:var(--green-100);color:var(--green-600)"><i class="fa-solid fa-comments"></i></span>
            <div><b><?= (int) $counts['replies'] ?> new student replies</b><br>Open the team inbox</div>
          </a>
          <?php endif; ?>
          <?php foreach ($latestApps as $la): $laName = trim($la['first_name'] . ' ' . $la['last_name']) ?: 'A student'; ?>
          <a class="za-drop-item" href="admin_view_application.php?id=<?= (int) $la['id'] ?>">
            <span class="ico" style="background:var(--green-100);color:var(--green-600)"><i class="fa-solid fa-file-signature"></i></span>
            <div><b>New application · <?= e($laName) ?></b><br><?= e(trim(($la['course_name'] ?: 'Application') . ($la['admission_country'] ? ' · ' . ucfirst((string) $la['admission_country']) : ''))) ?> · submitted <?= e(time_ago($la['submitted_at'])) ?></div>
          </a>
          <?php endforeach; ?>
          <?php if ($counts['apps'] > count($latestApps)): ?>
          <a class="za-drop-item" href="save_scholarship.php">
            <span class="ico" style="background:var(--green-100);color:var(--green-600)"><i class="fa-solid fa-inbox"></i></span>
            <div><b><?= (int) $counts['apps'] ?> applications not opened yet</b><br>Open Applications to review them</div>
          </a>
          <?php endif; ?>
          <?php if ($counts['pending'] > 0): ?>
          <a class="za-drop-item" href="admin_testimonials.php">
            <span class="ico" style="background:var(--amber-100);color:var(--amber-600)"><i class="fa-solid fa-comment-dots"></i></span>
            <div><b><?= $counts['pending'] ?> testimonial<?= $counts['pending'] === 1 ? '' : 's' ?> awaiting review</b><br>Approve to publish on the portal</div>
          </a>
          <?php endif; ?>
          <?php if ($counts['inbox'] > 0): ?>
          <a class="za-drop-item" href="admin_messages.php">
            <span class="ico" style="background:var(--green-100);color:var(--green-600)"><i class="fa-solid fa-envelope"></i></span>
            <div><b><?= $counts['inbox'] ?> new contact message<?= $counts['inbox'] === 1 ? '' : 's' ?></b><br>Not opened yet · open the Contact inbox</div>
          </a>
          <?php endif; ?>
          <?php if ($notif === 0): ?>
          <div class="za-drop-item"><span class="ico" style="background:var(--ink-100);color:var(--ink-400)"><i class="fa-regular fa-circle-check"></i></span>
            <div><b>All clear</b><br>Nothing needs your attention right now.</div></div>
          <?php endif; ?>
        </div>
      </div>

      <a class="zx-new" href="admin_add_scholarship.php"><i class="fa-solid fa-plus"></i><span>New</span></a>

      <div class="za-drop zax-drop zx-me">
        <button type="button" class="zx-me__btn" data-drop aria-haspopup="true">
          <?= za_avatar($photo, 'Zebra Admin') ?>
          <span class="zx-me__txt"><small><?= e($hello) ?></small><b>Administrator</b></span>
          <i class="fa-solid fa-chevron-down zx-me__caret" aria-hidden="true"></i>
        </button>
        <div class="za-drop-menu" style="min-width:250px">
          <div class="za-drop-head" style="display:block">Signed in as<br><span class="muted" style="font-weight:500"><?= e($email) ?></span></div>
          <a class="za-drop-item" href="admin_dashboard.php">
            <span class="ico" style="background:var(--green-100);color:var(--green-600)"><i class="fa-solid fa-gauge-high"></i></span>
            <div><b>Dashboard</b></div>
          </a>
          <a class="za-drop-item" href="admin_settings.php">
            <span class="ico" style="background:var(--ink-100);color:var(--ink-500)"><i class="fa-solid fa-gear"></i></span>
            <div><b>Settings</b></div>
          </a>
          <a class="za-drop-item" href="../index.php">
            <span class="ico" style="background:var(--ink-100);color:var(--ink-500)"><i class="fa-solid fa-globe"></i></span>
            <div><b>Visit website</b></div>
          </a>
          <a class="za-drop-item" href="?logout=1">
            <span class="ico" style="background:var(--red-100);color:var(--red-600)"><i class="fa-solid fa-arrow-right-from-bracket"></i></span>
            <div><b>Sign out</b></div>
          </a>
        </div>
      </div>
    </div>
  </header>

  <div class="zx-body">
    <!-- ================= Labelled rail ================= -->
    <aside class="zx-rail" aria-label="Console navigation">
      <div class="zx-rail__card zx-rail__theme" role="group" aria-label="Colour theme">
        <a class="zx-rail__brand" href="admin_dashboard.php" aria-label="Zebra Console home"><img src="../assets/img/logo-green.png" alt="Zebra Foundation"></a>
        <button type="button" data-za-theme-set="light" aria-label="Light mode" title="Light mode"><i class="fa-regular fa-sun"></i></button>
        <button type="button" data-za-theme-set="dark" aria-label="Night mode" title="Night mode"><i class="fa-regular fa-moon"></i></button>
        <button type="button" class="zx-rail__close" data-zax-close aria-label="Close menu" title="Close menu"><i class="fa-solid fa-xmark"></i></button>
      </div>

      <nav class="zx-rail__card zx-rail__nav">
        <?php $gi = 0; foreach ($nav as $label => $items): ?>
          <?php if ($gi++ > 0): ?><span class="zx-rail__sep" aria-hidden="true"></span><?php endif; ?>
          <span class="zx-rail__label"><?= e($label) ?></span>
          <?php foreach ($items as [$href, $icon, $text, $key, $count]): $on = $key === $active; ?>
            <a href="<?= e($href) ?>" class="<?= $on ? 'is-on' : '' ?>" data-tip="<?= e($text) ?>"<?= $on ? ' aria-current="page"' : '' ?>>
              <i class="<?= e($icon) ?>" aria-hidden="true"></i><span class="zx-rail__text"><?= e($text) ?></span>
              <?php if ($count > 0): ?><span class="zx-badge"><?= (int) $count ?></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        <?php endforeach; ?>
        <span class="zx-rail__sep" aria-hidden="true"></span>
        <a href="?logout=1" class="zx-rail__out" data-tip="Sign out"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span class="zx-rail__text">Sign out</span></a>
      </nav>
    </aside>

    <main class="za-content zx-main" id="main" aria-label="<?= e($title) ?>">
<?php
}

function za_shell_end(): void
{
    ?>
    </main><!-- /.za-content -->
  </div><!-- /.zx-body -->
</div><!-- /.za-app -->
<script src="<?= e(za_asset('assets/js/zadmin.js')) ?>"></script>
<script src="<?= e(za_asset('assets/js/zmotion.js')) ?>"></script>
<script src="<?= e(za_asset('assets/js/zsearch.js')) ?>"></script>
</body>
</html>
<?php
}

/* ----------------------------------------------------------- Components */

function za_avatar(?string $photo, string $name, string $size = ''): string
{
    $cls = trim('za-avatar ' . $size);
    $url = photo_url($photo);
    if ($url !== '') {
        return '<img class="' . $cls . '" src="' . e($url) . '" alt="' . e($name) . '">';
    }
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $ini = initials($parts[0] ?? '', $parts[1] ?? '');
    return '<span class="' . $cls . '">' . e($ini) . '</span>';
}

function za_badge(string $text, string $tone = '', bool $dot = false): string
{
    return '<span class="za-badge ' . e($tone) . '">' . ($dot ? '<span class="dot"></span>' : '') . e($text) . '</span>';
}

function za_stat(string $label, string $value, string $icon, string $tone = '', string $note = '', string $href = ''): string
{
    $inner = '<div class="za-stat-top"><span class="za-stat-label">' . e($label) . '</span>'
           . '<span class="za-stat-ico"><i class="' . e($icon) . '"></i></span></div>'
           . '<div class="za-stat-value">' . e($value) . '</div>'
           . ($note !== '' ? '<div class="za-stat-note">' . $note . '</div>' : '');
    $core = $href !== ''
        ? '<a href="' . e($href) . '">' . $inner . '</a>'
        : '<div>' . $inner . '</div>';
    return '<div class="za-stat ' . e($tone) . '">' . $core . '</div>';
}

function za_alert(string $type, string $message): string
{
    $icons = ['success' => 'fa-circle-check', 'error' => 'fa-circle-exclamation',
              'info' => 'fa-circle-info', 'warning' => 'fa-triangle-exclamation'];
    $icon = $icons[$type] ?? $icons['info'];
    return '<div class="za-alert ' . e($type) . '"><i class="fa-solid ' . $icon . '"></i><div>' . e($message) . '</div></div>';
}

/** Flash messages render as floating toasts. */
function za_flashes(): string
{
    $flashes = flash_pull();
    if (!$flashes) {
        return '';
    }
    $icons = ['success' => 'fa-circle-check', 'error' => 'fa-circle-exclamation',
              'info' => 'fa-circle-info', 'warning' => 'fa-triangle-exclamation'];
    $out = '<div class="za-toasts">';
    foreach ($flashes as $f) {
        $icon = $icons[$f['type']] ?? $icons['info'];
        $out .= '<div class="za-toast ' . e($f['type']) . '" data-auto role="status">'
              . '<i class="fa-solid ' . $icon . '"></i><div>' . e($f['message']) . '</div></div>';
    }
    return $out . '</div>';
}

function za_empty(string $icon, string $title, string $text = ''): string
{
    return '<div class="za-empty"><div class="eico"><i class="' . e($icon) . '"></i></div>'
         . '<b>' . e($title) . '</b><p>' . e($text) . '</p></div>';
}

function za_stars(int $rating): string
{
    $out = '<span class="za-stars" aria-label="' . $rating . ' out of 5 stars">';
    for ($i = 1; $i <= 5; $i++) {
        $out .= $i <= $rating ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>';
    }
    return $out . '</span>';
}

/**
 * Hidden confirm modal that submits a POST form.
 * Open with: <button data-modal-open="#{$id}" data-modal-value="{rowId}" data-modal-label="{rowName}">
 */
function za_confirm_modal(string $id, string $title, string $body, string $fieldName, string $submitLabel = 'Delete'): string
{
    return '<div class="za-modal-veil" id="' . e($id) . '">'
         . '<div class="za-modal" role="dialog" aria-modal="true" aria-labelledby="' . e($id) . '-t">'
         . '<div class="za-modal-head"><h3 id="' . e($id) . '-t">' . e($title) . '</h3></div>'
         . '<div class="za-modal-body">' . e($body) . ' <b data-modal-name style="color:var(--ink-900)"></b></div>'
         . '<form method="POST" class="za-modal-foot">'
         . csrf_field()
         . '<input type="hidden" name="' . e($fieldName) . '" value="" data-modal-input>'
         . '<button type="button" class="za-btn za-btn-ghost" data-modal-close>Cancel</button>'
         . '<button type="submit" class="za-btn za-btn-solid-danger">' . e($submitLabel) . '</button>'
         . '</form></div></div>';
}

/** Small month-view calendar. $eventDays = [day => tooltip] for current month. */
function za_mini_cal(array $eventDays = []): string
{
    $today = (int) date('j');
    $month = (int) date('n');
    $year  = (int) date('Y');
    $days  = (int) date('t');
    $startDow = (int) date('N', mktime(0, 0, 0, $month, 1, $year));

    $out = '<table class="mini-cal"><thead><tr>';
    foreach (['Mo','Tu','We','Th','Fr','Sa','Su'] as $d) $out .= '<th>' . $d . '</th>';
    $out .= '</tr></thead><tbody><tr>';
    $cell = 1;
    for ($i = 1; $i < $startDow; $i++, $cell++) $out .= '<td class="dim"></td>';
    for ($day = 1; $day <= $days; $day++, $cell++) {
        $cls = [];
        if ($day === $today) $cls[] = 'today';
        if (isset($eventDays[$day])) $cls[] = 'evt';
        $t = isset($eventDays[$day]) ? ' title="' . e($eventDays[$day]) . '"' : '';
        $out .= '<td class="' . implode(' ', $cls) . '"' . $t . '>' . $day . '</td>';
        if ($cell % 7 === 0 && $day < $days) $out .= '</tr><tr>';
    }
    while ($cell % 7 !== 1) { $out .= '<td class="dim"></td>'; $cell++; }
    return $out . '</tr></tbody></table>';
}

/**
 * Table toolbar: search + optional export button + record count.
 * Place inside a [data-table] card, before .za-table-wrap.
 */
function za_table_tools(string $exportName = '', string $placeholder = 'Filter rows…'): string
{
    $out = '<div class="za-table-tools">'
         . '<div class="tsearch"><i class="fa-solid fa-magnifying-glass"></i>'
         . '<input type="search" placeholder="' . e($placeholder) . '" data-table-search></div>'
         . '<div class="right"><span class="za-count-chip"></span>';
    if ($exportName !== '') {
        $out .= '<button type="button" class="za-btn za-btn-ghost za-btn-sm" data-table-export="' . e($exportName) . '">'
              . '<i class="fa-solid fa-file-arrow-down"></i> Export CSV</button>';
    }
    return $out . '</div></div>';
}

/** Pagination footer for [data-table] cards. */
function za_pager(): string
{
    return '<div class="za-pager"><span class="info"></span><span class="pages"></span></div>';
}
