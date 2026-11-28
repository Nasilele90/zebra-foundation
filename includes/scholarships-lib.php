<?php
/**
 * Zebra Foundation — scholarship platform library.
 *
 * ONE source of truth for scholarships: the admin-managed `scholarships`
 * table (+ scholarship_fields, scholarship_required_documents,
 * scholarship_attachments). Used by:
 *   - scholarships.php / apply.php            (public site)
 *   - zebra/student_scholarship.php, applications_sholarship.php (student portal)
 *   - zebra/admin_add_scholarship.php, admin_scholarship.php, scholarships_list.php (admin)
 *
 * Every query uses prepared statements; every column name that is ever
 * interpolated comes from the whitelist in zf_sch_spec().
 */

if (defined('ZF_SCH_LIB')) {
    return;
}
define('ZF_SCH_LIB', true);

const ZF_SCH_PER_PAGE    = 12;
const ZF_SCH_CLOSING_DAYS = 14;

/* =====================================================================
   Option lists (single place — forms, filters and validation share them)
   ===================================================================== */

function zf_sch_options(): array
{
    return [
        'levels'     => ['Diploma' => 'Diploma', 'Bachelor' => "Bachelor's", 'Masters' => "Master's", 'PhD' => 'PhD',
                         'Certificate' => 'Certificate / short course', 'Foundation' => 'Foundation', 'Any' => 'Any level'],
        'degree_groups' => ['undergraduate' => 'Undergraduate', 'postgraduate' => 'Postgraduate', 'doctoral' => 'Doctoral', 'short' => 'Short course / other'],
        'categories' => ['Government', 'University', 'Foundation / private', 'Corporate', 'International organisation', 'Zebra Foundation partner'],
        'types'      => ['Merit-based', 'Need-based', 'Country-specific', 'Subject-specific', 'Research', 'Exchange', 'Sports & arts', 'Other'],
        'funding'    => ['Fully funded', 'Partially funded', 'Tuition waiver', 'Stipend only', 'Other'],
        'modes'      => ['Full-time', 'Part-time', 'Online', 'Hybrid'],
        'tuition'    => ['full' => 'Full tuition', 'partial' => 'Partial tuition', 'none' => 'No tuition cover'],
        'currencies' => ['USD', 'EUR', 'GBP', 'INR', 'CAD', 'AUD', 'CNY', 'PLN', 'ZMW', 'ZAR', 'KES', 'NGN'],
        'genders'    => ['' => 'No restriction', 'female' => 'Women only', 'male' => 'Men only'],
        'doc_kinds'  => ['guidelines' => 'Official guidelines', 'brochure' => 'Brochure', 'form' => 'Application form', 'other' => 'Other document'],
        'states'     => ['open' => 'Open', 'closing' => 'Closing soon', 'upcoming' => 'Opening soon', 'closed' => 'Closed'],
    ];
}

/** Which degree group a study level belongs to. */
function zf_sch_degree_group(string $level): string
{
    return match ($level) {
        'Bachelor', 'Diploma', 'Foundation' => 'undergraduate',
        'Masters'                           => 'postgraduate',
        'PhD'                               => 'doctoral',
        default                             => 'short',
    };
}

/**
 * Column spec for the scholarships table: name => [type, max length / options, required].
 * Types: str, text, url, email, date, int, dec, enum, bool.
 * This list is the whitelist for every dynamic INSERT/UPDATE.
 */
