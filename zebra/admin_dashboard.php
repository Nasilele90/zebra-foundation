<?php
require_once __DIR__ . '/includes/auth_admin.php';
require_once __DIR__ . '/includes/admin_ui.php';
require_once __DIR__ . '/includes/contact_inbox.php';

function count_scalar(mysqli $conn, string $sql): int
{
    $res = $conn->query($sql);
    if (!$res) {
        return 0;
    }
    $row = $res->fetch_assoc();
    $res->close();
    return (int) ($row['total'] ?? 0);
}

$total_users        = count_scalar($conn, 'SELECT COUNT(*) AS total FROM users');
$total_scholarships = count_scalar($conn, 'SELECT COUNT(*) AS total FROM scholarships');
$published_sch      = count_scalar($conn, "SELECT COUNT(*) AS total FROM scholarships WHERE status = 'published'");
$total_applications = count_scalar($conn, 'SELECT COUNT(*) AS total FROM student_applications');
$apps_this_week     = count_scalar($conn, 'SELECT COUNT(*) AS total FROM student_applications
                                           WHERE submitted_at >= NOW() - INTERVAL 7 DAY');
$total_messages     = zfms_contact_count($conn);   // every contact form (website + portal)
$pending_approvals  = count_scalar($conn, "SELECT COUNT(*) AS total FROM testimonials WHERE status = 'pending'");
$active_users       = count_scalar($conn, "SELECT COUNT(*) AS total FROM users
                                            WHERE status = 'online' AND last_activity >= NOW() - INTERVAL 3 MINUTE");

/* Applications per month, last 6 months */
$chartLabels = $chartData = [];
for ($i = 5; $i >= 0; $i--) {
    $chartLabels[] = date('M', strtotime("-$i months"));
    $chartData[date('Y-m', strtotime("-$i months"))] = 0;
}
if ($res = $conn->query("SELECT DATE_FORMAT(submitted_at, '%Y-%m') AS ym, COUNT(*) AS total
                         FROM student_applications
                         WHERE submitted_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                         GROUP BY ym")) {
    while ($r = $res->fetch_assoc()) {
        if (isset($chartData[$r['ym']])) {
            $chartData[$r['ym']] = (int) $r['total'];
        }
    }
    $res->close();
}

/* Study-level split for the doughnut */
$levelLabels = $levelData = [];
if ($res = $conn->query('SELECT degree_type, COUNT(*) AS total FROM student_applications GROUP BY degree_type')) {
    while ($r = $res->fetch_assoc()) {
        $levelLabels[] = $r['degree_type'] !== '' ? $r['degree_type'] : 'Unspecified';
        $levelData[]   = (int) $r['total'];
    }
    $res->close();
}

/* Latest applications */
$recentApps = [];
if ($res = $conn->query('SELECT id, first_name, last_name, course_name, admission_country, submitted_at
                         FROM student_applications ORDER BY submitted_at DESC LIMIT 6')) {
    while ($r = $res->fetch_assoc()) {
        $recentApps[] = $r;
    }
    $res->close();
}

/* Latest registered students */
$recentUsers = [];
if ($res = $conn->query('SELECT first_name, last_name, email, country, photo, status, last_activity
                         FROM users ORDER BY id DESC LIMIT 5')) {
    while ($r = $res->fetch_assoc()) {
        $recentUsers[] = $r;
    }
    $res->close();
}

/* Latest contact messages */
$recentContact = [];
foreach (zfms_contact_all($conn, 4) as $r) {
    $r['subject'] = trim((string) $r['subject']) !== '' ? $r['subject'] : $r['source'] . ' enquiry';
    $recentContact[] = $r;
}

/* Activity timeline: merge recent events across the system */
$timeline = [];
foreach ($recentApps as $a) {
    $timeline[] = ['t' => safe_strtotime($a['submitted_at']), 'tone' => 'blue',
        'title' => trim($a['first_name'] . ' ' . $a['last_name']) . ' applied',
        'body'  => $a['course_name'], 'when' => $a['submitted_at']];
}
foreach ($recentContact as $m) {
    $timeline[] = ['t' => safe_strtotime($m['created_at']), 'tone' => 'amber',
        'title' => $m['name'] . ' wrote in', 'body' => $m['subject'], 'when' => $m['created_at']];
}
/* Student replies in portal conversations (team inbox) */
$isAdminReply = zfms_msg_is_admin_sql($conn);
if ($res = $conn->query("SELECT r.created_at, r.content, u.first_name, u.last_name
                         FROM replies r JOIN messagess m ON m.id = r.message_id
                         LEFT JOIN users u ON u.id = m.receiver_id
                         WHERE NOT $isAdminReply
                         ORDER BY r.created_at DESC LIMIT 4")) {
    while ($r = $res->fetch_assoc()) {
        $timeline[] = ['t' => safe_strtotime($r['created_at']), 'tone' => 'green',
            'title' => trim($r['first_name'] . ' ' . $r['last_name']) . ' replied to a message',
            'body'  => mb_strimwidth((string) $r['content'], 0, 60, '…'), 'when' => $r['created_at']];
    }
    $res->close();
}
if ($res = $conn->query("SELECT t.created_at, u.first_name, u.last_name FROM testimonials t
                         JOIN users u ON t.user_id = u.id
                         WHERE t.status = 'pending' ORDER BY t.created_at DESC LIMIT 3")) {
    while ($r = $res->fetch_assoc()) {
        $timeline[] = ['t' => safe_strtotime($r['created_at']), 'tone' => '',
            'title' => trim($r['first_name'] . ' ' . $r['last_name']) . ' shared a story',
            'body'  => 'Testimonial awaiting review', 'when' => $r['created_at']];
    }
    $res->close();
}
usort($timeline, fn ($a, $b) => ($b['t'] ?: 0) <=> ($a['t'] ?: 0));
$timeline = array_slice($timeline, 0, 6);

/* Scholarship deadlines this month */
$calEvents = [];
if ($res = $conn->query("SELECT DAY(deadline) AS d, title FROM scholarships
                         WHERE MONTH(deadline) = MONTH(CURDATE()) AND YEAR(deadline) = YEAR(CURDATE())")) {
    while ($r = $res->fetch_assoc()) {
        $d = (int) $r['d'];
        $calEvents[$d] = isset($calEvents[$d]) ? $calEvents[$d] . ' · ' . $r['title'] : $r['title'];
    }
    $res->close();
}

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

/* ---------- Figures for the redesigned dashboard ---------- */

/* Rows of [day => value] from a "date, value" query */
$daily = function (string $sql) use ($conn): array {
    $out = [];
    if ($res = $conn->query($sql)) {
        while ($r = $res->fetch_row()) {
            if ($r[0] !== null) $out[$r[0]] = ($out[$r[0]] ?? 0) + (float) $r[1];
        }
        $res->close();
    }
    return $out;
};
$since = date('Y-m-d', strtotime('-729 days'));
$days = [];
for ($i = 729; $i >= 0; $i--) $days[] = date('Y-m-d', strtotime("-$i days"));

$series = [
    'students' => $daily("SELECT DATE(created_at), COUNT(*) FROM users WHERE created_at >= '$since' GROUP BY DATE(created_at)"),
    'apps'     => $daily("SELECT DATE(submitted_at), COUNT(*) FROM student_applications WHERE submitted_at >= '$since' GROUP BY DATE(submitted_at)"),
    'accepted' => $daily("SELECT DATE(submitted_at), COUNT(*) FROM student_applications WHERE submitted_at >= '$since'
                          AND status IN ('Accepted','Offer Letter Issued','Visa Processing','Completed') GROUP BY DATE(submitted_at)"),
    'messages' => zfms_contact_daily($conn, $since),   // all contact forms, not just the portal one
    'paid'     => $daily("SELECT DATE(payment_date), SUM(amount) FROM payments WHERE status = 'Paid' AND payment_date >= '$since' GROUP BY DATE(payment_date)"),
    'certs'    => $daily("SELECT DATE(issue_date), COUNT(*) FROM bonafide_certificates WHERE issue_date >= '$since' GROUP BY DATE(issue_date)"),
];
$levelMap = ['Bachelor' => 'bachelor', 'Master' => 'master', 'Masters' => 'master', 'PhD' => 'phd'];
$levels = ['bachelor' => [], 'master' => [], 'phd' => [], 'other' => []];
if ($res = $conn->query("SELECT DATE(submitted_at) d, degree_type, COUNT(*) n FROM student_applications
                         WHERE submitted_at >= '$since' GROUP BY d, degree_type")) {
    while ($r = $res->fetch_assoc()) {
        $k = $levelMap[$r['degree_type']] ?? 'other';
        $levels[$k][$r['d']] = ($levels[$k][$r['d']] ?? 0) + (int) $r['n'];
    }
    $res->close();
}
$toList = fn (array $m) => array_map(fn ($d) => round($m[$d] ?? 0, 2), $days);
$reportData = ['days' => $days];
foreach ($series as $k => $m) $reportData[$k] = $toList($m);
foreach ($levels as $k => $m) $reportData['lv_' . $k] = $toList($m);
$paidCurrency = '';
if ($res = $conn->query("SELECT GROUP_CONCAT(DISTINCT currency) c FROM payments WHERE status = 'Paid'")) {
    $c = (string) ($res->fetch_assoc()['c'] ?? '');
    $paidCurrency = str_contains($c, ',') ? '' : strtoupper($c);
    $res->close();
}

/* Last 12 months for the bar chart */
$months = [];
for ($i = 11; $i >= 0; $i--) $months[] = date('Y-m', strtotime(date('Y-m-01') . " -$i months"));
$monthly = function (string $sql) use ($conn, $months): array {
    $m = array_fill_keys($months, 0);
    if ($res = $conn->query($sql)) {
        while ($r = $res->fetch_row()) if (isset($m[$r[0]])) $m[$r[0]] = (int) $r[1];
        $res->close();
    }
    return array_values($m);
};
$from = $months[0] . '-01';
$barData = [
    'labels' => array_map(fn ($m) => date('M', strtotime($m . '-01')), $months),
    'full'   => array_map(fn ($m) => date('F Y', strtotime($m . '-01')), $months),
    'apps'   => $monthly("SELECT DATE_FORMAT(submitted_at,'%Y-%m'), COUNT(*) FROM student_applications WHERE submitted_at >= '$from' GROUP BY 1"),
    'msgs'   => $monthly("SELECT DATE_FORMAT(created_at,'%Y-%m'), COUNT(*) FROM users WHERE created_at >= '$from' GROUP BY 1"),
    'sch'    => $monthly("SELECT DATE_FORMAT(created_at,'%Y-%m'), COUNT(*) FROM scholarships WHERE created_at >= '$from' GROUP BY 1"),
];

/* Gauge: how much of the application pile has been reviewed */
$reviewed = count_scalar($conn, "SELECT COUNT(*) AS total FROM student_applications WHERE COALESCE(status,'Pending') <> 'Pending'");
$awaiting = $total_applications - $reviewed;
$reviewPct = $total_applications ? (int) round($reviewed / $total_applications * 100) : 0;

/* Small numbers for the stat cards */
$students_week = count_scalar($conn, 'SELECT COUNT(*) AS total FROM users WHERE created_at >= NOW() - INTERVAL 7 DAY');
$open_sch      = count_scalar($conn, "SELECT COUNT(*) AS total FROM scholarships WHERE status = 'published' AND deadline >= CURDATE()");
$unread_inbox  = zfms_contact_count($conn, 'NOW() - INTERVAL 7 DAY');
$to_review     = $pending_approvals + $awaiting;

/* Page layout lives in includes/views/admin_dashboard_view.php */
require __DIR__ . '/includes/views/admin_dashboard_view.php';
