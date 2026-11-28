<?php
/**
 * Admin dashboard view.
 * Top: welcome + 3 stat cards · monthly activity bars + review gauge.
 * Bottom: Reports (KPI strip + line chart with previous-period compare) · recent lists.
 * All figures come from admin_dashboard.php.
 */

$spark = function (array $vals, int $w = 120, int $h = 40): string {
    $vals = array_values(array_slice($vals, -8));
    $max = max(1, max($vals ?: [0]));
    $n = count($vals);
    if ($n < 2) return 'M0 ' . ($h - 6);
    $pts = [];
    foreach ($vals as $i => $v) $pts[] = [round($i * $w / ($n - 1), 1), round($h - 6 - ($v / $max) * ($h - 14), 1)];
    $d = 'M' . $pts[0][0] . ' ' . $pts[0][1];
    for ($i = 1; $i < $n; $i++) {
        $cx = round(($pts[$i - 1][0] + $pts[$i][0]) / 2, 1);
        $d .= " C$cx {$pts[$i-1][1]} $cx {$pts[$i][1]} {$pts[$i][0]} {$pts[$i][1]}";
    }
    return $d;
};
$gauge = function (int $pct): string {
    $ticks = 68; $cx = 160; $cy = 158; $r1 = 104; $r2 = 146; $on = (int) round($ticks * $pct / 100); $out = '';
    for ($i = 0; $i < $ticks; $i++) {
        $a = M_PI - ($i / ($ticks - 1)) * M_PI;
        $x1 = round($cx + $r1 * cos($a), 2); $y1 = round($cy - $r1 * sin($a), 2);
        $x2 = round($cx + $r2 * cos($a), 2); $y2 = round($cy - $r2 * sin($a), 2);
        if ($i < $on) { $t = $on > 1 ? $i / ($on - 1) : 0; $col = $t < .6 ? '#2E8B50' : ($t < .85 ? '#7FC242' : '#D9A93A'); $attr = ' stroke="' . $col . '"'; }
        else { $attr = ' class="off"'; }
        $out .= '<line x1="' . $x1 . '" y1="' . $y1 . '" x2="' . $x2 . '" y2="' . $y2 . '"' . $attr . ' style="--i:' . $i . '"/>';
    }
    return $out;
};
$initials = fn ($f, $l) => mb_strtoupper(mb_substr((string) $f, 0, 1) . mb_substr((string) $l, 0, 1));

za_head('Dashboard');
za_shell_start('dashboard', ['title' => 'Dashboard', 'sub' => $admin_email]);
?>
<?= za_flashes() ?>

<!-- Dashboard motion: loaded before the content so nothing flashes before animating -->
<link rel="stylesheet" href="assets/css/zdash-motion.css?v=20261105b">
<script>document.documentElement.classList.add('zdm-js');</script>