function zf_sch_spec(): array
{
    $o = zf_sch_options();
    return [
        // Basic
        'title'                 => ['str', 255, true],
        'reference_number'      => ['str', 40, false],
        'university_name'       => ['str', 200, false],
        'country'               => ['str', 100, true],
        'city'                  => ['str', 100, false],
        'university_website'    => ['url', 500, false],
        'official_url'          => ['url', 500, false],
        'application_url'       => ['url', 500, false],
        'category'              => ['enum', $o['categories'], false],
        'scholarship_type'      => ['enum', $o['types'], false],
        'funding_type'          => ['enum', $o['funding'], false],
        'award_summary'         => ['str', 150, false],
        'study_type'            => ['enum', array_keys($o['levels']), true],
        // Content
        'overview'              => ['text', 2000, false],
        'description'           => ['text', 20000, true],
        'objectives'            => ['text', 10000, false],
        'benefits_description'  => ['text', 10000, false],
        'eligibility'           => ['text', 10000, false],
        'application_procedure' => ['text', 10000, false],
        'selection_criteria'    => ['text', 10000, false],
        'important_notes'       => ['text', 10000, false],
        'terms_conditions'      => ['text', 20000, false],
        // Academic
        'programmes'            => ['text', 5000, false],
        'study_mode'            => ['enum', $o['modes'], false],
        'duration'              => ['str', 60, false],
        'intake'                => ['str', 60, false],
        'start_date'            => ['date', 0, false],
        'academic_year'         => ['str', 20, false],
        'minimum_gpa'           => ['str', 40, false],
        'required_qualifications' => ['text', 5000, false],
        // Eligibility
        'eligible_nationalities'=> ['text', 5000, false],
        'minimum_age'           => ['int', [10, 100], false],
        'maximum_age'           => ['int', [10, 100], false],
        'gender_restriction'    => ['enum', ['female', 'male'], false],
        'english_requirements'  => ['text', 3000, false],
        'ielts_score'           => ['dec', [0, 9], false],
        'toefl_score'           => ['int', [0, 120], false],
        'other_language_tests'  => ['str', 255, false],
        'work_experience'       => ['str', 255, false],
        // Financial
        'tuition_coverage'      => ['enum', array_keys($o['tuition']), false],
        'tuition_coverage_percentage' => ['int', [0, 100], false],
        'monthly_stipend'       => ['dec', [0, 1e9], false],
        'annual_stipend'        => ['dec', [0, 1e9], false],
        'accommodation_allowance' => ['dec', [0, 1e9], false],
        'travel_allowance'      => ['dec', [0, 1e9], false],
        'health_insurance'      => ['str', 255, false],
        'research_allowance'    => ['dec', [0, 1e9], false],
        'books_allowance'       => ['dec', [0, 1e9], false],
        'other_benefits'        => ['text', 5000, false],
        'estimated_value'       => ['dec', [0, 1e12], false],
        'currency'              => ['enum', $o['currencies'], false],
        // Application
        'opening_date'          => ['date', 0, false],
        'deadline'              => ['date', 0, true],
        'interview_required'    => ['bool', 0, false],
        'contact_email'         => ['email', 190, false],
        'contact_information'   => ['text', 2000, false],
        // Publishing
        'status'                => ['enum', ['published', 'draft'], true],
        'is_featured'           => ['bool', 0, false],
        'is_fully_funded'       => ['bool', 0, false],
        'is_closed'             => ['bool', 0, false],
    ];
}

/* =====================================================================
   Display helpers
   ===================================================================== */

function zf_sch_h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/** Tidy an ALL-CAPS title ("STUDY IN INDIA  SCHOLARSHIPS" -> "Study In India Scholarships"). */
function zf_sch_title(?string $t): string
{
    $t = trim(preg_replace('/\s+/', ' ', (string) $t));
    if ($t !== '' && $t === mb_strtoupper($t) && preg_match('/[A-Z]{3}/', $t)) {
        $t = mb_convert_case(mb_strtolower($t), MB_CASE_TITLE);
    }
    return $t;
}

function zf_sch_country(?string $c): string
{
    $c = trim((string) $c);
    return in_array(strtolower($c), ['uk', 'usa', 'us', 'uae'], true) ? strtoupper($c) : mb_convert_case(mb_strtolower($c), MB_CASE_TITLE);
}

function zf_sch_level(?string $l): string
{
    return zf_sch_options()['levels'][(string) $l] ?? (string) $l;
}

/** "12,500" with currency code or symbol. */
function zf_sch_money($amount, ?string $currency = null): string
{
    if ($amount === null || $amount === '' || (float) $amount <= 0) {
        return '';
    }
    $sym = ['USD' => '$', 'EUR' => '€', 'GBP' => '£', 'INR' => '₹', 'CNY' => '¥'][(string) $currency] ?? '';
    $n = (float) $amount;
    $num = number_format($n, fmod($n, 1.0) === 0.0 ? 0 : 2);
    return $sym !== '' ? $sym . $num : trim(($currency ?: '') . ' ' . $num);
}

/** Lines of a list-style text field (bullets / numbering stripped). */
function zf_sch_lines(?string $text): array
{
    $out = [];
    foreach (preg_split('/\r\n|\r|\n|;/', (string) $text) as $line) {
        $line = trim(preg_replace('/^\s*(?:[-*•]|\d+[.)])\s*/u', '', $line));
        if ($line !== '') {
            $out[] = $line;
        }
    }
    return $out;
}

/** Comma/line separated list -> array. */
function zf_sch_list(?string $text): array
{
    return array_values(array_unique(array_filter(array_map('trim', preg_split('/[,\r\n;]+/', (string) $text)), 'strlen')));
}

/**
 * Safe "rich text": admins type lightweight Markdown (the form toolbar
 * inserts it). Everything is HTML-escaped FIRST, then a fixed set of
 * patterns is turned into tags — so no admin-entered HTML/JS can ever run.
 * Supports: ## heading, - bullets, 1. numbered, **bold**, *italic*,
 * [text](https://link), blank line = new paragraph.
 */
