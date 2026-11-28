<?php
/**
 * Student dashboard view.
 * Layout: welcome + 3 stat cards · activity chart + journey gauge · deadlines + messages.
 * Expects from student.php: $student, $name, $quote, $total_scholarships, $total_user_applications,
 * $total_messages, $total_unread, $upcoming, $next_deadline_days, $recentMsgs, $profilePct, $journeyPct,
 * $months, $series, $sch_this_month, $apps_this_month, $sch_countries, $due_30, $due_7, $dueCountries.
 */

$first = $student['first_name'] ?: 'there';

/* Small sparkline path from a list of numbers (last 8 points) */
$spark = function (array $vals, int $w = 132, int $h = 46): string {
    $vals = array_values(array_slice($vals, -8));
    $max = max(1, max($vals));
    $n = count($vals);
    $pts = [];
    foreach ($vals as $i => $v) {
        $x = $n > 1 ? round($i * $w / ($n - 1), 1) : 0;
        $y = round($h - 6 - ($v / $max) * ($h - 14), 1);
        $pts[] = [$x, $y];
    }
    /* smooth curve through the points */
    $d = 'M' . $pts[0][0] . ' ' . $pts[0][1];
    for ($i = 1; $i < $n; $i++) {
        $cx = round(($pts[$i - 1][0] + $pts[$i][0]) / 2, 1);
        $d .= ' C' . $cx . ' ' . $pts[$i - 1][1] . ' ' . $cx . ' ' . $pts[$i][1] . ' ' . $pts[$i][0] . ' ' . $pts[$i][1];
    }
    return $d;
};

/* Journey gauge: semicircle of ticks */
$gauge = function (int $pct): string {
    $ticks = 68; $cx = 160; $cy = 158; $r1 = 104; $r2 = 146;
    $on = (int) round($ticks * $pct / 100);
    $out = '';
    for ($i = 0; $i < $ticks; $i++) {
        $a = M_PI - ($i / ($ticks - 1)) * M_PI;
        $x1 = round($cx + $r1 * cos($a), 2); $y1 = round($cy - $r1 * sin($a), 2);
        $x2 = round($cx + $r2 * cos($a), 2); $y2 = round($cy - $r2 * sin($a), 2);
        if ($i < $on) {
            $t = $on > 1 ? $i / ($on - 1) : 0;       // green -> lime -> amber across the filled part
            $col = $t < .6 ? '#2E8B50' : ($t < .85 ? '#7FC242' : '#D9A93A');
            $cls = '';
        } else {
            $col = ''; $cls = ' class="off"';
        }
        $out .= '<line x1="' . $x1 . '" y1="' . $y1 . '" x2="' . $x2 . '" y2="' . $y2 . '"' . $cls . ($col ? ' stroke="' . $col . '"' : '') . ' style="--i:' . $i . '"/>';
    }
    return $out;
};

$chartData = [
    'labels' => array_map(fn($m) => date('M', strtotime($m . '-01')), $months),
    'full'   => array_map(fn($m) => date('F Y', strtotime($m . '-01')), $months),
    'apps'   => array_values($series['apps']),
    'msgs'   => array_values($series['msgs']),
    'sch'    => array_values($series['sch']),
];

$stepsLeft = 4 - (int) (true) - (int) ($profilePct >= 100) - (int) ($total_user_applications > 0) - (int) ($total_messages > 0);
$nextStep  = $profilePct < 100 ? 'complete your profile'
           : ($total_user_applications === 0 ? 'send your first application'
           : ($total_messages === 0 ? 'say hello to the team' : 'keep an eye on your deadlines'));

zfms_head('Dashboard');
zfms_shell_start('student', 'dashboard', [
    'title' => 'Dashboard',
    'who'   => $name,
    'sub'   => $student['email'],
    'photo' => $student['photo'],
]);
?>
<?= ui_flashes() ?>