<!-- ================= Row 1: welcome + stat cards ================= -->
<section class="zd-top">
  <div class="zd-welcome reveal in">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span><?= date('l, M j') ?> · <?= date('g:i A') ?></span>
    <h1>Welcome back, <br>Administrator!</h1>
    <p>Here's what's moving in the foundation today: <b><?= (int) $apps_this_week ?> application<?= $apps_this_week === 1 ? '' : 's' ?></b> this week
      and <b><?= (int) $to_review ?> item<?= $to_review === 1 ? '' : 's' ?></b> waiting on your review.</p>
    <div class="zd-welcome__cta">
      <a class="zd-btn zd-btn--solid" href="admin_add_scholarship.php"><i class="fa-solid fa-plus"></i> New scholarship</a>
      <a class="zd-btn zd-btn--line" href="save_scholarship.php"><i class="fa-solid fa-inbox"></i> Review applications</a>
    </div>
  </div>

  <a class="zd-stat" href="users.php">
    <span class="zd-stat__head"><span>Students</span><span class="zd-stat__ico zd-stat__ico--green"><i class="fa-solid fa-users"></i></span></span>
    <span class="zd-stat__val"><span data-count="<?= (int) $total_users ?>"><?= (int) $total_users ?></span>
      <?php if ($students_week > 0): ?><em class="zd-trend zd-trend--up"><i class="fa-solid fa-arrow-trend-up"></i> <?= (int) $students_week ?> this week</em><?php endif; ?>
    </span>
    <span class="zd-stat__foot">
      <span><?= (int) $active_users ?> online now</span>
      <svg class="zd-spark zd-spark--green" viewBox="0 0 120 40" aria-hidden="true"><path d="<?= $spark($barData['msgs']) ?>"/></svg>
    </span>
  </a>

  <a class="zd-stat" href="save_scholarship.php">
    <span class="zd-stat__head"><span>Applications</span><span class="zd-stat__ico zd-stat__ico--lime"><i class="fa-solid fa-layer-group"></i></span></span>
    <span class="zd-stat__val"><span data-count="<?= (int) $total_applications ?>"><?= (int) $total_applications ?></span>
      <?php if ($apps_this_week > 0): ?><em class="zd-trend zd-trend--up"><i class="fa-solid fa-arrow-trend-up"></i> <?= (int) $apps_this_week ?> this week</em><?php endif; ?>
    </span>
    <span class="zd-stat__foot">
      <span><?= (int) $published_sch ?> published · <?= (int) $open_sch ?> open</span>
      <svg class="zd-spark zd-spark--lime" viewBox="0 0 120 40" aria-hidden="true"><path d="<?= $spark($barData['apps']) ?>"/></svg>
    </span>
  </a>

  <a class="zd-stat" href="<?= $pending_approvals ? 'admin_testimonials.php' : 'save_scholarship.php' ?>">
    <span class="zd-stat__head"><span>Needs review</span><span class="zd-stat__ico zd-stat__ico--amber"><i class="fa-solid fa-triangle-exclamation"></i></span></span>
    <span class="zd-stat__val"><span data-count="<?= (int) $to_review ?>"><?= (int) $to_review ?></span>
      <?php if ($pending_approvals > 0): ?><em class="zd-trend zd-trend--down"><i class="fa-solid fa-comment-dots"></i> <?= (int) $pending_approvals ?> stor<?= $pending_approvals === 1 ? 'y' : 'ies' ?></em><?php endif; ?>
    </span>
    <span class="zd-stat__foot">
      <span><?= (int) $awaiting ?> application<?= $awaiting === 1 ? '' : 's' ?> pending · <?= (int) $unread_inbox ?> new message<?= $unread_inbox === 1 ? '' : 's' ?></span>
      <?php if ($recentUsers): ?>
        <span class="zd-faces" aria-hidden="true">
          <?php foreach (array_slice($recentUsers, 0, 3) as $u): ?><span title="<?= e(trim($u['first_name'] . ' ' . $u['last_name'])) ?>"><?= e($initials($u['first_name'], $u['last_name'])) ?></span><?php endforeach; ?>
        </span>
      <?php endif; ?>
    </span>
  </a>
</section>