function zf_sch_rich(?string $text): string
{
    $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $text));
    if ($text === '') {
        return '';
    }
    $inline = static function (string $s): string {
        $s = zf_sch_h($s);
        $s = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $s);
        $s = preg_replace('/(?<![*\w])\*(?!\s)(.+?)(?<!\s)\*(?![*\w])/s', '<em>$1</em>', $s);
        // [label](https://url) — only http(s) links; the URL is already escaped
        return preg_replace_callback('/\[([^\]]{1,200})\]\((https?:\/\/[^\s)]{1,500})\)/', static function ($m) {
            return '<a href="' . $m[2] . '" target="_blank" rel="noopener noreferrer nofollow">' . $m[1] . '</a>';
        }, $s);
    };
    $html = '';
    $list = null;   // 'ul' | 'ol'
    $para = [];
    $flushPara = static function () use (&$para, &$html, $inline) {
        if ($para) {
            $html .= '<p>' . implode('<br>', array_map($inline, $para)) . '</p>';
            $para = [];
        }
    };
    $closeList = static function () use (&$list, &$html) {
        if ($list) {
            $html .= '</' . $list . '>';
            $list = null;
        }
    };
    foreach (explode("\n", $text) as $line) {
        $t = trim($line);
        if ($t === '') {
            $flushPara();
            $closeList();
            continue;
        }
        if (preg_match('/^#{2,3}\s+(.+)$/', $t, $m)) {
            $flushPara();
            $closeList();
            $html .= '<h4>' . $inline($m[1]) . '</h4>';
        } elseif (preg_match('/^[-*•]\s+(.+)$/u', $t, $m) || preg_match('/^(\d+)[.)]\s+(.+)$/', $t, $n)) {
            $flushPara();
            $want = isset($n[2]) && !isset($m[1]) ? 'ol' : 'ul';
            $item = $want === 'ol' ? $n[2] : $m[1];
            if ($list !== $want) {
                $closeList();
                $html .= '<' . $want . '>';
                $list = $want;
            }
            $html .= '<li>' . $inline($item) . '</li>';
            $m = $n = [];
        } else {
            $closeList();
            $para[] = $t;
        }
    }
    $flushPara();
    $closeList();
    return $html;
}

/** Plain-text excerpt (Markdown markers removed). */
function zf_sch_excerpt(?string $text, int $limit = 150): string
{
    $t = preg_replace(['/\[([^\]]+)\]\([^)]+\)/', '/[*#]+/', '/^\s*[-•]\s+/m', '/\s+/'], ['$1', '', '', ' '], (string) $text);
    $t = trim($t);
    if (mb_strlen($t) <= $limit) {
        return $t;
    }
    $cut = mb_substr($t, 0, $limit);
    $sp = mb_strrpos($cut, ' ');
    return rtrim(mb_substr($cut, 0, $sp !== false ? $sp : $limit), " ,.;:-—") . '…';
}

/**
 * Web path to a stored upload ("uploads/x.png", relative to zebra/).
 * $base: '' from inside zebra/, 'zebra/' from the site root.
 */
function zf_sch_media(?string $path, string $base): string
{
    $path = ltrim(trim((string) $path), '/');
    if ($path === '' || !preg_match('#^uploads/[A-Za-z0-9._/-]+$#', $path) || str_contains($path, '..')) {
        return '';
    }
    return is_file(dirname(__DIR__) . '/zebra/' . $path) ? $base . $path : '';
}

/* =====================================================================
   State: open / closing soon / opening soon / closed
   ===================================================================== */

/**
 * @return array{key:string,label:string,days:?int,can_apply:bool,tone:string}
 * can_apply also requires the scholarship to be published.
 */
function zf_sch_state(array $s): array
{
    $today = strtotime('today');
    $dl    = !empty($s['deadline']) ? strtotime((string) $s['deadline']) : false;
    $open  = !empty($s['opening_date']) ? strtotime((string) $s['opening_date']) : false;
    $days  = $dl !== false ? (int) round(($dl - $today) / 86400) : null;
    $pub   = ($s['status'] ?? '') === 'published';

    if (!empty($s['is_closed'])) {
        $r = ['key' => 'closed', 'label' => 'Closed', 'tone' => 'ink'];
    } elseif ($dl !== false && $dl < $today) {
        $r = ['key' => 'closed', 'label' => 'Closed', 'tone' => 'ink'];
    } elseif ($open !== false && $open > $today) {
        $r = ['key' => 'upcoming', 'label' => 'Opens ' . date('j M Y', $open), 'tone' => 'blue'];
    } elseif ($days !== null && $days <= ZF_SCH_CLOSING_DAYS) {
        $r = ['key' => 'closing', 'label' => $days === 0 ? 'Closes today' : $days . ' day' . ($days === 1 ? '' : 's') . ' left', 'tone' => $days <= 7 ? 'red' : 'amber'];
    } else {
        $r = ['key' => 'open', 'label' => 'Open', 'tone' => 'green'];
    }
    $r['days'] = $days;
    $r['can_apply'] = $pub && in_array($r['key'], ['open', 'closing'], true);
    return $r;
}