<!-- ================= Row 1: welcome + key numbers ================= -->
<section class="zd-top">
  <div class="zd-welcome reveal in">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span><?= date('l, M j') ?> · <?= date('g:i A') ?></span>
    <h1>Welcome back, <br><?= e($first) ?>!</h1>
    <p>Here's what's moving on your journey today: <b><?= (int) $total_user_applications ?> application<?= $total_user_applications === 1 ? '' : 's' ?></b> on file
      and <b><?= (int) $total_unread ?> unread message<?= $total_unread === 1 ? '' : 's' ?></b> from the team.</p>
    <div class="zd-welcome__cta">
      <a class="zd-btn zd-btn--solid" href="applications_sholarship.php"><i class="fa-solid fa-plus"></i> New application</a>
      <a class="zd-btn zd-btn--line" href="student_scholarship.php"><i class="fa-solid fa-graduation-cap"></i> Browse scholarships</a>
    </div>
  </div>

  <a class="zd-stat reveal in" href="student_scholarship.php">
    <span class="zd-stat__head"><span>Open scholarships</span><span class="zd-stat__ico zd-stat__ico--green"><i class="fa-solid fa-award"></i></span></span>
    <span class="zd-stat__val"><span data-count="<?= (int) $total_scholarships ?>"><?= (int) $total_scholarships ?></span>
      <?php if ($sch_this_month > 0): ?><em class="zd-trend zd-trend--up"><i class="fa-solid fa-arrow-trend-up"></i> <?= (int) $sch_this_month ?> new</em><?php endif; ?>
    </span>
    <span class="zd-stat__foot">
      <span><?= (int) $sch_countries ?> countr<?= $sch_countries === 1 ? 'y' : 'ies' ?> · all levels</span>
      <svg class="zd-spark zd-spark--green" viewBox="0 0 132 46" aria-hidden="true"><path d="<?= $spark($series['sch']) ?>"/></svg>
    </span>
  </a>

  <a class="zd-stat reveal in" href="student_application_status.php">
    <span class="zd-stat__head"><span>My applications</span><span class="zd-stat__ico zd-stat__ico--lime"><i class="fa-solid fa-layer-group"></i></span></span>
    <span class="zd-stat__val"><span data-count="<?= (int) $total_user_applications ?>"><?= (int) $total_user_applications ?></span>
      <?php if ($apps_this_month > 0): ?><em class="zd-trend zd-trend--up"><i class="fa-solid fa-arrow-trend-up"></i> <?= (int) $apps_this_month ?> this month</em><?php endif; ?>
    </span>
    <span class="zd-stat__foot">
      <span>Since you joined</span>
      <svg class="zd-spark zd-spark--lime" viewBox="0 0 132 46" aria-hidden="true"><path d="<?= $spark($series['apps']) ?>"/></svg>
    </span>
  </a>

  <a class="zd-stat reveal in" href="student_scholarship.php">
    <span class="zd-stat__head"><span>Deadlines in 30 days</span><span class="zd-stat__ico zd-stat__ico--amber"><i class="fa-solid fa-triangle-exclamation"></i></span></span>
    <span class="zd-stat__val"><span data-count="<?= (int) $due_30 ?>"><?= (int) $due_30 ?></span>
      <?php if ($due_7 > 0): ?><em class="zd-trend zd-trend--down"><i class="fa-solid fa-triangle-exclamation"></i> <?= (int) $due_7 ?> this week</em><?php endif; ?>
    </span>
    <span class="zd-stat__foot">
      <span><?= $upcoming ? 'Next: ' . e(mb_strimwidth($upcoming[0]['title'], 0, 34, '…')) : 'Nothing due soon' ?></span>
      <?php if ($dueCountries): ?>
        <span class="zd-faces" aria-hidden="true">
          <?php foreach (array_slice($dueCountries, 0, 3) as $c): ?><span title="<?= e($c) ?>"><?= e(mb_strtoupper(mb_substr($c, 0, 2))) ?></span><?php endforeach; ?>
        </span>
      <?php endif; ?>
    </span>
  </a>
</section>

