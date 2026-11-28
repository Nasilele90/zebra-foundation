<?php
/**
 * Shared, index-friendly student search used by the admin recipient picker
 * (ajax_search_students.php) and the bulk-send handler (Admin_send_massages.php).
 * Both must filter identically so "select all matching" sends to exactly
 * what the admin saw.
 */
require_once __DIR__ . '/helpers.php';

/**
 * Build a WHERE fragment + bound params matching students by search text
 * (name/email/id, prefix-matched so indexes on first_name/last_name/email
 * can be used) and an application-status group. Never touches
 * student_applications — filters against the denormalized
 * users.latest_application_status instead.
 *
 * @return array{sql:string, types:string, params:array<int,mixed>}
 */
function za_student_filter_sql(int $excludeId, string $q, string $status): array
{
    $types   = 'i';
    $params  = [$excludeId];
    $clauses = ['id != ?'];

    $q = trim($q);
    if ($q !== '') {
        $tokens = array_slice(preg_split('/\s+/', $q) ?: [], 0, 4);
        foreach ($tokens as $tok) {
            $like = $tok . '%';
            $tokClauses = ['first_name LIKE ?', 'last_name LIKE ?', 'email LIKE ?'];
            $types .= 'sss';
            array_push($params, $like, $like, $like);
            if (ctype_digit($tok)) {
                $tokClauses[] = 'id = ?';
                $types .= 'i';
                $params[] = (int) $tok;
            }
            $clauses[] = '(' . implode(' OR ', $tokClauses) . ')';
        }
    }

    if ($status === '__none__') {
        $clauses[] = 'latest_application_status IS NULL';
    } elseif ($status !== '') {
        $clauses[] = 'latest_application_status = ?';
        $types   .= 's';
        $params[] = $status;
    }

    return ['sql' => implode(' AND ', $clauses), 'types' => $types, 'params' => $params];
}

/** Status values the recipient picker accepts, including the two pseudo-groups. */
function za_student_status_options(): array
{
    return array_merge([''], ['__none__'], zfms_app_statuses());
}

/**
 * Same idea as za_student_filter_sql(), for the payments admin's student
 * picker: matches name/email/phone/student-id prefixes. No status group
 * filter here — the caller ORs in an application-id match separately (a
 * single indexed PK lookup on student_applications, not a scan) since that
 * isn't a `users` column.
 *
 * @return array{sql:string, types:string, params:array<int,mixed>}
 */
function za_payment_student_filter_sql(int $excludeId, string $q): array
{
    $types   = 'i';
    $params  = [$excludeId];
    $clauses = ['id != ?'];

    $q = trim($q);
    if ($q !== '') {
        $tokens = array_slice(preg_split('/\s+/', $q) ?: [], 0, 4);
        foreach ($tokens as $tok) {
            $like = $tok . '%';
            $tokClauses = ['first_name LIKE ?', 'last_name LIKE ?', 'email LIKE ?', 'phone LIKE ?'];
            $types .= 'ssss';
            array_push($params, $like, $like, $like, $like);
            if (ctype_digit($tok)) {
                $tokClauses[] = 'id = ?';
                $types       .= 'i';
                $params[]     = (int) $tok;
            }
            $clauses[] = '(' . implode(' OR ', $tokClauses) . ')';
        }
    }

    return ['sql' => implode(' AND ', $clauses), 'types' => $types, 'params' => $params];
}

/**
 * Same idea again, for the bonafide certificate admin's student picker:
 * matches name/email/phone/student-id/country/passport-number prefixes.
 * Application-number is resolved by the caller (a single indexed PK lookup
 * on student_applications), same as the payments picker's application_id.
 *
 * @return array{sql:string, types:string, params:array<int,mixed>}
 */
function za_bonafide_student_filter_sql(int $excludeId, string $q): array
{
    $types   = 'i';
    $params  = [$excludeId];
    $clauses = ['id != ?'];

    $q = trim($q);
    if ($q !== '') {
        $tokens = array_slice(preg_split('/\s+/', $q) ?: [], 0, 4);
        foreach ($tokens as $tok) {
            $like = $tok . '%';
            $tokClauses = ['first_name LIKE ?', 'last_name LIKE ?', 'email LIKE ?', 'phone LIKE ?', 'country LIKE ?', 'passport_number LIKE ?'];
            $types .= 'ssssss';
            array_push($params, $like, $like, $like, $like, $like, $like);
            if (ctype_digit($tok)) {
                $tokClauses[] = 'id = ?';
                $types       .= 'i';
                $params[]     = (int) $tok;
            }
            $clauses[] = '(' . implode(' OR ', $tokClauses) . ')';
        }
    }

    return ['sql' => implode(' AND ', $clauses), 'types' => $types, 'params' => $params];
}