/** SQL fragments matching zf_sch_state() — keep the two in step. */
function zf_sch_state_sql(string $key, string $a = 's'): string
{
    $closing = (int) ZF_SCH_CLOSING_DAYS;
    $isOpen = "$a.is_closed = 0 AND $a.deadline >= CURDATE() AND ($a.opening_date IS NULL OR $a.opening_date <= CURDATE())";
    return match ($key) {
        'open'     => "($isOpen)",
        'closing'  => "($isOpen AND $a.deadline <= CURDATE() + INTERVAL $closing DAY)",
        'upcoming' => "($a.is_closed = 0 AND $a.deadline >= CURDATE() AND $a.opening_date > CURDATE())",
        'closed'   => "($a.is_closed = 1 OR $a.deadline < CURDATE())",
        default    => '1=1',
    };
}

/* =====================================================================
   Reading
   ===================================================================== */

/** Attach fields / documents / attachments to the given rows (keyed by id). */
function zf_sch_attach(mysqli $conn, array $rows, bool $full = false): array
{
    if (!$rows) {
        return $rows;
    }
    $byId = [];
    foreach ($rows as $r) {
        $r['fields'] = [];
        if ($full) {
            $r['documents'] = [];
            $r['attachments'] = [];
        }
        $byId[(int) $r['id']] = $r;
    }
    $ids = array_keys($byId);
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));

    $stmt = $conn->prepare("SELECT scholarship_id, field_name FROM scholarship_fields WHERE scholarship_id IN ($in) ORDER BY field_name");
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $f) {
        $byId[(int) $f['scholarship_id']]['fields'][] = $f['field_name'];
    }
    $stmt->close();

    if ($full) {
        $stmt = $conn->prepare("SELECT scholarship_id, document_name, is_mandatory FROM scholarship_required_documents WHERE scholarship_id IN ($in) ORDER BY sort_order, id");
        $stmt->bind_param($types, ...$ids);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $d) {
            $byId[(int) $d['scholarship_id']]['documents'][] = $d;
        }
        $stmt->close();

        $stmt = $conn->prepare("SELECT id, scholarship_id, kind, label, file_path, original_name FROM scholarship_attachments WHERE scholarship_id IN ($in) ORDER BY id");
        $stmt->bind_param($types, ...$ids);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $a) {
            $byId[(int) $a['scholarship_id']]['attachments'][] = $a;
        }
        $stmt->close();
    }
    return array_values($byId);
}

/**
 * One scholarship with all related data.
 * Accepts the current id, or an old public-site id (scholarshipss.id) that
 * the migration mapped onto this record — so apply.php?id=10 keeps working.
 * $publishedOnly: hide drafts (public/student views). Admin preview passes false.
 */
function zf_sch_find(mysqli $conn, int $id, bool $publishedOnly = true): ?array
{
    if ($id <= 0) {
        return null;
    }
    $pub = $publishedOnly ? " AND status = 'published'" : '';
    foreach (['id', 'legacy_public_id'] as $col) {   // fixed column names, not user input
        $stmt = $conn->prepare("SELECT * FROM scholarships WHERE $col = ?$pub LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row) {
            return zf_sch_attach($conn, [$row], true)[0];
        }
    }
    return null;
}

/** Normalise filter input (from $_GET) into a known-good array. */
function zf_sch_filters(array $in): array
{
    $o = zf_sch_options();
    $s = static fn($k, $max = 120) => mb_substr(trim((string) (is_string($in[$k] ?? null) ? $in[$k] : '')), 0, $max);
    $f = [
        'q'          => $s('q', 100),
        'country'    => $s('country', 100),
        'university' => $s('university', 200),
        'level'      => $s('level', 20),
        'degree'     => $s('degree', 20),
        'mode'       => $s('mode', 20),
        'field'      => $s('field', 120),
        'category'   => $s('category', 60),
        'funding'    => $s('funding', 40),
        'fully'      => !empty($in['fully']) ? 1 : 0,
        'featured'   => !empty($in['featured']) ? 1 : 0,
        'status'     => $s('status', 10),
        'before'     => $s('before', 10),
        'sort'       => $s('sort', 12),
    ];
    if (!isset($o['levels'][$f['level']]))          $f['level'] = '';
    if (!isset($o['degree_groups'][$f['degree']]))  $f['degree'] = '';
    if (!in_array($f['mode'], $o['modes'], true))   $f['mode'] = '';
    if (!in_array($f['category'], $o['categories'], true)) $f['category'] = '';
    if (!in_array($f['funding'], $o['funding'], true))     $f['funding'] = '';
    if (!isset($o['states'][$f['status']]) && $f['status'] !== 'available') $f['status'] = '';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['before'])) $f['before'] = '';
    if (!in_array($f['sort'], ['recommended', 'deadline', 'newest', 'value', 'title'], true)) $f['sort'] = 'recommended';
    return $f;
}