<!-- ================= Row 2: monthly activity + review gauge ================= -->
<section class="zd-mid">
  <div class="zd-card zd-chart reveal in">
    <div class="zd-card__head">
      <h2>Activity statistics</h2>
      <ul class="zd-legend">
        <li><span class="zd-key zd-key--amber"></span> Applications</li>
        <li><span class="zd-key zd-key--green"></span> New students</li>
        <li><span class="zd-key zd-key--forest"></span> Scholarships posted</li>
      </ul>
      <div class="zd-card__tools">
        <label class="zd-select">
          <span class="sr-only">Period</span>
          <select data-chart-range aria-label="Chart period">
            <option value="12">Last 12 months</option>
            <option value="6">Last 6 months</option>
          </select>
          <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
        </label>
        <a class="zd-icon-btn" href="save_scholarship.php" title="Open applications" aria-label="Open applications"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
      </div>
    </div>
    <div class="zd-plot" data-chart='<?= e(json_encode([
        'labels' => $barData['labels'], 'full' => $barData['full'],
        'apps' => $barData['apps'], 'msgs' => $barData['msgs'], 'sch' => $barData['sch'],
        'names' => ['Applications', 'New students', 'Scholarships posted'],
    ])) ?>'>
      <div class="zd-plot__y" aria-hidden="true"></div>
      <div class="zd-plot__area">
        <div class="zd-plot__grid" aria-hidden="true"></div>
        <div class="zd-plot__bars" role="img" aria-label="Monthly applications, new students and scholarships posted"></div>
        <div class="zd-tip" hidden></div>
      </div>
    </div>
  </div>

  <div class="zd-card zd-gauge reveal in">
    <div class="zd-card__head">
      <h2>Review progress</h2>
      <a class="zd-icon-btn zd-icon-btn--round" href="save_scholarship.php" title="Open applications" aria-label="Open applications"><i class="fa-solid fa-ellipsis-vertical"></i></a>
    </div>
    <div class="zd-gauge__dial">
      <svg viewBox="0 0 320 170" aria-hidden="true">
        <path class="zd-gauge__inner" d="M78 158 A82 82 0 0 1 242 158"/>
        <?= $gauge($reviewPct) ?>
      </svg>
      <div class="zd-gauge__val"><b><span data-count="<?= $reviewPct ?>"><?= $reviewPct ?></span>%</b><span>Applications reviewed</span></div>
    </div>
    <div class="zd-gauge__nums">
      <div><span>Reviewed</span><b><?= (int) $reviewed ?></b></div>
      <div class="r"><span>Total applications</span><b><?= (int) $total_applications ?></b></div>
    </div>
    <a class="zd-gauge__foot" href="save_scholarship.php">
      <i class="fa-solid fa-arrow-trend-up" aria-hidden="true"></i>
      <span><?= $awaiting > 0 ? '<b>' . (int) $awaiting . ' application' . ($awaiting === 1 ? '' : 's') . '</b> still pending a first review.' : '<b>All caught up.</b> Every application has been reviewed.' ?></span>
    </a>
  </div>
</section>