<!-- ================= Row 2: activity chart + journey gauge ================= -->
<section class="zd-mid">
  <div class="zd-card zd-chart reveal">
    <div class="zd-card__head">
      <h2>Activity statistics</h2>
      <ul class="zd-legend">
        <li><span class="zd-key zd-key--amber"></span> Applications</li>
        <li><span class="zd-key zd-key--green"></span> Messages</li>
        <li><span class="zd-key zd-key--forest"></span> New scholarships</li>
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
        <a class="zd-icon-btn" href="student_application_status.php" title="Open my applications" aria-label="Open my applications"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
      </div>
    </div>
    <div class="zd-plot" data-chart='<?= e(json_encode($chartData)) ?>'>
      <div class="zd-plot__y" aria-hidden="true"></div>
      <div class="zd-plot__area">
        <div class="zd-plot__grid" aria-hidden="true"></div>
        <div class="zd-plot__bars" role="img" aria-label="Monthly applications, messages and new scholarships"></div>
        <div class="zd-tip" hidden></div>
      </div>
    </div>
  </div>

  <div class="zd-card zd-gauge reveal">
    <div class="zd-card__head">
      <h2>Journey overview</h2>
      <a class="zd-icon-btn zd-icon-btn--round" href="student_settings.php" title="Profile & settings" aria-label="Profile and settings"><i class="fa-solid fa-ellipsis-vertical"></i></a>
    </div>
    <div class="zd-gauge__dial">
      <svg viewBox="0 0 320 170" aria-hidden="true">
        <path class="zd-gauge__inner" d="M78 158 A82 82 0 0 1 242 158"/>
        <?= $gauge((int) $journeyPct) ?>
      </svg>
      <div class="zd-gauge__val"><b><span data-count="<?= (int) $journeyPct ?>"><?= (int) $journeyPct ?></span>%</b><span>Journey progress</span></div>
    </div>
    <div class="zd-gauge__nums">
      <div><span>Applications sent</span><b><?= (int) $total_user_applications ?></b></div>
      <div class="r"><span>Profile complete</span><b><?= (int) $profilePct ?>%</b></div>
    </div>
    <div class="zd-gauge__foot">
      <i class="fa-solid fa-arrow-trend-up" aria-hidden="true"></i>
      <?php if ($stepsLeft > 0): ?>
        <span><b><?= $stepsLeft ?> milestone<?= $stepsLeft === 1 ? '' : 's' ?></b> to go. Next: <?= e($nextStep) ?>.</span>
      <?php else: ?>
        <span><b>All milestones done.</b> Now <?= e($nextStep) ?>.</span>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ================= Row 3: deadlines + messages ================= -->
<section class="zd-bottom">
  <div class="zd-card reveal">
    <div class="zd-card__head">
      <h2>Upcoming deadlines</h2>
      <a class="zd-link" href="student_scholarship.php">View all <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <?php if (!$upcoming): ?>
      <?= ui_empty('fa-solid fa-award', 'No upcoming deadlines', "New scholarships appear here as soon as the team publishes them.") ?>
    <?php else: ?>
      <ul class="zd-list">
        <?php foreach ($upcoming as $s):
            $ts = strtotime($s['deadline']);
            $days = max(0, (int) floor(($ts - time()) / 86400));
            $tone = $days <= 7 ? 'red' : ($days <= 30 ? 'amber' : 'green');
        ?>
          <li>
            <a href="student_scholarship.php">
              <span class="zd-date"><small><?= date('M', $ts) ?></small><b><?= date('j', $ts) ?></b></span>
              <span class="zd-list__main"><b><?= e($s['title']) ?></b><small><?= e($s['country'] ?: '—') ?><?= !empty($s['study_type']) ? ' · ' . e($s['study_type']) : '' ?></small></span>
              <span class="zd-pill zd-pill--<?= $tone ?>"><?= $days ?> day<?= $days === 1 ? '' : 's' ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <div class="zd-card reveal">
    <div class="zd-card__head">
      <h2>Recent messages</h2>
      <a class="zd-link" href="student_send_massages.php">Open inbox <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <?php if (!$recentMsgs): ?>
      <?= ui_empty('fa-solid fa-envelope-open', 'No messages yet', 'Messages from the Zebra Foundation team will show up here.') ?>
    <?php else: ?>
      <ul class="zd-list zd-list--msgs">
        <?php foreach ($recentMsgs as $m): ?>
          <li class="<?= $m['is_new'] ? 'is-unread' : '' ?>">
            <a href="student_send_massages.php#msg<?= (int) $m['id'] ?>">
              <span class="zm-av" aria-hidden="true"><img src="../assets/img/logo-green.png" alt=""></span>
              <span class="zd-list__main"><b><?= $m['last_from'] === 'student' ? 'You replied' : 'Zebra Foundation' ?> <small><?= e(time_ago($m['last_at'])) ?></small></b><small class="zd-clip"><?= e(mb_strimwidth((string) $m['last_text'], 0, 110, '…')) ?></small></span>
              <?php if ($m['is_new']): ?><span class="zd-pill zd-pill--green"><?= (int) $m['new_count'] > 1 ? (int) $m['new_count'] . ' new' : 'New' ?></span><?php endif; ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</section>

<?php zfms_shell_end(); ?>