/**
 * Search published scholarships.
 * @return array{rows:array,total:int,page:int,pages:int,per:int}
 */
function zf_sch_search(mysqli $conn, array $f, int $page = 1, int $per = ZF_SCH_PER_PAGE): array
{
    $where = ["s.status = 'published'"];
    $types = '';
    $params = [];
    $add = static function (string $sql, string $t = '', array $p = []) use (&$where, &$types, &$params) {
        $where[] = $sql;
        $types .= $t;
        array_push($params, ...$p);
    };

    if ($f['q'] !== '') {
        $like = '%' . addcslashes($f['q'], '%_\\') . '%';
        $add('(s.title LIKE ? OR s.university_name LIKE ? OR s.country LIKE ? OR s.city LIKE ? OR s.overview LIKE ? OR s.description LIKE ?
               OR EXISTS (SELECT 1 FROM scholarship_fields sf WHERE sf.scholarship_id = s.id AND sf.field_name LIKE ?))',
             'sssssss', array_fill(0, 7, $like));
    }
    if ($f['country'] !== '')    $add('s.country = ?', 's', [$f['country']]);
    if ($f['university'] !== '') $add('s.university_name = ?', 's', [$f['university']]);
    if ($f['level'] !== '')      $add('s.study_type = ?', 's', [$f['level']]);
    if ($f['degree'] !== '') {
        $levels = array_keys(array_filter(zf_sch_options()['levels'], static fn($l, $k) => zf_sch_degree_group($k) === $f['degree'], ARRAY_FILTER_USE_BOTH));
        $add('s.study_type IN (' . implode(',', array_fill(0, count($levels), '?')) . ')', str_repeat('s', count($levels)), $levels);
    }
    if ($f['mode'] !== '')       $add('s.study_mode = ?', 's', [$f['mode']]);
    if ($f['field'] !== '')      $add('EXISTS (SELECT 1 FROM scholarship_fields sf2 WHERE sf2.scholarship_id = s.id AND sf2.field_name = ?)', 's', [$f['field']]);
    if ($f['category'] !== '')   $add('s.category = ?', 's', [$f['category']]);
    if ($f['funding'] !== '')    $add('s.funding_type = ?', 's', [$f['funding']]);
    if ($f['fully'])             $add("(s.is_fully_funded = 1 OR s.funding_type = 'Fully funded')");
    if ($f['featured'])          $add('s.is_featured = 1');
    if ($f['status'] === 'available') {
        $add('(' . zf_sch_state_sql('open') . ' OR ' . zf_sch_state_sql('upcoming') . ')');
    } elseif ($f['status'] !== '') {
        $add(zf_sch_state_sql($f['status']));
    }
    if ($f['before'] !== '')     $add('s.deadline <= ?', 's', [$f['before']]);

    $w = implode(' AND ', $where);
    $closedFirst = 'CASE WHEN ' . zf_sch_state_sql('closed') . ' THEN 1 ELSE 0 END';
    $order = match ($f['sort']) {
        'deadline' => "$closedFirst, s.deadline ASC, s.id DESC",
        'newest'   => 's.created_at DESC, s.id DESC',
        'value'    => "$closedFirst, s.estimated_value IS NULL, s.estimated_value DESC, s.deadline ASC",
        'title'    => 's.title ASC',
        default    => "$closedFirst, s.is_featured DESC, s.is_fully_funded DESC, s.deadline ASC, s.id DESC",
    };

    $stmt = $conn->prepare("SELECT COUNT(*) FROM scholarships s WHERE $w");
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $total = (int) $stmt->get_result()->fetch_row()[0];
    $stmt->close();

    $pages = max(1, (int) ceil($total / max(1, $per)));
    $page  = max(1, min($page, $pages));
    $off   = ($page - 1) * $per;

    $stmt = $conn->prepare("SELECT s.* FROM scholarships s WHERE $w ORDER BY $order LIMIT " . (int) $per . ' OFFSET ' . (int) $off);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return ['rows' => zf_sch_attach($conn, $rows), 'total' => $total, 'page' => $page, 'pages' => $pages, 'per' => $per];
}

