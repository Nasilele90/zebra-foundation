<?php
/**
 * Header search ("command palette") — shared server-side helpers.
 * Used by ajax_global_search.php (admin) and ajax_student_search.php (student).
 *
 * Matching: the query is split into words; EVERY word must appear in at
 * least one of a group's fields (so "mubiana india" finds a student called
 * Mubiana whose application is for India). LIKE wildcards in user input are
 * escaped. Everything is a read-only prepared statement with a small LIMIT,
 * because this runs on every keystroke.
 */

const ZGS_PER_GROUP = 5;

/** Words of the query (max 5, each 1–60 chars). */
function zgs_terms(string $q): array
{
    $q = trim(preg_replace('/\s+/u', ' ', $q));
    if ($q === '') {
        return [];
    }
    $terms = array_slice(array_unique(explode(' ', mb_strtolower($q))), 0, 5);
    return array_values(array_filter(array_map(fn ($t) => mb_substr(ltrim($t, '#'), 0, 60), $terms), fn ($t) => $t !== ''));
}

/**
 * "(f1 LIKE ? OR f2 LIKE ?) AND (f1 LIKE ? OR f2 LIKE ?)" for every term.
 * $fields are trusted SQL expressions (never user input).
 */
function zgs_match(array $fields, array $terms, string &$types, array &$params): string
{
    $and = [];
    foreach ($terms as $t) {
        $like = '%' . addcslashes($t, '\\%_') . '%';
        $or = [];
        foreach ($fields as $f) {
            $or[] = "$f LIKE ?";
            $types .= 's';
            $params[] = $like;
        }
        $and[] = '(' . implode(' OR ', $or) . ')';
    }
    return $and ? implode(' AND ', $and) : '1=0';
}

/** Run a prepared SELECT and return all rows ([] on any error). */
function zgs_rows(mysqli $conn, string $sql, string $types, array $params): array
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log('global search prepare failed: ' . $conn->error);
        return [];
    }
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $rows = [];
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
    }
    $stmt->close();
    return $rows;
}

/** Initials for an avatar bubble. */
function zgs_initials(string $first, string $last = ''): string
{
    $s = mb_strtoupper(mb_substr(trim($first), 0, 1) . mb_substr(trim($last), 0, 1));
    return $s !== '' ? $s : '?';
}

/** Short, single-line excerpt around the first matching term. */
function zgs_excerpt(string $text, array $terms, int $len = 90): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $text));
    $lower = mb_strtolower($text);
    $pos = 0;
    foreach ($terms as $t) {
        $p = mb_strpos($lower, $t);
        if ($p !== false) {
            $pos = $p;
            break;
        }
    }
    $start = max(0, $pos - 25);
    $out = mb_substr($text, $start, $len);
    return ($start > 0 ? '…' : '') . $out . (mb_strlen($text) > $start + $len ? '…' : '');
}

/** Status text -> badge tone used by the UI. */
function zgs_tone(string $status): string
{
    $s = mb_strtolower($status);
    foreach (['green' => ['accept', 'paid', 'complet', 'publish', 'open', 'approv', 'issued', 'offer', 'visa'],
              'red'   => ['reject', 'declin', 'fail', 'cancel', 'closed', 'expired'],
              'amber' => ['pending', 'review', 'submit', 'process', 'draft', 'wait']] as $tone => $words) {
        foreach ($words as $w) {
            if (str_contains($s, $w)) {
                return $tone;
            }
        }
    }
    return 'grey';
}

/** Send the JSON response and stop. */
function zgs_respond(string $q, array $groups, float $t0): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'q'      => $q,
        'groups' => array_values(array_filter($groups, fn ($g) => !empty($g['items']))),
        'ms'     => (int) round((microtime(true) - $t0) * 1000),
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
