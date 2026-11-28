<?php
/**
 * "Has the admin team opened this yet?" for applications and contact enquiries.
 *
 * Header bell + side-menu badges count items with no row in `admin_seen`
 * (migration 2026-11-05_admin_seen.sql). Opening an application
 * (admin_view_application.php) or an enquiry (Contact inbox reader) marks it
 * seen for the whole team, so the alert disappears everywhere.
 *
 * Until the migration has run, counts fall back to the old "last 7 days" rule.
 * Queries are plain anti-joins (no temp tables on this MariaDB).
 */
require_once __DIR__ . '/contact_inbox.php';

function zfms_seen_ready(mysqli $conn): bool
{
    static $ready = null;
    if ($ready === null) {
        $ready = false;
        if ($res = @$conn->query('SELECT * FROM admin_seen LIMIT 0')) {   // metadata probe
            $ready = true;
            $res->close();
        }
    }
    return $ready;
}

/** Mark one item seen (idempotent). $kind 'app' | 'contact'. */
function zfms_seen_mark(mysqli $conn, string $kind, string $itemId, int $adminId): bool
{
    if (!zfms_seen_ready($conn) || !in_array($kind, ['app', 'contact'], true) || $itemId === '') {
        return false;
    }
    $stmt = $conn->prepare('INSERT IGNORE INTO admin_seen (kind, item_id, seen_by) VALUES (?, ?, ?)');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('ssi', $kind, $itemId, $adminId);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

/* ------------------------------------------------------------ Applications */

/** Applications nobody on the team has opened yet. */
function zfms_unseen_apps_count(mysqli $conn): int
{
    $sql = zfms_seen_ready($conn)
        ? "SELECT COUNT(*) FROM student_applications a
           LEFT JOIN admin_seen s ON s.kind = 'app' AND s.item_id = CAST(a.id AS CHAR)
           WHERE s.item_id IS NULL"
        : 'SELECT COUNT(*) FROM student_applications WHERE submitted_at >= NOW() - INTERVAL 7 DAY';
    $n = 0;
    if ($res = @$conn->query($sql)) {
        $n = (int) $res->fetch_row()[0];
        $res->close();
    }
    return $n;
}

/** Newest unopened applications for the bell: id, first_name, last_name, course_name, admission_country, submitted_at. */
function zfms_unseen_apps_latest(mysqli $conn, int $limit = 3): array
{
    if (!zfms_seen_ready($conn)) {
        return [];
    }
    $rows = [];
    $sql = "SELECT a.id, a.first_name, a.last_name, a.course_name, a.admission_country, a.submitted_at
            FROM student_applications a
            LEFT JOIN admin_seen s ON s.kind = 'app' AND s.item_id = CAST(a.id AS CHAR)
            WHERE s.item_id IS NULL
            ORDER BY a.submitted_at DESC, a.id DESC
            LIMIT " . max(1, $limit);
    if ($res = @$conn->query($sql)) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
        $res->close();
    }
    return $rows;
}

/** [application id => true] for every unopened application (for "New" markers in lists). */
function zfms_unseen_app_ids(mysqli $conn): array
{
    $ids = [];
    if (zfms_seen_ready($conn) && ($res = @$conn->query(
        "SELECT a.id FROM student_applications a
         LEFT JOIN admin_seen s ON s.kind = 'app' AND s.item_id = CAST(a.id AS CHAR)
         WHERE s.item_id IS NULL"))) {
        while ($r = $res->fetch_row()) {
            $ids[(int) $r[0]] = true;
        }
        $res->close();
    }
    return $ids;
}

/* -------------------------------------------------------- Contact enquiries */

/** [uid => true] for every unopened enquiry, across all contact forms. */
function zfms_unseen_contact_uids(mysqli $conn): array
{
    $uids = [];
    if (!zfms_seen_ready($conn)) {
        return $uids;
    }
    foreach (zfms_contact_sources($conn) as $code => $src) {
        $sql = "SELECT t.id FROM `{$src[0]}` t
                LEFT JOIN admin_seen s ON s.kind = 'contact' AND s.item_id = CONCAT('$code', t.id)
                WHERE s.item_id IS NULL";
        if ($res = @$conn->query($sql)) {
            while ($r = $res->fetch_row()) {
                $uids[$code . $r[0]] = true;
            }
            $res->close();
        }
    }
    return $uids;
}

/** Unopened enquiries (falls back to "last 7 days" before the migration). */
function zfms_unseen_contact_count(mysqli $conn): int
{
    return zfms_seen_ready($conn)
        ? count(zfms_unseen_contact_uids($conn))
        : zfms_contact_count($conn, 'NOW() - INTERVAL 7 DAY');
}