/** Values that actually exist on published scholarships (for filter dropdowns). */
function zf_sch_facets(mysqli $conn): array
{
    $out = ['countries' => [], 'universities' => [], 'fields' => [], 'categories' => [], 'funding' => [], 'levels' => [], 'modes' => []];
    $q = [
        'countries'    => "SELECT DISTINCT country FROM scholarships WHERE status='published' AND country <> '' ORDER BY country",
        'universities' => "SELECT DISTINCT university_name FROM scholarships WHERE status='published' AND university_name <> '' ORDER BY university_name",
        'categories'   => "SELECT DISTINCT category FROM scholarships WHERE status='published' AND category <> '' ORDER BY category",
        'funding'      => "SELECT DISTINCT funding_type FROM scholarships WHERE status='published' AND funding_type <> '' ORDER BY funding_type",
        'levels'       => "SELECT DISTINCT study_type FROM scholarships WHERE status='published' ORDER BY study_type",
        'modes'        => "SELECT DISTINCT study_mode FROM scholarships WHERE status='published' AND study_mode <> '' ORDER BY study_mode",
        'fields'       => "SELECT DISTINCT f.field_name FROM scholarship_fields f JOIN scholarships s ON s.id = f.scholarship_id WHERE s.status='published' ORDER BY f.field_name",
    ];
    foreach ($q as $k => $sql) {
        if ($res = $conn->query($sql)) {
            while ($r = $res->fetch_row()) {
                $out[$k][] = (string) $r[0];
            }
            $res->free();
        }
    }
    return $out;
}

/** Number of applications per scholarship id. */
function zf_sch_app_counts(mysqli $conn): array
{
    $out = [];
    if ($res = $conn->query('SELECT scholarship_id, COUNT(*) n FROM student_applications WHERE scholarship_id IS NOT NULL GROUP BY scholarship_id')) {
        while ($r = $res->fetch_assoc()) {
            $out[(int) $r['scholarship_id']] = (int) $r['n'];
        }
        $res->free();
    }
    return $out;
}

/**
 * Light eligibility indicators for a signed-in student (age + nationality).
 * @return array<int,array{ok:?bool,text:string}>  ok=null means "check yourself"
 */
function zf_sch_eligibility_hints(array $s, ?array $student): array
{
    $hints = [];
    if (!$student) {
        return $hints;
    }
    $min = $s['minimum_age'] !== null && $s['minimum_age'] !== '' ? (int) $s['minimum_age'] : null;
    $max = $s['maximum_age'] !== null && $s['maximum_age'] !== '' ? (int) $s['maximum_age'] : null;
    if (($min || $max) && !empty($student['dob']) && ($dob = strtotime((string) $student['dob']))) {
        $age = (int) floor((time() - $dob) / 31556926);
        $ok  = (!$min || $age >= $min) && (!$max || $age <= $max);
        $range = $min && $max ? "{$min}–{$max}" : ($min ? "{$min}+" : "up to {$max}");   // braces: PHP would read "–" as part of the variable name
        $hints[] = ['ok' => $ok, 'text' => ($ok ? 'Your age (' . $age . ') fits' : 'Your age (' . $age . ') is outside') . ' the ' . $range . ' age range'];
    }
    $nats = zf_sch_list($s['eligible_nationalities'] ?? '');
    $country = trim((string) ($student['country'] ?? ''));
    if ($nats && $country !== '') {
        $all = (bool) array_filter($nats, static fn($n) => preg_match('/^(all|any|worldwide|international)/i', $n));
        $ok  = $all || (bool) array_filter($nats, static fn($n) => strcasecmp($n, $country) === 0);
        $hints[] = ['ok' => $ok ? true : null, 'text' => $ok ? 'Open to applicants from ' . $country : 'Check whether ' . $country . ' nationals are eligible'];
    }
    return $hints;
}

/* =====================================================================
   Writing (admin)
   ===================================================================== */

/**
 * Validate a submitted admin form. Returns [data, errors]; data holds only
 * whitelisted columns with typed values (null for empty optional fields).
 */