<!-- ================= Reports ================= -->
<section class="zar reveal in" data-report='<?= e(json_encode($reportData)) ?>' data-currency="<?= e($paidCurrency) ?>">
  <div class="zar-head">
    <div>
      <small>Build a report from your own numbers</small>
      <h2>Reports</h2>
    </div>
    <div class="zar-head__right">
      <div class="zar-seg" role="group" aria-label="Report period">
        <button type="button" class="is-on" data-zar-range="30">30 days</button>
        <button type="button" data-zar-range="90">90 days</button>
        <button type="button" data-zar-range="year">This year</button>
      </div>
      <button type="button" class="zar-export" data-zar-export><i class="fa-solid fa-download"></i> Export CSV</button>
    </div>
  </div>

  <div class="zar-kpis" role="tablist" aria-label="Report metric">
    <?php foreach ([
        ['apps',     'Applications',      'fa-solid fa-file-signature', '#1F7A3F', '#E3F1E7'],
        ['students', 'New students',      'fa-solid fa-user-plus',      '#2F7D5B', '#E3F1E8'],
        ['accepted', 'Accepted',          'fa-solid fa-circle-check',   '#6FAE2E', '#EEF7DF'],
        ['messages', 'Contact messages',  'fa-solid fa-envelope',       '#B77E1C', '#FBF3E1'],
        ['paid',     'Payments received', 'fa-solid fa-sack-dollar',    '#1F7A3F', '#E3F1E7'],
        ['certs',    'Certificates',      'fa-solid fa-file-signature', '#2E8B50', '#E8F6EC'],
    ] as $i => [$key, $label, $icon, $col, $bg]): ?>
      <button type="button" class="zar-kpi<?= $i === 0 ? ' is-on' : '' ?>" data-zar-metric="<?= e($key) ?>" role="tab" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>">
        <span class="zar-kpi__top"><span class="zar-kpi__ico" style="background:<?= $bg ?>;color:<?= $col ?>"><i class="<?= e($icon) ?>"></i></span><?= e($label) ?></span>
        <span class="zar-kpi__val" data-zar-val>0</span>
        <span class="zar-kpi__foot"><span class="zar-trend flat" data-zar-trend>—</span><svg viewBox="0 0 84 26" aria-hidden="true"><path data-zar-spark stroke="<?= $col ?>"/></svg></span>
      </button>
    <?php endforeach; ?>
  </div>

  <div class="zd-card zar-chart">
    <div class="zar-chart__head">
      <div><h3 data-zar-title>Applications</h3><small data-zar-sub>Last 30 days · by day</small></div>
      <div class="zar-chart__tools">
        <div class="zar-seg" role="group" aria-label="Group by">
          <button type="button" class="is-on" data-zar-group="day">Day</button>
          <button type="button" data-zar-group="week">Week</button>
          <button type="button" data-zar-group="month">Month</button>
        </div>
        <label class="zar-toggle"><input type="checkbox" data-zar-compare checked><span aria-hidden="true"></span>Compare</label>
      </div>
    </div>
    <div class="zar-chips" data-zar-chips>
      <button type="button" class="zar-chip is-on" data-zar-level="">All levels</button>
      <button type="button" class="zar-chip" data-zar-level="bachelor"><i style="background:#1F7A3F"></i>Bachelor</button>
      <button type="button" class="zar-chip" data-zar-level="master"><i style="background:#6FAE2E"></i>Master</button>
      <button type="button" class="zar-chip" data-zar-level="phd"><i style="background:#E3A63A"></i>PhD</button>
      <button type="button" class="zar-chip" data-zar-level="other"><i style="background:#86958B"></i>Other</button>
      <div class="zar-legend"><span><i class="dot"></i> <span data-zar-legend>Applications</span></span><span><i class="dash"></i> Previous period</span></div>
    </div>
    <div class="zar-plot" data-zar-plot><div class="zar-tip" hidden></div></div>
  </div>

  <!-- Recent lists -->
  <div class="zar-lists">
    <div class="zd-card">
      <div class="zd-card__head"><h2>Latest applications</h2><a class="zd-link" href="save_scholarship.php">View all <i class="fa-solid fa-arrow-right"></i></a></div>
      <?php if (!$recentApps): ?>
        <?= za_empty('fa-solid fa-inbox', 'No applications yet', 'New applications will appear here.') ?>
      <?php else: ?>
        <ul class="zd-list">
          <?php foreach ($recentApps as $a): $n = trim($a['first_name'] . ' ' . $a['last_name']); ?>
            <li><a href="admin_view_application.php?id=<?= (int) $a['id'] ?>">
              <span class="zd-date"><small><?= e(date('M', safe_strtotime($a['submitted_at']) ?: time())) ?></small><b><?= e(date('j', safe_strtotime($a['submitted_at']) ?: time())) ?></b></span>
              <span class="zd-list__main"><b><?= e($n) ?></b><small><?= e($a['course_name'] ?: 'Application') ?> · <?= e(ucfirst((string) $a['admission_country'])) ?></small></span>
              <i class="fa-solid fa-chevron-right za-ext" aria-hidden="true"></i>
            </a></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
    <div class="zd-card">
      <div class="zd-card__head"><h2>Recent activity</h2></div>
      <?php if (!$timeline): ?>
        <?= za_empty('fa-solid fa-clock-rotate-left', 'Quiet so far', 'Applications, messages and stories will show up here.') ?>
      <?php else: ?>
        <ul class="zt-tl zar-tl">
          <?php foreach ($timeline as $ev): $tone = ['blue' => 'emerald', 'amber' => 'gold'][$ev['tone']] ?? ''; ?>
            <li class="<?= $tone ?>"><span class="zt-tl__dot"></span><b><?= e($ev['title']) ?></b><small><?= e($ev['body']) ?> · <?= e(time_ago($ev['when'])) ?></small></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</section>

<script>
/* Dashboard motion: reveal the lower sections as they scroll into view */
(function () {
  var els = [].slice.call(document.querySelectorAll('.zar, .zar-lists'));
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var show = function (el) { el.classList.add('is-in'); };
  els.forEach(function (el) { el.classList.add('zdm-io'); });
  if (reduce || !('IntersectionObserver' in window)) { els.forEach(show); return; }
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) { if (en.isIntersecting) { show(en.target); io.unobserve(en.target); } });
  }, { threshold: 0, rootMargin: '0px 0px -60px 0px' });   // any part on screen -> reveal (works for very tall sections too)
  els.forEach(function (el) { io.observe(el); });
})();
</script>
<?php za_shell_end(); ?>
