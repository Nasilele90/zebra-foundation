<?php
/**
 * ZFMS component library — Student Portal edition.
 * Every student-facing page renders through these so the whole portal
 * stays on one design system (assets/css/zstudent.css).
 *
 * Layouts:    zfms_head() · zfms_shell_start() · zfms_shell_end()
 *             zfms_auth_start() · zfms_auth_end()
 * Components: ui_avatar · ui_badge · ui_stat · ui_alert · ui_flashes
 *             ui_empty · ui_stars · ui_confirm_modal · ui_mini_cal
 *             ui_progress · ui_tile
 */

require_once __DIR__ . '/helpers.php';

/* ---------------------------------------------------------------- <head> */

/**
 * $meta (all optional):
 *   description  page summary for search results / link previews
 *   robots       defaults to "noindex, nofollow" (private portal)
 *   image        link-preview image (absolute or relative to /zebra)
 *   auth         true = green sign-in theme (loads assets/css/zauth.css)
 */
function zfms_head(string $title, bool $charts = false, array $meta = []): void
{
    $auth   = !empty($meta['auth']);
    $desc   = $meta['description'] ?? 'Zebra Foundation Student Portal: track scholarship applications, admission letters, visas, payments and travel plans in one secure place.';
    $robots = $meta['robots'] ?? 'noindex, nofollow';
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $self   = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    $url    = $scheme . '://' . $host . $self;
    $base   = $scheme . '://' . $host . rtrim(dirname($self), '/\\') . '/';
    $img    = $meta['image'] ?? '../assets/img/logo-green.png';
    if (!preg_match('#^https?://#', $img)) {
        $img = $base . ltrim($img, '/');
        while (preg_match('#/[^/]+/\.\./#', $img)) $img = preg_replace('#/[^/]+/\.\./#', '/', $img, 1);
    }
    $full   = $title . ' · Zebra Foundation Student Portal';
    $theme  = '#1C5C36';
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<script>(function(){try{var t=localStorage.getItem('sp-theme');if(t!=='dark'&&t!=='light'){t=(window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches)?'dark':'light';}document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<title><?= e($full) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="robots" content="<?= e($robots) ?>">
<meta name="author" content="Zebra Foundation">
<meta name="application-name" content="Zebra Foundation Student Portal">
<meta name="theme-color" content="<?= $theme ?>">
<meta name="color-scheme" content="light dark">
<meta name="format-detection" content="telephone=no">
<meta name="referrer" content="strict-origin-when-cross-origin">
<link rel="canonical" href="<?= e($url) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Zebra Foundation">
<meta property="og:title" content="<?= e($full) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($url) ?>">
<meta property="og:image" content="<?= e($img) ?>">
<meta property="og:locale" content="en_GB">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($full) ?>">
<meta name="twitter:description" content="<?= e($desc) ?>">
<meta name="twitter:image" content="<?= e($img) ?>">
<link rel="icon" type="image/png" sizes="32x32" href="../assets/brand/favicon-32.png">
<link rel="apple-touch-icon" href="../assets/brand/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="assets/css/zstudent.css?v=<?= @filemtime(__DIR__ . '/../assets/css/zstudent.css') ?: time() ?>">
<?php if (!$auth): ?><link rel="stylesheet" href="assets/css/zportal.css?v=<?= @filemtime(__DIR__ . '/../assets/css/zportal.css') ?: time() ?>">
<link rel="stylesheet" href="assets/css/zshell.css?v=<?= @filemtime(__DIR__ . '/../assets/css/zshell.css') ?: time() ?>">
<link rel="stylesheet" href="assets/css/zmotion.css?v=<?= @filemtime(__DIR__ . '/../assets/css/zmotion.css') ?: time() ?>">
<link rel="stylesheet" href="assets/css/zsearch.css?v=<?= @filemtime(__DIR__ . '/../assets/css/zsearch.css') ?: time() ?>">
<script>/* motion layer switch (assets/css/zmotion.css) */(function(d){try{if(matchMedia('(prefers-reduced-motion: reduce)').matches)return;d.classList.add('zm');try{if(!sessionStorage.getItem('zm-shell')){d.classList.add('zm-first');sessionStorage.setItem('zm-shell','1');}}catch(e){}var go=function(){d.classList.add('zm-go');};addEventListener('pagereveal',function(e){if(e.viewTransition){d.classList.add('zm-vt');go();}});addEventListener('load',function(){setTimeout(go,120);});setTimeout(go,4200);}catch(e){d.classList.add('zm-go');}})(document.documentElement);</script>
<?php endif; ?>
<?php if ($auth): ?><link rel="stylesheet" href="assets/css/zauth.css?v=<?= @filemtime(__DIR__ . '/../assets/css/zauth.css') ?: time() ?>">
<?php endif; ?>
<?php if ($charts): ?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><?php endif; ?>
<style>
  /* Inline and self-contained (not zstudent.css) so it paints correctly on
     the very first frame, before fonts/CSS/JS have finished loading. */
  #sp-preloader{position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;background:#F3F6F1;transition:opacity .5s cubic-bezier(.32,.72,0,1),visibility .5s}
  :root[data-theme="dark"] #sp-preloader{background:#0A140E}
  #sp-preloader.sp-preloader-hide{opacity:0;visibility:hidden;pointer-events:none}
  .sp-preloader-mark{position:relative;width:64px;height:64px;display:flex;align-items:center;justify-content:center}
  .sp-preloader-mark::before{content:'';position:absolute;inset:0;border-radius:50%;border:3px solid rgba(81,190,120,.18);border-top-color:#2E8B50;animation:sp-preloader-spin .85s linear infinite}
  :root[data-theme="dark"] .sp-preloader-mark::before{border-color:rgba(81,190,120,.2);border-top-color:#51BE78}
  .sp-preloader-mark img{width:40px;height:40px;object-fit:contain;animation:sp-preloader-pulse 1.6s ease-in-out infinite}
  @keyframes sp-preloader-spin{to{transform:rotate(360deg)}}
  @keyframes sp-preloader-pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.08)}}
<?php if ($auth): ?>
  #sp-preloader{background:#F5F8F5}
  :root[data-theme="dark"] #sp-preloader{background:#08130D}
  .sp-preloader-mark::before,:root[data-theme="dark"] .sp-preloader-mark::before{border-color:rgba(81,190,120,.18);border-top-color:#51BE78}
<?php endif; ?>
</style>
</head>
<body<?= $auth ? ' class="zf-auth"' : '' ?>>
<div id="sp-preloader" role="status" aria-label="Loading">
  <div class="sp-preloader-mark"><img src="../assets/img/logo-green.png" alt=""></div>
</div>
<script>
(function () {
  var el = document.getElementById('sp-preloader');
  if (!el) return;
  var hidden = false;
  function hide() {
    if (hidden) return;
    hidden = true;
    el.classList.add('sp-preloader-hide');
    setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 550);
  }
  if (document.readyState === 'complete') { hide(); } else { window.addEventListener('load', hide); }
  setTimeout(hide, 4000); // never trap the UI if a resource stalls
})();
</script>
<?php
}

/* ------------------------------------------------------------ App shell */

function zfms_student_nav(): array
{
    return [
        'My journey' => [
            ['student.php',                'fa-solid fa-house',           'Dashboard',    'dashboard'],
            ['student_scholarship.php',    'fa-solid fa-award',           'Scholarships', 'scholarships'],
            ['applications_sholarship.php','fa-solid fa-file-signature',  'Apply',        'apply'],
            ['student_application_status.php','fa-solid fa-clipboard-check','My applications','appstatus'],
            ['student_payments.php',       'fa-solid fa-credit-card',     'Payments',     'payments'],
            ['student_bonafide.php',       'fa-solid fa-file-signature',  'Certificates', 'bonafide'],
        ],
        'Community' => [
            ['student_send_massages.php',  'fa-solid fa-envelope',        'Messages',     'messages'],
            ['student_Testemonials.php',   'fa-solid fa-comment-dots',    'Stories',      'testimonials'],
            ['contact.php',                'fa-solid fa-headset',         'Support',      'contact'],
        ],
        'Account' => [
            ['student_settings.php',       'fa-solid fa-gear',            'Settings',     'settings'],
        ],
    ];
}

/** New messages + new team replies for the signed-in student (sidebar + topbar bell). */
function zfms_student_unread(): int
{
    global $conn;
    if (!isset($_SESSION['user_id']) || !($conn instanceof mysqli)) {
        return 0;
    }
    require_once __DIR__ . '/messaging.php';
    return zfms_msg_student_unread($conn, (int) $_SESSION['user_id']);
}

/** Up to $limit conversations with something new in them, for the header bell. */
function zfms_student_bell_items(int $limit = 5): array
{
    global $conn;
    if (!isset($_SESSION['user_id']) || !($conn instanceof mysqli)) {
        return [];
    }
    require_once __DIR__ . '/messaging.php';
    $new = array_filter(zfms_msg_student_threads($conn, (int) $_SESSION['user_id'], 30), fn ($t) => $t['is_new']);
    return array_slice($new, 0, $limit, true);
}

/**
 * Open the student app shell (sidebar + topbar + content).
 *
 * $area   kept for backwards compatibility; the student shell is used always.
 *         (Admin pages render through includes/admin_ui.php.)
 * $active nav key, e.g. 'dashboard'
 * $opts   ['title' => crumb, 'who' => name, 'sub' => small line,
 *          'photo' => avatar path, 'search' => css selector for live filter]
 */
function zfms_shell_start(string $area, string $active, array $opts = []): void
{
    $nav     = zfms_student_nav();
    $logout  = '?logout=student';
    $who     = $opts['who']   ?? 'Student';
    $sub     = $opts['sub']   ?? '';
    $title   = $opts['title'] ?? 'Dashboard';
    $photo   = $opts['photo'] ?? '';
    $search  = $opts['search'] ?? '';
    $unread  = zfms_student_unread();
    $bell    = $unread > 0 ? zfms_student_bell_items() : [];
    $mailTo  = 'student_send_massages.php';
    $helpTo  = 'contact.php';
    $hour    = (int) date('G');
    $hello   = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $tabs    = [
        ['student.php',                    'Overview',     ['dashboard']],
        ['student_application_status.php', 'Applications', ['appstatus', 'apply']],
        ['student_send_massages.php',      'Messages',     ['messages']],
    ];
    ?>
<div class="sp zx">
  <div class="sp-veil zx-veil" data-nav-toggle></div>

  <!-- ================= Floating header ================= -->
  <header class="zx-head">
    <button type="button" class="zx-burger" data-nav-toggle aria-label="Open menu"><i class="fa-solid fa-bars"></i></button>

    <a class="zx-brand" href="student.php" aria-label="Zebra Foundation student portal home">
      <span class="zx-brand__logo"><img src="../assets/img/logo-green.png" alt=""></span>
      <span class="zx-brand__txt"><b>Zebra Foundation</b><small>Student portal</small></span>
    </a>

    <nav class="zx-tabs" aria-label="Sections">
      <?php foreach ($tabs as [$href, $label, $keys]): $on = in_array($active, $keys, true); ?>
        <a href="<?= e($href) ?>" class="<?= $on ? 'is-on' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= e($label) ?><?php if ($label === 'Messages' && $unread > 0): ?><span class="zx-tabs__n"><?= $unread ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="zx-head__right">
      <form class="zx-search" id="spSearch" action="student_scholarship.php" method="get" role="search">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="search" name="q" placeholder="Search scholarships, applications, messages…"
               aria-label="Search the portal" autocomplete="off" data-zsearch-endpoint="ajax_student_search.php" data-zsearch-key="student" data-zsearch-actions='[{"label":"Apply for a scholarship","url":"applications_sholarship.php","icon":"fa-solid fa-file-signature","keywords":"apply application new"},{"label":"Browse scholarships","url":"student_scholarship.php","icon":"fa-solid fa-award","keywords":"find search study abroad"},{"label":"Track my applications","url":"student_application_status.php","icon":"fa-solid fa-clipboard-check","keywords":"status progress"},{"label":"Messages from the team","url":"student_send_massages.php","icon":"fa-solid fa-envelope","keywords":"inbox chat reply"},{"label":"Edit my profile","url":"student_settings.php","icon":"fa-solid fa-user-pen","keywords":"settings photo password account"},{"label":"My payments","url":"student_payments.php","icon":"fa-solid fa-credit-card","keywords":"fees receipt"},{"label":"Download my certificate","url":"student_bonafide.php","icon":"fa-solid fa-file-signature","keywords":"bonafide letter"},{"label":"Contact support","url":"contact.php","icon":"fa-solid fa-headset","keywords":"help question"},{"label":"Switch light / dark mode","url":"#","run":"theme","icon":"fa-solid fa-circle-half-stroke","keywords":"theme night dark light"}]'<?= $search ? ' data-filter="' . e($search) . '"' : '' ?>>
        <kbd class="zx-search__kbd" aria-hidden="true">Ctrl K</kbd>
      </form>
      <button type="button" class="zx-round zx-round--search" data-search-toggle aria-controls="spSearch" aria-expanded="false" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
      <a class="zx-round zx-round--settings" href="student_settings.php" title="Settings" aria-label="Settings"><i class="fa-solid fa-gear"></i></a>
      <div class="sp-bell" data-menu>
        <button type="button" class="zx-round" data-menu-toggle aria-haspopup="menu" aria-expanded="false" aria-controls="spBellMenu"
                title="Notifications" aria-label="Notifications<?= $unread > 0 ? ' (' . $unread . ' new)' : '' ?>">
          <i class="fa-regular fa-bell"></i>
          <?php if ($unread > 0): ?><span class="zx-badge"><?= $unread ?></span><?php endif; ?>
        </button>
        <div class="sp-menu sp-bell__menu" id="spBellMenu" role="menu" hidden>
          <div class="sp-bell__head"><b>Notifications</b><span><?= $unread > 0 ? $unread . ' new' : 'All caught up' ?></span></div>
          <?php if ($bell): foreach ($bell as $t): ?>
            <a role="menuitem" class="sp-bell__item" href="<?= e($mailTo) ?>#msg<?= (int) $t['id'] ?>">
              <span class="sp-bell__ico"><i class="fa-solid fa-envelope"></i></span>
              <span class="sp-bell__txt">
                <b><?= $t['last_from'] === 'admin' ? 'Zebra Foundation' : 'Your conversation' ?><?= (int) $t['new_count'] > 1 ? ' · ' . (int) $t['new_count'] . ' new' : '' ?></b>
                <small><?= e(mb_strimwidth(preg_replace('/\s+/', ' ', (string) $t['last_text']), 0, 70, '…')) ?></small>
                <em><?= e(time_ago($t['last_at'])) ?></em>
              </span>
            </a>
          <?php endforeach; else: ?>
            <div class="sp-bell__empty"><i class="fa-regular fa-circle-check"></i> No new messages</div>
          <?php endif; ?>
          <div class="sp-menu__sep" role="separator"></div>
          <a role="menuitem" href="<?= e($mailTo) ?>"><i class="fa-solid fa-inbox"></i> Open inbox</a>
        </div>
      </div>
      <a class="zx-new" href="applications_sholarship.php"><i class="fa-solid fa-plus"></i><span>Apply</span></a>

      <div class="sp-top-me zx-me" data-menu>
        <button type="button" class="zx-me__btn" data-menu-toggle aria-haspopup="menu" aria-expanded="false" aria-controls="spMeMenu">
          <?= ui_avatar($photo, $who) ?>
          <span class="zx-me__txt"><small><?= e($hello) ?></small><b><?= e($who) ?></b></span>
          <i class="fa-solid fa-chevron-down zx-me__caret" aria-hidden="true"></i>
        </button>
        <div class="sp-menu" id="spMeMenu" role="menu" hidden>
          <div class="sp-menu__head">
            <?= ui_avatar($photo, $who) ?>
            <div class="sp-menu__who"><b><?= e($who) ?></b><span><?= e($sub) ?></span></div>
          </div>
          <a role="menuitem" href="student.php"><i class="fa-solid fa-house"></i> Dashboard</a>
          <a role="menuitem" href="student_settings.php"><i class="fa-solid fa-user-pen"></i> My profile &amp; settings</a>
          <a role="menuitem" href="student_application_status.php"><i class="fa-solid fa-clipboard-check"></i> My applications</a>
          <a role="menuitem" href="<?= e($mailTo) ?>"><i class="fa-solid fa-envelope"></i> Messages<?php if ($unread > 0): ?><span class="sp-menu__count"><?= $unread ?></span><?php endif; ?></a>
          <a role="menuitem" href="student_payments.php"><i class="fa-solid fa-credit-card"></i> Payments</a>
          <div class="sp-menu__sep" role="separator"></div>
          <a role="menuitem" href="<?= e($helpTo) ?>"><i class="fa-solid fa-headset"></i> Help &amp; support</a>
          <a role="menuitem" href="../index.php"><i class="fa-solid fa-globe"></i> Visit website</a>
          <div class="sp-menu__sep" role="separator"></div>
          <a role="menuitem" class="sp-menu__out" href="<?= e($logout) ?>"><i class="fa-solid fa-arrow-right-from-bracket"></i> Sign out</a>
        </div>
      </div>
    </div>
  </header>

  <div class="zx-body">
    <!-- ================= Icon rail ================= -->
    <aside class="zx-rail" aria-label="Portal navigation">
      <div class="zx-rail__card zx-rail__theme" role="group" aria-label="Colour theme">
        <a class="zx-rail__brand" href="student.php" aria-label="Zebra Foundation student portal home"><img src="../assets/img/logo-green.png" alt="Zebra Foundation"></a>
        <button type="button" data-theme-set="light" aria-label="Light mode" title="Light mode"><i class="fa-regular fa-sun"></i></button>
        <button type="button" data-theme-set="dark" aria-label="Night mode" title="Night mode"><i class="fa-regular fa-moon"></i></button>
        <button type="button" class="zx-rail__close" data-nav-toggle aria-label="Close menu" title="Close menu"><i class="fa-solid fa-xmark"></i></button>
      </div>

      <nav class="zx-rail__card zx-rail__nav">
        <?php $gi = 0; foreach ($nav as $label => $items): ?>
          <?php if ($gi++ > 0): ?><span class="zx-rail__sep" aria-hidden="true"></span><?php endif; ?>
          <span class="zx-rail__label"><?= e($label) ?></span>
          <?php foreach ($items as [$href, $icon, $text, $key]): $on = $key === $active; ?>
            <a href="<?= e($href) ?>" class="<?= $on ? 'is-on' : '' ?>" data-tip="<?= e($text) ?>"<?= $on ? ' aria-current="page"' : '' ?>>
              <i class="<?= e($icon) ?>" aria-hidden="true"></i><span class="zx-rail__text"><?= e($text) ?></span>
              <?php if ($key === 'messages' && $unread > 0): ?><span class="zx-badge"><?= $unread ?></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        <?php endforeach; ?>
        <span class="zx-rail__sep" aria-hidden="true"></span>
        <a href="<?= e($logout) ?>" class="zx-rail__out" data-tip="Sign out"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span class="zx-rail__text">Sign out</span></a>
      </nav>
    </aside>

    <main class="zx-main sp-content" id="main" aria-label="<?= e($title) ?>">
<?php
}

function zfms_shell_end(): void
{
    ?>
    </main>
  </div><!-- /.zx-body -->
</div><!-- /.sp -->
<script src="assets/js/zstudent.js?v=<?= @filemtime(__DIR__ . '/../assets/js/zstudent.js') ?: time() ?>"></script>
<script src="assets/js/zmotion.js?v=<?= @filemtime(__DIR__ . '/../assets/js/zmotion.js') ?: time() ?>"></script>
<script src="assets/js/zsearch.js?v=<?= @filemtime(__DIR__ . '/../assets/js/zsearch.js') ?: time() ?>"></script>
</body>
</html>
<?php
}

/* ------------------------------------------------------------ Auth shell */

/**
 * Full-screen auth scene: education photo + gradient overlay, brand story
 * on the left, glass card on the right.
 *
 * $opts ['bg' => image path, 'wide' => bool (wider card, e.g. registration)]
 */
function zfms_auth_start(string $headline, string $copy = '', array $opts = []): void
{
    $bg      = $opts['bg']   ?? '../assets/images/review/impact/impact-a.jpg';
    $wide    = !empty($opts['wide']);
    $label   = $opts['label']   ?? 'Student portal';
    $eyebrow = $opts['eyebrow'] ?? 'Applications open for ' . (date('Y') + 1);
    $points  = $opts['points']  ?? [
        ['fa-award',           'Curated scholarships',        'For students across Africa and Asia'],
        ['fa-passport',        'Admission & visa support',    'Guidance at every step, in one place'],
        ['fa-plane-departure', 'Travel arranged',             'Flights booked for your first day on campus'],
    ];
    $stats   = $opts['stats']  ?? true;
    $secure  = $opts['secure'] ?? 'Secure, encrypted sign-in';
    $GLOBALS['zfa_secure'] = $secure;
    ?>
<a class="zfa-skip" href="#zfa-main">Skip to form</a>
<div class="zfa">
  <aside class="zfa-story" aria-label="About Zebra Foundation">
    <div class="zfa-photo" style="background-image:url('<?= e($bg) ?>')" aria-hidden="true"></div>

    <a class="zfa-brand" href="../index.php" aria-label="Zebra Foundation home">
      <img src="../assets/img/logo-green.png" alt="" width="436" height="278">
      <span><b>Zebra Foundation</b><small><?= e($label) ?></small></span>
    </a>

    <div class="zfa-story__body">
      <span class="zfa-eyebrow"><i class="fa-solid fa-circle" aria-hidden="true"></i> <?= e($eyebrow) ?></span>
      <h1><?= e($headline) ?></h1>
      <?php if ($copy !== ''): ?><p class="zfa-copy"><?= e($copy) ?></p><?php endif; ?>
      <ul class="zfa-points">
        <?php foreach ($points as [$ico, $title, $text]): ?>
        <li><i class="fa-solid <?= e($ico) ?>" aria-hidden="true"></i><span><b><?= e($title) ?></b><?= e($text) ?></span></li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div class="zfa-story__foot">
      <?php if ($stats): ?>
      <dl class="zfa-stats">
        <div><dt>Scholarships awarded</dt><dd>500+</dd></div>
        <div><dt>Students supported</dt><dd>1,200+</dd></div>
        <div><dt>University partners</dt><dd>50+</dd></div>
      </dl>
      <?php endif; ?>
      <p class="zfa-legal">© <?= date('Y') ?> Zebra Foundation · Founded in Zambia, 2021</p>
    </div>
  </aside>

  <main class="zfa-panel" id="zfa-main">
    <header class="zfa-top">
      <a class="zfa-brand zfa-brand--mobile" href="../index.php" aria-label="Zebra Foundation home">
        <img src="../assets/img/logo-green.png" alt="" width="436" height="278">
        <span><b>Zebra Foundation</b><small><?= e($label) ?></small></span>
      </a>
      <a class="zfa-back" href="../index.php" aria-label="Back to website"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <span>Back to website</span></a>
    </header>

    <div class="zfa-body">
      <div class="auth-card<?= $wide ? ' wide' : '' ?>">
<?php
}

function zfms_auth_end(): void
{
    ?>
      </div>
    </div>

    <footer class="zfa-foot">
      <span class="zfa-secure"><i class="fa-solid fa-lock" aria-hidden="true"></i> <?= e($GLOBALS['zfa_secure'] ?? 'Secure, encrypted sign-in') ?></span>
      <nav aria-label="Legal">
        <a href="../PrivacyPolicy.html">Privacy</a>
        <a href="../Terms_Service.html">Terms</a>
        <a href="../contact.php">Help</a>
      </nav>
    </footer>
  </main>
</div>
<script src="assets/js/zstudent.js?v=<?= @filemtime(__DIR__ . '/../assets/js/zstudent.js') ?: time() ?>"></script>
</body>
</html>
<?php
}

/* ------------------------------------------------------------ Components */

function ui_avatar(?string $photo, string $name, string $size = ''): string
{
    $cls = trim('avatar ' . $size);
    $url = photo_url($photo);
    if ($url !== '') {
        return '<img class="' . $cls . '" src="' . e($url) . '" alt="' . e($name) . '">';
    }
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $ini = initials($parts[0] ?? '', $parts[1] ?? '');
    return '<span class="' . $cls . '">' . e($ini) . '</span>';
}

function ui_badge(string $text, string $tone = 'ink', bool $dot = false): string
{
    return '<span class="badge badge-' . e($tone) . '">' . ($dot ? '<span class="dot"></span>' : '') . e($text) . '</span>';
}

function ui_alert(string $type, string $message, bool $auto = true): string
{
    $icons = ['success' => 'fa-circle-check', 'error' => 'fa-circle-exclamation',
              'info' => 'fa-circle-info', 'warning' => 'fa-triangle-exclamation'];
    $icon = $icons[$type] ?? $icons['info'];
    return '<div class="alert alert-' . e($type) . '"' . ($auto ? ' data-auto' : '') . '>'
         . '<i class="fa-solid ' . $icon . '"></i><div>' . e($message) . '</div></div>';
}

function ui_flashes(): string
{
    $out = '';
    foreach (flash_pull() as $f) {
        $out .= ui_alert($f['type'], $f['message']);
    }
    return $out;
}

/**
 * Stat card. Old tone names are mapped onto the portal palette so existing
 * calls keep working: '' royal · blue→sky · amber→gold · green→emerald · red.
 * Purely numeric values get an animated counter.
 */
function ui_stat(string $label, string $value, string $icon, string $tone = '', string $note = '', string $href = ''): string
{
    $map  = ['blue' => 'sky', 'amber' => 'gold', 'green' => 'emerald'];
    $tone = $map[$tone] ?? $tone;
    $val  = ctype_digit($value)
          ? '<span data-count="' . $value . '">' . $value . '</span>'
          : e($value);
    $inner = '<div class="stat-top"><span class="stat-ico"><i class="' . e($icon) . '"></i></span>'
           . '<span class="stat-label">' . e($label) . '</span></div>'
           . '<div class="stat-value">' . $val . '</div>'
           . ($note !== '' ? '<div class="stat-note">' . $note . '</div>' : '');
    return '<div class="stat ' . e($tone) . '">' . ($href ? '<a href="' . e($href) . '">' . $inner . '</a>' : '<div>' . $inner . '</div>') . '</div>';
}

/** Labelled progress bar. Tone: '' royal · 'emerald' · 'gold'. */
function ui_progress(string $label, int $pct, string $tone = ''): string
{
    $pct = max(0, min(100, $pct));
    return '<div class="progress ' . e($tone) . '">'
         . '<div class="p-top"><b>' . e($label) . '</b><span>' . $pct . '%</span></div>'
         . '<div class="p-bar"><span class="p-fill" data-pct="' . $pct . '"></span></div></div>';
}

/** Quick-action tile. Tone: '' royal · emerald · gold · sky · red. */
function ui_tile(string $href, string $icon, string $label, string $sub = '', string $tone = ''): string
{
    return '<a class="tile ' . e($tone) . '" href="' . e($href) . '">'
         . '<i class="' . e($icon) . '"></i>'
         . '<span>' . e($label) . ($sub !== '' ? '<small>' . e($sub) . '</small>' : '') . '</span></a>';
}

function ui_empty(string $icon, string $title, string $text = ''): string
{
    return '<div class="empty"><div class="empty-ico"><i class="' . e($icon) . '"></i></div>'
         . '<b>' . e($title) . '</b><p>' . e($text) . '</p></div>';
}

function ui_stars(int $rating): string
{
    $out = '<span class="stars" aria-label="' . $rating . ' out of 5 stars">';
    for ($i = 1; $i <= 5; $i++) {
        $out .= $i <= $rating ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>';
    }
    return $out . '</span>';
}

/**
 * Hidden confirm modal that submits a POST form (used for deletes).
 * Open with: <button data-modal-open="#{$id}" data-modal-value="{rowId}" data-modal-label="{rowName}">
 */
function ui_confirm_modal(string $id, string $title, string $body, string $fieldName, string $submitLabel = 'Delete'): string
{
    return '<div class="modal-veil" id="' . e($id) . '">'
         . '<div class="modal" role="dialog" aria-modal="true" aria-labelledby="' . e($id) . '-t">'
         . '<div class="modal-head"><h3 id="' . e($id) . '-t">' . e($title) . '</h3></div>'
         . '<div class="modal-body">' . e($body) . ' <b data-modal-name></b></div>'
         . '<form method="POST" class="modal-foot">'
         . csrf_field()
         . '<input type="hidden" name="' . e($fieldName) . '" value="" data-modal-input>'
         . '<button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>'
         . '<button type="submit" class="btn btn-danger">' . e($submitLabel) . '</button>'
         . '</form></div></div>';
}

/** Small month-view calendar. $eventDays = [day => tooltip] for current month. */
function ui_mini_cal(array $eventDays = []): string
{
    $today = (int) date('j');
    $month = (int) date('n');
    $year  = (int) date('Y');
    $days  = (int) date('t');
    $startDow = (int) date('N', mktime(0, 0, 0, $month, 1, $year)); // 1=Mon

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