function zf_sch_from_post(array $post): array
{
    $data = [];
    $errors = [];
    $labels = ['study_type' => 'Degree level', 'tuition_coverage_percentage' => 'Tuition coverage %', 'ielts_score' => 'IELTS score', 'toefl_score' => 'TOEFL score'];
    foreach (zf_sch_spec() as $col => [$type, $rule, $req]) {
        $raw = $post[$col] ?? null;
        $raw = is_string($raw) ? trim($raw) : ($type === 'bool' ? $raw : '');
        $label = $labels[$col] ?? ucfirst(str_replace('_', ' ', $col));
        if ($type === 'bool') {
            $data[$col] = !empty($raw) ? 1 : 0;
            continue;
        }
        if ($raw === '' || $raw === null) {
            if ($req) {
                $errors[$col] = $label . ' is required.';
            }
            $data[$col] = in_array($type, ['text'], true) && in_array($col, ['description', 'eligibility'], true) ? '' : null;
            continue;
        }
        switch ($type) {
            case 'str':
            case 'text':
                $raw = str_replace("\0", '', $raw);
                if (mb_strlen($raw) > $rule) {
                    $errors[$col] = $label . ' is too long (max ' . $rule . ' characters).';
                }
                if ($type === 'str') {
                    $raw = preg_replace('/[\r\n]+/', ' ', $raw);
                }
                $data[$col] = $raw;
                break;
            case 'url':
                if (preg_match('~^[a-z][a-z0-9+.\-]*:~i', $raw) && !preg_match('~^https?://~i', $raw)) {
                    $errors[$col] = $label . ' must start with http:// or https://.';   // no ftp:, javascript:, data: …
                    $data[$col] = $raw;
                    break;
                }
                if (!preg_match('#^https?://#i', $raw)) {
                    $raw = 'https://' . $raw;
                }
                if (mb_strlen($raw) > $rule || !filter_var($raw, FILTER_VALIDATE_URL) || !preg_match('~^https?://[^\s/$.?#][^\s]*$~i', $raw)) {
                    $errors[$col] = $label . ' must be a valid web address (https://…).';
                }
                $data[$col] = $raw;
                break;
            case 'email':
                if (!filter_var($raw, FILTER_VALIDATE_EMAIL) || mb_strlen($raw) > $rule) {
                    $errors[$col] = $label . ' must be a valid email address.';
                }
                $data[$col] = $raw;
                break;
            case 'date':
                $d = DateTime::createFromFormat('Y-m-d', $raw);
                if (!$d || $d->format('Y-m-d') !== $raw) {
                    $errors[$col] = $label . ' must be a valid date.';
                }
                $data[$col] = $raw;
                break;
            case 'int':
                if (!preg_match('/^\d+$/', $raw) || (int) $raw < $rule[0] || (int) $raw > $rule[1]) {
                    $errors[$col] = $label . ' must be a whole number between ' . $rule[0] . ' and ' . $rule[1] . '.';
                }
                $data[$col] = (int) $raw;
                break;
            case 'dec':
                $raw = str_replace([',', ' '], '', $raw);
                if (!is_numeric($raw) || (float) $raw < $rule[0] || (float) $raw > $rule[1]) {
                    $errors[$col] = $label . ' must be a number between ' . $rule[0] . ' and ' . (int) $rule[1] . '.';
                }
                $data[$col] = (string) round((float) $raw, 2);
                break;
            case 'enum':
                if (!in_array($raw, $rule, true)) {
                    $errors[$col] = 'Choose a valid ' . strtolower($label) . '.';
                }
                $data[$col] = $raw;
                break;
        }
    }
    // Cross-field rules
    if (empty($errors['minimum_age']) && empty($errors['maximum_age'])
        && $data['minimum_age'] !== null && $data['maximum_age'] !== null && $data['minimum_age'] > $data['maximum_age']) {
        $errors['maximum_age'] = 'Maximum age must be greater than the minimum age.';
    }
    if (empty($errors['opening_date']) && empty($errors['deadline'])
        && $data['opening_date'] !== null && $data['deadline'] !== null && $data['opening_date'] > $data['deadline']) {
        $errors['opening_date'] = 'The opening date must be on or before the deadline.';
    }
    if (($data['funding_type'] ?? null) === 'Fully funded') {
        $data['is_fully_funded'] = 1;
    }
    if (($data['tuition_coverage'] ?? null) === 'full' && $data['tuition_coverage_percentage'] === null) {
        $data['tuition_coverage_percentage'] = 100;
    }
    if ($data['reference_number'] !== null && !preg_match('/^[A-Za-z0-9._\/-]{3,40}$/', $data['reference_number'])) {
        $errors['reference_number'] = 'Reference ID may use letters, numbers, dot, dash, slash and underscore (3–40 characters).';
    }

    // Related lists
    $fields = array_slice(array_map(static fn($x) => mb_substr($x, 0, 120), zf_sch_list((string) ($post['fields_of_study'] ?? ''))), 0, 60);
    $docs = [];
    foreach (array_slice(zf_sch_lines((string) ($post['required_documents'] ?? '')), 0, 40) as $line) {
        $optional = (bool) preg_match('/\((optional)\)\s*$/i', $line);
        $docs[] = ['name' => mb_substr(trim(preg_replace('/\((optional)\)\s*$/i', '', $line)), 0, 200), 'mandatory' => $optional ? 0 : 1];
    }
    return [$data, $errors, $fields, $docs];
}

