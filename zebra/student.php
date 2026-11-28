<?php
require_once __DIR__ . '/includes/auth_student.php';
require_once __DIR__ . '/includes/ui.php';
require_once __DIR__ . '/includes/messaging.php';

$uid   = (int) $student['id'];
$email = $student['email'];

/* Open scholarships */
$total_scholarships = 0;
if ($res = $conn->query("SELECT COUNT(*) AS total FROM scholarships")) {
    $total_scholarships = (int) $res->fetch_assoc()['total'];
    $res->close();
}

/* My applications */
$total_user_applications = 0;
$stmt = $conn->prepare('SELECT COUNT(*) AS total FROM student_applications WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$total_user_applications = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

/* Messages to me: total conversations + new items (new messages and new team replies) */
$total_messages = 0;
$stmt = $conn->prepare('SELECT COUNT(*) FROM messagess WHERE receiver_id = ?');
$stmt->bind_param('i', $uid);
$stmt->execute();
$stmt->bind_result($total_messages);
$stmt->fetch();
$stmt->close();
$total_messages = (int) $total_messages;
$total_unread   = zfms_msg_student_unread($conn, $uid);

/* Upcoming scholarship deadlines */
$upcoming = [];
if ($res = $conn->query("SELECT id, title, country, study_type, deadline
                         FROM scholarships
                         WHERE deadline >= CURDATE()
                         ORDER BY deadline ASC LIMIT 5")) {
    while ($r = $res->fetch_assoc()) {
        $upcoming[] = $r;
    }
    $res->close();
}
$next_deadline_days = null;
if ($upcoming) {
    $next_deadline_days = max(0, (int) floor((strtotime($upcoming[0]['deadline']) - time()) / 86400));
}

/* Deadline days for the mini calendar (current month) */
$calEvents = [];
if ($res = $conn->query("SELECT DAY(deadline) AS d, title FROM scholarships
                         WHERE MONTH(deadline) = MONTH(CURDATE()) AND YEAR(deadline) = YEAR(CURDATE())")) {
    while ($r = $res->fetch_assoc()) {
        $d = (int) $r['d'];
        $calEvents[$d] = isset($calEvents[$d]) ? $calEvents[$d] . ' · ' . $r['title'] : $r['title'];
    }
    $res->close();
}

/* Latest conversations preview (newest activity first). Sender is always the
   Zebra Foundation team — admin ids are NOT users ids, so never join users here. */
$recentMsgs = array_values(zfms_msg_student_threads($conn, $uid, 3));

$name = trim($student['first_name'] . ' ' . $student['last_name']);

/* Greeting + rotating encouragement */
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$quotes = [
    'Every application you send is a door you open.',
    'Small steps every day take you across the world.',
    'Your future campus is closer than it looks.',
    'Education is the one journey where every mile counts twice.',
];
$quote = $quotes[(int) date('z') % count($quotes)];

/* Profile completion */
$profilePct = 40; // account exists
if (trim((string) $student['photo']) !== '')   $profilePct += 15;
if (trim((string) $student['country']) !== '') $profilePct += 15;
if (!empty($student['dob']))                   $profilePct += 15;
if ($total_user_applications > 0)              $profilePct += 15;
$profilePct = min(100, $profilePct);

$journeyPct = min(100, ($total_user_applications > 0 ? 60 : 20) + ($total_messages > 0 ? 20 : 0)
              + ($total_user_applications > 1 ? 20 : 0));

/* ---------- Extra figures for the dashboard charts ---------- */

/* Last 12 months as 'Y-m' keys, oldest first */
$months = [];
for ($i = 11; $i >= 0; $i--) {
    $months[] = date('Y-m', strtotime(date('Y-m-01') . " -$i months"));
}
$since = $months[0] . '-01';
$series = ['apps' => array_fill_keys($months, 0), 'msgs' => array_fill_keys($months, 0), 'sch' => array_fill_keys($months, 0)];

$stmt = $conn->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') ym, COUNT(*) n FROM student_applications
                        WHERE email = ? AND created_at >= ? GROUP BY ym");
$stmt->bind_param('ss', $email, $since);
$stmt->execute();
foreach ($stmt->get_result() as $r) { if (isset($series['apps'][$r['ym']])) $series['apps'][$r['ym']] = (int) $r['n']; }
$stmt->close();

$stmt = $conn->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') ym, COUNT(*) n FROM messagess
                        WHERE (receiver_id = ? OR sender_id = ?) AND created_at >= ? GROUP BY ym");
$stmt->bind_param('iis', $uid, $uid, $since);
$stmt->execute();
foreach ($stmt->get_result() as $r) { if (isset($series['msgs'][$r['ym']])) $series['msgs'][$r['ym']] = (int) $r['n']; }
$stmt->close();

$stmt = $conn->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') ym, COUNT(*) n FROM scholarships
                        WHERE created_at >= ? GROUP BY ym");
$stmt->bind_param('s', $since);
$stmt->execute();
foreach ($stmt->get_result() as $r) { if (isset($series['sch'][$r['ym']])) $series['sch'][$r['ym']] = (int) $r['n']; }
$stmt->close();

$thisMonth = date('Y-m');
$sch_this_month  = $series['sch'][$thisMonth];
$apps_this_month = $series['apps'][$thisMonth];

$sch_countries = 0;
if ($res = $conn->query("SELECT COUNT(DISTINCT country) n FROM scholarships WHERE country <> ''")) {
    $sch_countries = (int) $res->fetch_assoc()['n'];
    $res->close();
}

$due_30 = $due_7 = 0;
$dueCountries = [];
if ($res = $conn->query("SELECT deadline, country FROM scholarships
                         WHERE deadline >= CURDATE() AND deadline <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                         ORDER BY deadline")) {
    while ($r = $res->fetch_assoc()) {
        $due_30++;
        if (strtotime($r['deadline']) <= strtotime('+7 days')) $due_7++;
        if ($r['country'] !== '' && !in_array($r['country'], $dueCountries, true)) $dueCountries[] = $r['country'];
    }
    $res->close();
}

/* Page layout lives in includes/views/student_dashboard.php */
require __DIR__ . '/includes/views/student_dashboard.php';
