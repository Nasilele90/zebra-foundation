<?php
/**
 * Scholarship details renderer (sections A–F), shared by apply.php and the
 * student portal (zebra/student_scholarship.php?id=…). Styles: assets/css/zf-scholarships.css
 *
 * Every value is escaped; long-form text goes through zf_sch_rich() (escape-first).
 */
require_once __DIR__ . '/scholarships-lib.php';

/**
 * @param array $s    scholarship row from zf_sch_find()
 * @param array $opt  media_base ('zebra/' | ''), file_url (attachment gate URL),
 *                    hints (zf_sch_eligibility_hints), apply_html (CTA markup for the hero)
 */
function zf_sch_details_html(array $s, array $opt = []): string
{
    $h     = 'zf_sch_h';
    $base  = $opt['media_base'] ?? '';
    $fileU = $opt['file_url'] ?? 'scholarship_file.php';
    $st    = zf_sch_state($s);
    $cur   = $s['currency'] ?: '';
    $title = zf_sch_title($s['title']);
    $banner = zf_sch_media($s['banner_image'] ?? '', $base) ?: zf_sch_media($s['image_path'] ?? '', $base);
    $logo   = zf_sch_media($s['university_logo'] ?? '', $base);
    $place  = trim(implode(', ', array_filter([trim((string) $s['city']), zf_sch_country($s['country'])])), ', ');

    $link = static function (?string $url, string $label = '') use ($h): string {
        $url = trim((string) $url);
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            return '';
        }
        $text = $label !== '' ? $label : preg_replace('#^https?://(www\.)?#i', '', rtrim($url, '/'));
        return '<a href="' . $h($url) . '" target="_blank" rel="noopener noreferrer nofollow">' . $h(mb_strimwidth($text, 0, 60, '…')) . ' <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></a>';
    };
    $date = static fn($d) => !empty($d) && ($t = strtotime((string) $d)) ? date('j F Y', $t) : '';
    $rows = static function (array $pairs) use ($h): string {
        $out = '';
        foreach ($pairs as [$icon, $label, $value, $raw]) {
            if ($value === '' || $value === null) {
                continue;
            }
            $out .= '<div class="zsd-kv"><dt><i class="fas ' . $icon . '" aria-hidden="true"></i>' . $h($label) . '</dt><dd>' . ($raw ? $value : $h($value)) . '</dd></div>';
        }
        return $out !== '' ? '<dl class="zsd-kvs">' . $out . '</dl>' : '';
    };
    $prose = static function (string $heading, ?string $text): string {
        $html = zf_sch_rich($text);
        return $html !== '' ? '<div class="zsd-prose"><h3>' . zf_sch_h($heading) . '</h3>' . $html . '</div>' : '';
    };
    $chips = static fn(array $items, string $cls = '') => $items
        ? '<ul class="zsd-chips ' . $cls . '">' . implode('', array_map(static fn($i) => '<li>' . zf_sch_h($i) . '</li>', $items)) . '</ul>' : '';

    /* ---------- Hero ---------- */
    $badges = '';
    if (!empty($s['is_featured']))     $badges .= '<span class="zsd-badge zsd-badge--feat"><i class="fas fa-star" aria-hidden="true"></i> Featured</span>';
    if (!empty($s['is_fully_funded'])) $badges .= '<span class="zsd-badge zsd-badge--full"><i class="fas fa-circle-check" aria-hidden="true"></i> Fully funded</span>';
    elseif (!empty($s['funding_type'])) $badges .= '<span class="zsd-badge">' . $h($s['funding_type']) . '</span>';
    $badges .= '<span class="zsd-badge zsd-state zsd-state--' . $st['tone'] . '"><span class="zsd-dot" aria-hidden="true"></span>' . $h($st['label']) . '</span>';

    $award = trim((string) ($s['award_summary'] ?? ''));
    if ($award === '' && !empty($s['estimated_value'])) $award = 'Worth up to ' . zf_sch_money($s['estimated_value'], $cur);
    if ($award === '' && ($s['tuition_coverage'] ?? '') === 'full') $award = '100% tuition covered';

    $facts = [
        ['fa-calendar-xmark', 'Deadline', $date($s['deadline'])],
        ['fa-user-graduate', 'Level', zf_sch_level($s['study_type'])],
        ['fa-sack-dollar', 'Award', $award],
        ['fa-clock', 'Duration', (string) ($s['duration'] ?? '')],
    ];
    $factHtml = '';
    foreach ($facts as [$i, $l, $v]) {
        if ($v !== '') $factHtml .= '<div class="zsd-fact"><i class="fas ' . $i . '" aria-hidden="true"></i><span>' . $h($l) . '</span><b>' . $h($v) . '</b></div>';
    }

    $html  = '<article class="zsd" itemscope itemtype="https://schema.org/Grant">';
    $html .= '<div role="banner" class="zsd-hero' . ($banner ? ' has-banner' : '') . '">';
    if ($banner) $html .= '<img class="zsd-hero__bg" src="' . $h($banner) . '" alt="" loading="eager">';
    $html .= '<div class="zsd-hero__inner">';
    $html .= '<div class="zsd-hero__top">' . ($logo ? '<img class="zsd-logo" src="' . $h($logo) . '" alt="' . $h($s['university_name'] ?: 'Institution') . ' logo">' : '<span class="zsd-logo zsd-logo--icon" aria-hidden="true"><i class="fas fa-building-columns"></i></span>')
           . '<div class="zsd-badges">' . $badges . '</div></div>';
    $html .= '<h1 class="zsd-title" itemprop="name">' . $h($title) . '</h1>';
    $sub = array_filter([trim((string) $s['university_name']), $place]);
    if ($sub) $html .= '<p class="zsd-sub"><i class="fas fa-location-dot" aria-hidden="true"></i> ' . $h(implode(' · ', $sub)) . '</p>';
    $html .= '<p class="zsd-ref">Ref. ' . $h($s['reference_number'] ?: ('ZF-SCH-' . str_pad((string) $s['id'], 5, '0', STR_PAD_LEFT))) . '</p>';
    if ($factHtml) $html .= '<div class="zsd-facts">' . $factHtml . '</div>';
    if (!empty($opt['apply_html'])) $html .= '<div class="zsd-cta">' . $opt['apply_html'] . '</div>';
    $html .= '</div></div>';

    /* ---------- Sections ---------- */
    $sections = [];

    // A. General information
    $sections['general'] = ['fa-circle-info', 'General information', $rows([
        ['fa-hashtag', 'Scholarship reference', (string) $s['reference_number'], false],
        ['fa-building-columns', 'University / institution', (string) $s['university_name'], false],
        ['fa-earth-africa', 'Country', zf_sch_country($s['country']), false],
        ['fa-city', 'City', (string) $s['city'], false],
        ['fa-globe', 'University website', $link($s['university_website']), true],
        ['fa-link', 'Official scholarship website', $link($s['official_url']), true],
        ['fa-layer-group', 'Category', (string) $s['category'], false],
        ['fa-tag', 'Scholarship type', (string) $s['scholarship_type'], false],
        ['fa-hand-holding-dollar', 'Funding classification', (string) ($s['funding_type'] ?: (!empty($s['is_fully_funded']) ? 'Fully funded' : '')), false],
    ])];

    // B. Financial benefits
    $money = [
        ['fa-building-columns', 'Tuition fees', ($s['tuition_coverage'] ?? '') !== '' ? (zf_sch_options()['tuition'][$s['tuition_coverage']] ?? '') . ($s['tuition_coverage_percentage'] !== null && $s['tuition_coverage'] !== 'none' ? ' · ' . (int) $s['tuition_coverage_percentage'] . '%' : '') : ''],
        ['fa-house', 'Accommodation allowance', zf_sch_money($s['accommodation_allowance'], $cur)],
        ['fa-wallet', 'Monthly stipend', zf_sch_money($s['monthly_stipend'], $cur)],
        ['fa-calendar', 'Annual allowance', zf_sch_money($s['annual_stipend'], $cur)],
        ['fa-plane', 'Travel allowance', zf_sch_money($s['travel_allowance'], $cur)],
        ['fa-heart-pulse', 'Health insurance', (string) ($s['health_insurance'] ?? '')],
        ['fa-flask', 'Research funding', zf_sch_money($s['research_allowance'], $cur)],
        ['fa-book', 'Books & study materials', zf_sch_money($s['books_allowance'], $cur)],
    ];
    $tiles = '';
    foreach ($money as [$i, $l, $v]) {
        if ($v !== '') $tiles .= '<div class="zsd-tile"><i class="fas ' . $i . '" aria-hidden="true"></i><span>' . $h($l) . '</span><b>' . $h($v) . '</b></div>';
    }
    $fin = $tiles ? '<div class="zsd-tiles">' . $tiles . '</div>' : '';
    if (!empty($s['estimated_value'])) {
        $fin .= '<div class="zsd-total"><span>Total estimated scholarship value</span><b>' . $h(zf_sch_money($s['estimated_value'], $cur)) . '</b>' . ($cur ? '<small>Currency: ' . $h($cur) . '</small>' : '') . '</div>';
    } elseif ($award !== '' && !$tiles) {
        $fin .= '<div class="zsd-total"><span>Award</span><b>' . $h($award) . '</b></div>';
    }
    $fin .= $prose('Other financial benefits', $s['other_benefits'] ?? '');
    $sections['financial'] = ['fa-sack-dollar', 'Financial benefits', $fin];

    // C. Academic information
    $acad = $rows([
        ['fa-user-graduate', 'Degree level', zf_sch_level($s['study_type']), false],
        ['fa-chalkboard-user', 'Mode of study', (string) $s['study_mode'], false],
        ['fa-hourglass-half', 'Duration of study', (string) $s['duration'], false],
        ['fa-calendar-plus', 'Intake period', (string) $s['intake'], false],
        ['fa-calendar-day', 'Programme start date', $date($s['start_date']), false],
        ['fa-calendar-week', 'Academic year', (string) $s['academic_year'], false],
        ['fa-chart-line', 'Minimum GPA / grade', (string) $s['minimum_gpa'], false],
    ]);
    if (!empty($s['fields'])) $acad .= '<div class="zsd-block"><h3>Fields of study</h3>' . $chips($s['fields']) . '</div>';
    $progs = zf_sch_lines($s['programmes'] ?? '');
    if ($progs) $acad .= '<div class="zsd-block"><h3>Available programmes</h3><ul class="zsd-list">' . implode('', array_map(static fn($p) => '<li>' . zf_sch_h($p) . '</li>', $progs)) . '</ul></div>';
    $acad .= $prose('Required qualifications', $s['required_qualifications'] ?? '');
    $sections['academic'] = ['fa-graduation-cap', 'Academic information', $acad];

    // D. Eligibility requirements
    $min = $s['minimum_age'] !== null ? (int) $s['minimum_age'] : null;
    $max = $s['maximum_age'] !== null ? (int) $s['maximum_age'] : null;
    $ageText = $min && $max ? "$min to $max years" : ($min ? "$min years or older" : ($max ? "Up to $max years" : ''));
    $lang = [];
    if ($s['ielts_score'] !== null && $s['ielts_score'] !== '') $lang[] = 'IELTS ' . rtrim(rtrim((string) $s['ielts_score'], '0'), '.') ;
    if (!empty($s['toefl_score'])) $lang[] = 'TOEFL iBT ' . (int) $s['toefl_score'];
    $elig = '';
    if (!empty($opt['hints'])) {
        $elig .= '<ul class="zsd-hints">';
        foreach ($opt['hints'] as $hint) {
            $tone = $hint['ok'] === true ? 'ok' : ($hint['ok'] === false ? 'no' : 'check');
            $icon = $hint['ok'] === true ? 'fa-circle-check' : ($hint['ok'] === false ? 'fa-circle-xmark' : 'fa-circle-question');
            $elig .= '<li class="is-' . $tone . '"><i class="fas ' . $icon . '" aria-hidden="true"></i>' . $h($hint['text']) . '</li>';
        }
        $elig .= '</ul>';
    }
    $nats = zf_sch_list($s['eligible_nationalities'] ?? '');
    if ($nats) $elig .= '<div class="zsd-block"><h3>Eligible nationalities</h3>' . $chips($nats) . '</div>';
    $elig .= $rows([
        ['fa-cake-candles', 'Age restrictions', $ageText, false],
        ['fa-venus-mars', 'Gender', ($s['gender_restriction'] ?? '') !== '' ? (zf_sch_options()['genders'][$s['gender_restriction']] ?? '') : '', false],
        ['fa-language', 'IELTS / TOEFL', implode(' · ', $lang), false],
        ['fa-spell-check', 'Other accepted English tests', (string) $s['other_language_tests'], false],
        ['fa-briefcase', 'Work experience', (string) $s['work_experience'], false],
    ]);
    $elig .= $prose('Academic & other eligibility', $s['eligibility'] ?? '');
    $elig .= $prose('Language requirements', $s['english_requirements'] ?? '');
    $sections['eligibility'] = ['fa-list-check', 'Eligibility requirements', $elig];

    // E. Application information
    $app = $rows([
        ['fa-door-open', 'Applications open', $date($s['opening_date']), false],
        ['fa-calendar-xmark', 'Application deadline', $date($s['deadline']), false],
        ['fa-signal', 'Current status', $st['label'], false],
        ['fa-comments', 'Interview', !empty($s['interview_required']) ? 'Shortlisted applicants are interviewed' : '', false],
        ['fa-arrow-right-to-bracket', 'Official application link', $link($s['application_url'], 'Apply on the official website'), true],
        ['fa-envelope', 'Scholarship contact', !empty($s['contact_email']) ? '<a href="mailto:' . $h($s['contact_email']) . '">' . $h($s['contact_email']) . '</a>' : '', true],
    ]);
    $app .= $prose('How to apply', $s['application_procedure'] ?? '');
    if (!empty($s['documents'])) {
        $app .= '<div class="zsd-block"><h3>Required documents</h3><ul class="zsd-docs">';
        foreach ($s['documents'] as $d) {
            $app .= '<li><i class="far fa-file-lines" aria-hidden="true"></i>' . $h($d['document_name']) . ((int) $d['is_mandatory'] ? '' : ' <small>Optional</small>') . '</li>';
        }
        $app .= '</ul></div>';
    }
    $app .= $prose('Selection criteria', $s['selection_criteria'] ?? '');
    $app .= $prose('Contact information', $s['contact_information'] ?? '');
    if (!empty($s['attachments'])) {
        $kinds = zf_sch_options()['doc_kinds'];
        $app .= '<div class="zsd-block"><h3>Downloads</h3><ul class="zsd-files">';
        foreach ($s['attachments'] as $a) {
            $app .= '<li><a href="' . $h($fileU) . '?id=' . (int) $a['id'] . '" target="_blank" rel="noopener"><i class="far fa-file-pdf" aria-hidden="true"></i><span><b>' . $h($a['label']) . '</b><small>' . $h($kinds[$a['kind']] ?? 'Document') . ' · PDF</small></span></a></li>';
        }
        $app .= '</ul></div>';
    }
    $sections['application'] = ['fa-file-signature', 'Application information', $app];

    // F. Additional information
    $more  = $prose('Scholarship overview', $s['overview'] ?? '');
    $more .= $prose('About this scholarship', $s['description'] ?? '');
    $more .= $prose('Objectives', $s['objectives'] ?? '');
    $more .= $prose('Why you should apply', $s['benefits_description'] ?? '');
    $more .= $prose('Important notes', $s['important_notes'] ?? '');
    if (trim((string) ($s['terms_conditions'] ?? '')) !== '') {
        $more .= '<details class="zsd-terms"><summary>Terms and conditions</summary>' . zf_sch_rich($s['terms_conditions']) . '</details>';
    }
    $sections['more'] = ['fa-book-open', 'Additional information', $more];

    $sections = array_filter($sections, static fn($x) => trim(strip_tags($x[2], '<img>')) !== '');

    /* ---------- In-page navigation + sections ---------- */
    $letters = ['general' => 'A', 'financial' => 'B', 'academic' => 'C', 'eligibility' => 'D', 'application' => 'E', 'more' => 'F'];
    $html .= '<div class="zsd-nav" role="navigation" aria-label="Scholarship sections">';
    foreach ($sections as $k => [$icon, $label]) {
        $html .= '<a href="#zsd-' . $k . '"><i class="fas ' . $icon . '" aria-hidden="true"></i>' . $h($label) . '</a>';
    }
    if (!empty($opt['apply_anchor'])) {
        $html .= '<a class="is-apply" href="' . $h($opt['apply_anchor']) . '"><i class="fas fa-paper-plane" aria-hidden="true"></i>Apply</a>';
    }
    $html .= '</div><div class="zsd-sections">';
    foreach ($sections as $k => [$icon, $label, $body]) {
        $html .= '<section class="zsd-sec" id="zsd-' . $k . '" aria-labelledby="zsd-' . $k . '-h">'
               . '<h2 id="zsd-' . $k . '-h"><span class="zsd-sec__ico" aria-hidden="true"><i class="fas ' . $icon . '"></i></span><span class="zsd-sec__letter">' . $letters[$k] . '</span>' . $h($label) . '</h2>'
               . $body . '</section>';
    }
    $html .= '</div></article>';
    return $html;
}