function zf_sch_slug(string $title, int $id): string
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $title), '-'));
    return mb_substr($s !== '' ? $s : 'scholarship', 0, 150) . '-' . $id;
}

/**
 * Insert or update a scholarship plus its related lists, in one transaction.
 * @return int the scholarship id
 * @throws mysqli_sql_exception on DB errors (e.g. duplicate reference number)
 */
function zf_sch_save(mysqli $conn, array $data, array $fields, array $docs, ?int $id, string $adminEmail, array $media = []): int
{
    $cols = array_keys(zf_sch_spec());
    foreach ($media as $k => $v) {           // image_path / university_logo / banner_image
        if (in_array($k, ['image_path', 'university_logo', 'banner_image'], true)) {
            $cols[] = $k;
            $data[$k] = $v;
        }
    }
    $types = '';
    $vals = [];
    foreach ($cols as $c) {
        $v = $data[$c] ?? null;
        $types .= is_int($v) ? 'i' : 's';
        $vals[] = $v;
    }

    // Exceptions inside the transaction so any failure rolls everything back.
    // (Called from the admin console, whose connection runs with reporting off —
    //  that mode is restored in `finally`.)
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->begin_transaction();
    try {
        if ($id) {
            $set = implode(', ', array_map(static fn($c) => "`$c` = ?", $cols));
            $stmt = $conn->prepare("UPDATE scholarships SET $set WHERE id = ?");
            $types2 = $types . 'i';
            $vals[] = $id;
            $stmt->bind_param($types2, ...$vals);
            $stmt->execute();
            $stmt->close();
        } else {
            $cols[] = 'published_by';
            $vals[] = $adminEmail;
            $types .= 's';
            $list = implode(', ', array_map(static fn($c) => "`$c`", $cols));
            $qs = implode(', ', array_fill(0, count($cols), '?'));
            $stmt = $conn->prepare("INSERT INTO scholarships ($list, created_at) VALUES ($qs, NOW())");
            $stmt->bind_param($types, ...$vals);
            $stmt->execute();
            $id = (int) $conn->insert_id;
            $stmt->close();
        }

        // Defaults that need the id
        $slug = zf_sch_slug((string) $data['title'], $id);
        $ref  = 'ZF-SCH-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
        $stmt = $conn->prepare("UPDATE scholarships SET slug = ?, reference_number = COALESCE(NULLIF(reference_number, ''), ?) WHERE id = ?");
        $stmt->bind_param('ssi', $slug, $ref, $id);
        $stmt->execute();
        $stmt->close();

        // Fields of study
        $stmt = $conn->prepare('DELETE FROM scholarship_fields WHERE scholarship_id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        if ($fields) {
            $stmt = $conn->prepare('INSERT IGNORE INTO scholarship_fields (scholarship_id, field_name) VALUES (?, ?)');
            foreach ($fields as $f) {
                $stmt->bind_param('is', $id, $f);
                $stmt->execute();
            }
            $stmt->close();
        }

        // Required documents
        $stmt = $conn->prepare('DELETE FROM scholarship_required_documents WHERE scholarship_id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        if ($docs) {
            $stmt = $conn->prepare('INSERT INTO scholarship_required_documents (scholarship_id, document_name, is_mandatory, sort_order) VALUES (?, ?, ?, ?)');
            foreach ($docs as $i => $d) {
                $stmt->bind_param('isii', $id, $d['name'], $d['mandatory'], $i);
                $stmt->execute();
            }
            $stmt->close();
        }
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    } finally {
        mysqli_report(MYSQLI_REPORT_OFF);
    }
    return $id;
}

/** Safe-delete a stored upload that belongs to scholarships (path relative to zebra/). */
function zf_sch_unlink(?string $path): void
{
    $path = ltrim(trim((string) $path), '/');
    if ($path === '' || !preg_match('#^uploads/[A-Za-z0-9._/-]+$#', $path) || str_contains($path, '..')) {
        return;
    }
    $abs = dirname(__DIR__) . '/zebra/' . $path;
    if (is_file($abs)) {
        @unlink($abs);
    }
}

/** Copy a stored upload to a fresh random name (used when duplicating). */
function zf_sch_copy_file(?string $path): ?string
{
    $path = ltrim(trim((string) $path), '/');
    if ($path === '' || !preg_match('#^uploads/[A-Za-z0-9._/-]+$#', $path) || str_contains($path, '..')) {
        return null;
    }
    $abs = dirname(__DIR__) . '/zebra/' . $path;
    if (!is_file($abs)) {
        return null;
    }
    $new = dirname($path) . '/copy_' . bin2hex(random_bytes(8)) . '.' . strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return @copy($abs, dirname(__DIR__) . '/zebra/' . $new) ? $new : null;
}
