<?php
/**
 * Contact enquiries from every form, as ONE feed for the admin console.
 *
 * The site has three historical tables with different columns:
 *   contact_messagess  — public Contact page   (interest, created_at)
 *   contact_messages   — homepage contact form (subject,  submitted_at)
 *   messages           — student-portal Support form (subject, phone, created_at)
 * Earlier the console read only `messages`, so website enquiries never
 * appeared on the dashboard, in the Contact inbox, or in the header bell.
 *
 * Tables/columns are detected at runtime, so this works on any server
 * whatever subset of them exists. Each row gets a `uid` like "w17" because
 * ids repeat across tables.
 */

/** [code => [table, label, subjectCol, dateCol, phoneCol|null]] for tables that exist. */
function zfms_contact_sources(mysqli $conn): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $want = [
        'w' => ['contact_messagess', 'Contact page'],
        'h' => ['contact_messages',  'Homepage'],
        'p' => ['messages',          'Student portal'],
    ];
    $cache = [];
    foreach ($want as $code => [$table, $label]) {
        /* Column names from result metadata: SHOW COLUMNS would build an
           on-disk Aria temp table on MariaDB 10.4 every time. */
        $cols = [];
        if ($res = @$conn->query("SELECT * FROM `$table` LIMIT 0")) {
            foreach ($res->fetch_fields() as $f) {
                $cols[$f->name] = true;
            }
            $res->close();
        }
        if (!$cols || !isset($cols['id'], $cols['name'], $cols['email'], $cols['message'])) {
            continue;
        }
        $subject = isset($cols['subject']) ? 'subject' : (isset($cols['interest']) ? 'interest' : null);
        $date    = isset($cols['created_at']) ? 'created_at' : (isset($cols['submitted_at']) ? 'submitted_at' : null);
        if ($date === null) {
            continue;
        }
        $cache[$code] = [$table, $label, $subject, $date, isset($cols['phone']) ? 'phone' : null];
    }
    return $cache;
}

/** SELECT for ONE source with uniform columns (src, id, uid, name, email, subject, message, phone, created_at). */
function zfms_contact_source_sql(string $code, array $src): string
{
    [$table, , $subject, $date, $phone] = $src;
    return "SELECT '$code' AS src, id, CONCAT('$code', id) AS uid, name, email, "
         . ($subject ? "`$subject`" : "''") . ' AS subject, message, '
         . ($phone ? "`$phone`" : "''") . " AS phone, `$date` AS created_at FROM `$table`";
}

/** UNION ALL of every source. Kept for callers that need one SQL statement;
    NOTE: wrapping this in a sub-select makes MariaDB build an on-disk (Aria)
    temp table, so the helpers below query each table separately instead. */
function zfms_contact_union_sql(mysqli $conn): string
{
    $parts = [];
    foreach (zfms_contact_sources($conn) as $code => $src) {
        $parts[] = zfms_contact_source_sql($code, $src);
    }
    return implode(' UNION ALL ', $parts);
}

/**
 * Enquiries newest first, optionally filtered. Each table is queried on its
 * own (no UNION sub-select => no temp table) and the results merged in PHP.
 * $where: callback(string $nameCol, string $emailCol, string $subjectCol, string $messageCol, string &$types, array &$params): string
 */
function zfms_contact_all(mysqli $conn, int $limit = 0, ?callable $where = null): array
{
    $labels = [];
    $rows = [];
    foreach (zfms_contact_sources($conn) as $code => $src) {
        $labels[$code] = $src[1];
        $sql = zfms_contact_source_sql($code, $src);
        $types = ''; $params = [];
        if ($where) {
            $sql .= ' WHERE ' . $where('name', 'email', $src[2] ? '`' . $src[2] . '`' : "''", 'message', $types, $params);
        }
        $sql .= ' ORDER BY `' . $src[3] . '` DESC' . ($limit > 0 ? ' LIMIT ' . (int) $limit : '');
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            continue;
        }
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        if ($stmt->execute()) {
            $res = $stmt->get_result();
            while ($r = $res->fetch_assoc()) {
                $r['source'] = $labels[$code];
                $rows[] = $r;
            }
        }
        $stmt->close();
    }
    usort($rows, fn ($a, $b) => strcmp((string) $b['created_at'], (string) $a['created_at']) ?: strcmp($b['uid'], $a['uid']));
    return $limit > 0 ? array_slice($rows, 0, $limit) : $rows;
}

/** Number of enquiries, optionally only those newer than "$sinceSql" (e.g. 'NOW() - INTERVAL 7 DAY'). */
function zfms_contact_count(mysqli $conn, string $sinceSql = ''): int
{
    $n = 0;
    foreach (zfms_contact_sources($conn) as $src) {
        $sql = "SELECT COUNT(*) FROM `{$src[0]}`" . ($sinceSql !== '' ? " WHERE `{$src[3]}` >= $sinceSql" : '');
        if ($res = $conn->query($sql)) {
            $n += (int) $res->fetch_row()[0];
            $res->close();
        }
    }
    return $n;
}

/** [Y-m-d => count] since $since (Y-m-d), for the dashboard report. */
function zfms_contact_daily(mysqli $conn, string $since): array
{
    $out = [];
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $since)) {
        return $out;
    }
    foreach (zfms_contact_sources($conn) as $src) {
        if ($res = $conn->query("SELECT DATE(`{$src[3]}`), COUNT(*) FROM `{$src[0]}` WHERE `{$src[3]}` >= '$since' GROUP BY 1")) {
            while ($r = $res->fetch_row()) {
                if ($r[0] !== null) {
                    $out[$r[0]] = ($out[$r[0]] ?? 0) + (int) $r[1];
                }
            }
            $res->close();
        }
    }
    return $out;
}

/** Delete one enquiry by uid ("w17"). */
function zfms_contact_delete(mysqli $conn, string $uid): bool
{
    if (!preg_match('/^([a-z])(\d+)$/', $uid, $m)) {
        return false;
    }
    $sources = zfms_contact_sources($conn);
    if (!isset($sources[$m[1]])) {
        return false;
    }
    $table = $sources[$m[1]][0];
    $id = (int) $m[2];
    $stmt = $conn->prepare("DELETE FROM `$table` WHERE id = ?");
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute() && $stmt->affected_rows > 0;
    $stmt->close();
    return $ok;
}
