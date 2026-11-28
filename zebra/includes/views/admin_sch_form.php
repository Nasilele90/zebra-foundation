<?php
/**
 * Scholarship editor (Add + Edit) — 8 tabbed sections, one form.
 * Expects: $mode ('add'|'edit'), $sch (full row from zf_sch_find or []),
 *          $old (re-posted values after a validation error, or []),
 *          $errs (field => message), $activeSubs (int).
 * Posts to the same page; handled by includes/admin_sch_save.php.
 */
require_once dirname(__DIR__, 3) . '/includes/scholarships-lib.php';

$isEdit = $mode === 'edit';
$o      = zf_sch_options();
$old    = $old ?? [];
$errs   = $errs ?? [];
$val = static function (string $k, $d = '') use ($old, $sch) {
    if (array_key_exists($k, $old)) return is_array($old[$k]) ? $old[$k] : (string) $old[$k];
    $v = $sch[$k] ?? $d;
    return $v === null ? '' : (is_array($v) ? $v : (string) $v);
};
$chk = static function (string $k) use ($old, $sch): bool {
    if ($old) return !empty($old[$k]);
    return !empty($sch[$k]);
};
$err = static fn(string $k) => isset($errs[$k]) ? '<small class="zsx-err"><i class="fa-solid fa-circle-exclamation"></i> ' . e($errs[$k]) . '</small>' : '';
$bad = static fn(string $k) => isset($errs[$k]) ? ' is-bad' : '';
/* Decimal fields: show "1500" not "1500.00" */
$num = static function (string $k) use ($val) { $v = $val($k); return is_numeric($v) ? rtrim(rtrim($v, '0'), '.') : $v; };

$fieldsText = $old ? (string) ($old['fields_of_study'] ?? '') : implode(', ', $sch['fields'] ?? []);
$docsText   = $old ? (string) ($old['required_documents'] ?? '') : implode("\n", array_map(
    static fn($d) => $d['document_name'] . ((int) $d['is_mandatory'] ? '' : ' (optional)'), $sch['documents'] ?? []));
$status = $val('status', 'draft');
$wasPublished = $isEdit && ($sch['status'] ?? '') === 'published';

/* Which tab each field lives on — used to flag tabs that contain errors */
$tabOf = [
    'basics'   => ['title', 'reference_number', 'university_name', 'country', 'city', 'university_website', 'official_url', 'category', 'scholarship_type', 'funding_type', 'award_summary'],
    'finance'  => ['tuition_coverage', 'tuition_coverage_percentage', 'monthly_stipend', 'annual_stipend', 'accommodation_allowance', 'travel_allowance', 'health_insurance', 'research_allowance', 'books_allowance', 'other_benefits', 'estimated_value', 'currency'],
    'academic' => ['study_type', 'programmes', 'study_mode', 'duration', 'intake', 'start_date', 'academic_year', 'minimum_gpa', 'required_qualifications'],
    'elig'     => ['eligible_nationalities', 'minimum_age', 'maximum_age', 'gender_restriction', 'eligibility', 'english_requirements', 'ielts_score', 'toefl_score', 'other_language_tests', 'work_experience'],
    'apply'    => ['opening_date', 'deadline', 'application_procedure', 'selection_criteria', 'application_url', 'contact_email', 'contact_information'],
    'content'  => ['overview', 'description', 'objectives', 'benefits_description', 'important_notes', 'terms_conditions'],
    'media'    => ['image', 'university_logo', 'banner_image'],
    'publish'  => ['status'],
];
$tabs = [
    'basics'   => ['fa-circle-info', 'Basic information'],
    'finance'  => ['fa-sack-dollar', 'Financial benefits'],
    'academic' => ['fa-graduation-cap', 'Academic'],
    'elig'     => ['fa-list-check', 'Eligibility'],
    'apply'    => ['fa-file-signature', 'Application'],
    'content'  => ['fa-align-left', 'Description'],
    'media'    => ['fa-photo-film', 'Media & files'],
    'publish'  => ['fa-rocket', 'Publishing'],
];
$firstBad = null;
foreach ($tabOf as $t => $cols) {
    if (array_intersect($cols, array_keys($errs))) { $firstBad = $t; break; }
}

/* ---- small field renderers ---- */
$input = static function (string $name, string $label, string $type = 'text', array $a = []) use ($val, $err, $bad, $num) {
    $v = in_array($type, ['number'], true) ? $num($name) : $val($name);
    $attrs = '';
    foreach ($a as $k => $x) { if ($k !== 'hint' && $k !== 'span' && $k !== 'req') $attrs .= ' ' . $k . '="' . e((string) $x) . '"'; }
    return '<div class="za-field' . (!empty($a['span']) ? ' span-2' : '') . $bad($name) . '">'
         . '<label for="f_' . $name . '">' . e($label) . (!empty($a['req']) ? ' <span class="req">*</span>' : '') . '</label>'
         . '<input type="' . $type . '" id="f_' . $name . '" name="' . $name . '" value="' . e($v) . '"' . (!empty($a['req']) ? ' required' : '') . $attrs . '>'
         . (isset($a['hint']) ? '<small>' . $a['hint'] . '</small>' : '') . $err($name) . '</div>';
};
$select = static function (string $name, string $label, array $opts, string $placeholder = 'Not specified', array $a = []) use ($val, $err, $bad) {
    $v = $val($name);
    $isList = array_is_list($opts);
    $h = '<div class="za-field' . (!empty($a['span']) ? ' span-2' : '') . $bad($name) . '"><label for="f_' . $name . '">' . e($label) . '</label><div class="zsx-select"><select id="f_' . $name . '" name="' . $name . '"><option value="">' . e($placeholder) . '</option>';
    foreach ($opts as $k => $l) { $key = $isList ? $l : $k; $h .= '<option value="' . e($key) . '"' . ($v === (string) $key ? ' selected' : '') . '>' . e($l) . '</option>'; }
    return $h . '</select><i class="fa-solid fa-chevron-down"></i></div>' . (isset($a['hint']) ? '<small>' . $a['hint'] . '</small>' : '') . $err($name) . '</div>';
};
$rich = static function (string $name, string $label, int $rows = 5, array $a = []) use ($val, $err, $bad) {
    return '<div class="za-field span-2' . $bad($name) . '"><label for="f_' . $name . '">' . e($label) . (!empty($a['req']) ? ' <span class="req">*</span>' : '') . '</label>'
         . '<div class="zsx-rt"><div class="zsx-rt__bar" role="toolbar" aria-label="Formatting for ' . e($label) . '">'
         . '<button type="button" data-rt="bold" title="Bold"><i class="fa-solid fa-bold"></i></button>'
         . '<button type="button" data-rt="italic" title="Italic"><i class="fa-solid fa-italic"></i></button>'
         . '<button type="button" data-rt="h" title="Heading"><i class="fa-solid fa-heading"></i></button>'
         . '<button type="button" data-rt="ul" title="Bullet list"><i class="fa-solid fa-list-ul"></i></button>'
         . '<button type="button" data-rt="ol" title="Numbered list"><i class="fa-solid fa-list-ol"></i></button>'
         . '<button type="button" data-rt="link" title="Link"><i class="fa-solid fa-link"></i></button>'
         . '<span class="zsx-rt__hint">**bold** · - list · [text](https://…)</span></div>'
         . '<textarea id="f_' . $name . '" name="' . $name . '" rows="' . $rows . '"' . (!empty($a['req']) ? ' required' : '') . ' placeholder="' . e(str_replace('&#10;', "\n", $a['ph'] ?? '')) . '">' . e($val($name)) . '</textarea></div>'
         . (isset($a['hint']) ? '<small>' . $a['hint'] . '</small>' : '') . $err($name) . '</div>';
};
$toggle = static function (string $name, string $label, string $sub = '') use ($chk) {
    return '<label class="zsx-toggle"><input type="checkbox" name="' . $name . '" value="1"' . ($chk($name) ? ' checked' : '') . '><span class="zsx-toggle__ui" aria-hidden="true"></span><span><b>' . e($label) . '</b>' . ($sub !== '' ? '<small>' . e($sub) . '</small>' : '') . '</span></label>';
};
$imageBox = static function (string $input, string $col, string $label, string $hint) use ($sch, $err) {
    $cur = zf_sch_media($sch[$col] ?? '', '');
    return '<div class="za-field"><span class="za-label">' . e($label) . ' <span class="za-opt">Optional</span></span>'
         . '<label class="zsf-drop zsx-drop' . ($cur ? ' has-img' : '') . '"><input type="file" name="' . $input . '" accept="image/jpeg,image/png,image/webp" data-zsx-img>'
         . '<img class="zsf-drop__img" alt=""' . ($cur ? ' src="' . e($cur) . '"' : '') . '>'
         . '<span class="zsf-drop__empty"><span class="zsf-drop__ico"><i class="fa-solid fa-image"></i></span><b>Click to upload</b><small>' . e($hint) . '</small></span>'
         . '<span class="zsf-drop__swap"><i class="fa-solid fa-arrows-rotate"></i> <span data-zsx-name>' . ($cur ? 'Current image · click to replace' : '') . '</span></span></label>'
         . ($cur ? '<label class="zsx-remove"><input type="checkbox" name="remove_' . $input . '" value="1"> Remove current image</label>' : '')
         . $err($input) . '</div>';
};
?>
<link rel="stylesheet" href="assets/css/zsch-admin.css?v=20261105">
<form method="POST" enctype="multipart/form-data" class="zsx" id="zsx" data-first-bad="<?= e((string) $firstBad) ?>">
  <?= csrf_field() ?>
  <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $sch['id'] ?>"><?php endif; ?>

  <nav class="zsx-tabs" role="tablist" aria-label="Scholarship sections">
    <?php $n = 0; foreach ($tabs as $key => [$icon, $label]): $n++;
        $hasErr = (bool) array_intersect($tabOf[$key], array_keys($errs)); ?>
      <button type="button" role="tab" class="zsx-tab<?= $hasErr ? ' has-err' : '' ?>" data-tab="<?= $key ?>" aria-controls="zsx-p-<?= $key ?>" aria-selected="false">
        <span class="zsx-tab__n"><?= $n ?></span><i class="fa-solid <?= $icon ?>"></i><span class="zsx-tab__l"><?= e($label) ?></span>
        <?php if ($hasErr): ?><span class="zsx-tab__err" title="Has errors">!</span><?php endif; ?>
      </button>
    <?php endforeach; ?>
  </nav>

  <div class="zsx-body">
    <div class="zsx-panels">

      <!-- 1. Basic information -->
      <section class="zd-card zsx-panel" id="zsx-p-basics" role="tabpanel" data-panel="basics">
        <div class="za-sec__head"><span class="za-sec__num">1</span><div><h2>Basic scholarship information</h2><p>What it is, who offers it and where students will study.</p></div></div>
        <div class="za-grid">
          <?= $input('title', 'Scholarship title', 'text', ['req' => 1, 'maxlength' => 255, 'span' => 1, 'placeholder' => 'e.g. Commonwealth Master’s Scholarship 2027', 'data-pv' => 'title']) ?>
          <?= $input('reference_number', 'Scholarship reference ID', 'text', ['maxlength' => 40, 'placeholder' => 'Auto: ZF-SCH-00016', 'hint' => 'Leave blank to generate one automatically.']) ?>
          <?= $input('university_name', 'University / institution', 'text', ['maxlength' => 200, 'placeholder' => 'e.g. University of Delhi', 'data-pv' => 'uni']) ?>
          <?= $input('country', 'Country', 'text', ['req' => 1, 'maxlength' => 100, 'list' => 'zsx-countries', 'placeholder' => 'Where students will study', 'data-pv' => 'country']) ?>
          <?= $input('city', 'City', 'text', ['maxlength' => 100, 'placeholder' => 'e.g. New Delhi']) ?>
          <datalist id="zsx-countries"><?php foreach (['India', 'Canada', 'United Kingdom', 'United States', 'Australia', 'Germany', 'France', 'Italy', 'Poland', 'China', 'Japan', 'South Korea', 'Malaysia', 'Russia', 'Turkey', 'Zambia', 'South Africa'] as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
          <?= $input('university_website', 'University website', 'url', ['maxlength' => 500, 'placeholder' => 'https://']) ?>
          <?= $input('official_url', 'Official scholarship URL', 'url', ['maxlength' => 500, 'placeholder' => 'https://']) ?>
          <?= $select('category', 'Scholarship category', $o['categories'], 'Choose a category') ?>
          <?= $select('scholarship_type', 'Scholarship type', $o['types'], 'Choose a type') ?>
          <?= $select('funding_type', 'Funding type', $o['funding'], 'Choose funding', ['hint' => '“Fully funded” also ticks the fully-funded label.']) ?>
          <?= $input('award_summary', 'Award headline (shown on cards)', 'text', ['maxlength' => 150, 'placeholder' => 'e.g. Up to 100% tuition + $1,200 / month', 'data-pv' => 'award']) ?>
        </div>
        <p class="zsx-note"><i class="fa-solid fa-circle-info"></i> Featured status, visibility and early closing are on the <b>Publishing</b> tab; the institution logo is on <b>Media &amp; files</b>.</p>
      </section>

      <!-- 2. Financial benefits -->
      <section class="zd-card zsx-panel" id="zsx-p-finance" role="tabpanel" data-panel="finance" hidden>
        <div class="za-sec__head"><span class="za-sec__num">2</span><div><h2>Financial benefits</h2><p>Leave anything that doesn’t apply blank — it simply won’t be shown.</p></div></div>
        <div class="za-grid">
          <div class="za-field<?= $bad('tuition_coverage') ?>"><span class="za-label">Tuition fee coverage</span>
            <div class="za-seg" role="radiogroup" aria-label="Tuition fee coverage">
              <label><input type="radio" name="tuition_coverage" value="" <?= $val('tuition_coverage') === '' ? 'checked' : '' ?>><span>Not set</span></label>
              <?php foreach ($o['tuition'] as $k => $l): ?><label><input type="radio" name="tuition_coverage" value="<?= $k ?>" <?= $val('tuition_coverage') === $k ? 'checked' : '' ?>><span><?= e(str_replace(' tuition', '', $l)) ?></span></label><?php endforeach; ?>
            </div><?= $err('tuition_coverage') ?></div>
          <?= $input('tuition_coverage_percentage', 'Tuition coverage %', 'number', ['min' => 0, 'max' => 100, 'step' => 1, 'placeholder' => 'e.g. 50']) ?>
          <?= $select('currency', 'Currency', array_combine($o['currencies'], $o['currencies']), 'Choose currency') ?>
          <?= $input('monthly_stipend', 'Monthly stipend', 'number', ['min' => 0, 'step' => '0.01', 'data-sum' => 12]) ?>
          <?= $input('annual_stipend', 'Annual stipend / allowance', 'number', ['min' => 0, 'step' => '0.01', 'data-sum' => 1]) ?>
          <?= $input('accommodation_allowance', 'Accommodation allowance (per year)', 'number', ['min' => 0, 'step' => '0.01', 'data-sum' => 1]) ?>
          <?= $input('travel_allowance', 'Travel allowance', 'number', ['min' => 0, 'step' => '0.01', 'data-sum' => 1]) ?>
          <?= $input('research_allowance', 'Research allowance', 'number', ['min' => 0, 'step' => '0.01', 'data-sum' => 1]) ?>
          <?= $input('books_allowance', 'Books & study materials', 'number', ['min' => 0, 'step' => '0.01', 'data-sum' => 1]) ?>
          <?= $input('health_insurance', 'Health insurance coverage', 'text', ['maxlength' => 255, 'placeholder' => 'e.g. Full medical cover for the course duration']) ?>
          <div class="za-field<?= $bad('estimated_value') ?>">
            <label for="f_estimated_value">Estimated total value</label>
            <div class="zsx-inline"><input type="number" id="f_estimated_value" name="estimated_value" min="0" step="0.01" value="<?= e($num('estimated_value')) ?>">
              <button type="button" class="zst-act" data-zsx-sum title="Monthly ×12 + all other allowances"><i class="fa-solid fa-calculator"></i> Calculate</button></div>
            <small>Per year of study. “Calculate” adds monthly × 12 + the other allowances.</small><?= $err('estimated_value') ?></div>
          <?= $rich('other_benefits', 'Other benefits', 3, ['ph' => '- Laptop grant&#10;- Mentoring programme']) ?>
        </div>
      </section>

      <!-- 3. Academic -->
      <section class="zd-card zsx-panel" id="zsx-p-academic" role="tabpanel" data-panel="academic" hidden>
        <div class="za-sec__head"><span class="za-sec__num">3</span><div><h2>Academic information</h2><p>Level, programmes and study details.</p></div></div>
        <div class="za-grid">
          <div class="za-field span-2<?= $bad('study_type') ?>"><span class="za-label">Degree level <span class="req">*</span></span>
            <div class="za-seg zsx-seg-wrap" role="radiogroup" aria-label="Degree level">
              <?php foreach ($o['levels'] as $k => $l): ?><label><input type="radio" name="study_type" value="<?= e($k) ?>" required <?= $val('study_type') === $k ? 'checked' : '' ?> data-pv="level"><span><?= e($l) ?></span></label><?php endforeach; ?>
            </div><?= $err('study_type') ?></div>
          <div class="za-field span-2"><label for="f_fields">Fields of study</label>
            <textarea id="f_fields" name="fields_of_study" rows="2" placeholder="Engineering, Computer Science, Nursing"><?= e($fieldsText) ?></textarea>
            <small>Separate with commas. Each becomes a filter option on the scholarships page. <span data-zsx-count="fields">0</span> fields.</small></div>
          <div class="za-field span-2"><label for="f_programmes">Available courses / programmes</label>
            <textarea id="f_programmes" name="programmes" rows="3" placeholder="One programme per line"><?= e($val('programmes')) ?></textarea></div>
          <?= $select('study_mode', 'Study mode', $o['modes']) ?>
          <?= $input('duration', 'Duration', 'text', ['maxlength' => 60, 'placeholder' => 'e.g. 2 years']) ?>
          <?= $input('intake', 'Intake', 'text', ['maxlength' => 60, 'placeholder' => 'e.g. September 2027']) ?>
          <?= $input('start_date', 'Programme start date', 'date') ?>
          <?= $input('academic_year', 'Academic year', 'text', ['maxlength' => 20, 'placeholder' => '2027–2028']) ?>
          <?= $input('minimum_gpa', 'Minimum GPA / grade', 'text', ['maxlength' => 40, 'placeholder' => 'e.g. 3.0 / 4.0 or 60%']) ?>
          <?= $rich('required_qualifications', 'Previous qualification requirements', 3, ['ph' => '- Grade 12 certificate&#10;- Bachelor’s degree in a related field']) ?>
        </div>
      </section>

      <!-- 4. Eligibility -->
      <section class="zd-card zsx-panel" id="zsx-p-elig" role="tabpanel" data-panel="elig" hidden>
        <div class="za-sec__head"><span class="za-sec__num">4</span><div><h2>Eligibility requirements</h2><p>Who can apply. Students see matching indicators for age and nationality.</p></div></div>
        <div class="za-grid">
          <div class="za-field span-2"><label for="f_nats">Eligible countries / nationalities</label>
            <textarea id="f_nats" name="eligible_nationalities" rows="2" placeholder="All countries — or: Zambia, Kenya, Nigeria"><?= e($val('eligible_nationalities')) ?></textarea>
            <small>Comma separated. Write “All countries” if anyone may apply.</small><?= $err('eligible_nationalities') ?></div>
          <?= $input('minimum_age', 'Minimum age', 'number', ['min' => 10, 'max' => 100]) ?>
          <?= $input('maximum_age', 'Maximum age', 'number', ['min' => 10, 'max' => 100]) ?>
          <?= $select('gender_restriction', 'Gender restriction', ['female' => 'Women only', 'male' => 'Men only'], 'No restriction', ['hint' => 'Only when the official rules require it.']) ?>
          <?= $input('work_experience', 'Work experience', 'text', ['maxlength' => 255, 'placeholder' => 'e.g. 2 years in a relevant role']) ?>
          <?= $input('ielts_score', 'IELTS score', 'number', ['min' => 0, 'max' => 9, 'step' => '0.5', 'placeholder' => 'e.g. 6.5']) ?>
          <?= $input('toefl_score', 'TOEFL iBT score', 'number', ['min' => 0, 'max' => 120, 'placeholder' => 'e.g. 90']) ?>
          <?= $input('other_language_tests', 'Other accepted English tests', 'text', ['maxlength' => 255, 'placeholder' => 'Duolingo 110, PTE 58, Cambridge C1', 'span' => 1]) ?>
          <?= $rich('eligibility', 'Academic eligibility & other conditions', 5, ['ph' => '- Grade 12 certificate with at least 60%&#10;- Not already holding a scholarship']) ?>
          <?= $rich('english_requirements', 'English language requirements', 3) ?>
        </div>
      </section>

      <!-- 5. Application -->
      <section class="zd-card zsx-panel" id="zsx-p-apply" role="tabpanel" data-panel="apply" hidden>
        <div class="za-sec__head"><span class="za-sec__num">5</span><div><h2>Application information</h2><p>Dates, process and contacts. Open / closed status is calculated from these dates.</p></div></div>
        <div class="za-grid">
          <?= $input('opening_date', 'Application opening date', 'date', ['hint' => 'Optional. Before this date the scholarship shows as “Opening soon”.']) ?>
          <?= $input('deadline', 'Application deadline', 'date', ['req' => 1, 'data-pv' => 'deadline']) ?>
          <div class="za-field span-2"><small data-zsx-days class="zsx-days"></small></div>
          <?= $rich('application_procedure', 'Application procedure', 5, ['ph' => '1. Create a student account&#10;2. Complete the application form&#10;3. Upload your documents']) ?>
          <div class="za-field span-2"><label for="f_docs">Required documents</label>
            <textarea id="f_docs" name="required_documents" rows="5" placeholder="Passport copy&#10;Academic transcripts&#10;Recommendation letter (optional)"><?= e($docsText) ?></textarea>
            <small>One per line. Add “(optional)” at the end of a line for non-mandatory documents.</small></div>
          <?= $rich('selection_criteria', 'Selection process', 4) ?>
          <div class="za-field span-2"><?= $toggle('interview_required', 'Interview required', 'Shortlisted applicants are interviewed') ?></div>
          <?= $input('application_url', 'Official application link', 'url', ['maxlength' => 500, 'placeholder' => 'https://', 'hint' => 'Optional external link. Students can always apply through Zebra Foundation.']) ?>
          <?= $input('contact_email', 'Contact email', 'email', ['maxlength' => 190, 'placeholder' => 'scholarships@example.org']) ?>
          <div class="za-field span-2"><label for="f_contact">Contact information</label>
            <textarea id="f_contact" name="contact_information" rows="2" placeholder="Phone, office hours, address…"><?= e($val('contact_information')) ?></textarea></div>
        </div>
      </section>

      <!-- 6. Description -->
      <section class="zd-card zsx-panel" id="zsx-p-content" role="tabpanel" data-panel="content" hidden>
        <div class="za-sec__head"><span class="za-sec__num">6</span><div><h2>Detailed description</h2><p>Use the toolbar for headings, bold text, lists and links.</p></div></div>
        <div class="za-grid">
          <div class="za-field span-2<?= $bad('overview') ?>"><label for="f_overview">Scholarship overview <span class="za-opt">Shown on cards</span></label>
            <textarea id="f_overview" name="overview" rows="3" maxlength="2000" placeholder="Two or three sentences that sell the opportunity." data-pv="overview"><?= e($val('overview')) ?></textarea><?= $err('overview') ?></div>
          <?= $rich('description', 'Full description', 8, ['req' => 1]) ?>
          <?= $rich('objectives', 'Scholarship objectives', 4) ?>
          <?= $rich('benefits_description', 'Benefits explained / why students should apply', 4) ?>
          <?= $rich('important_notes', 'Important notes', 3) ?>
          <?= $rich('terms_conditions', 'Terms and conditions', 5) ?>
        </div>
        <p class="zsx-note"><i class="fa-solid fa-circle-info"></i> Eligibility details are written on the <b>Eligibility</b> tab; how to apply and selection criteria on <b>Application</b>.</p>
      </section>

      <!-- 7. Media & files -->
      <section class="zd-card zsx-panel" id="zsx-p-media" role="tabpanel" data-panel="media" hidden>
        <div class="za-sec__head"><span class="za-sec__num">7</span><div><h2>Media and attachments</h2><p>Images: JPG, PNG or WebP up to 8 MB. Documents: PDF up to 8 MB each.</p></div></div>
        <div class="za-grid">
          <?= $imageBox('image', 'image_path', 'Featured image (cards)', '16:9 works best') ?>
          <?= $imageBox('banner_image', 'banner_image', 'Scholarship banner', 'Wide image for the details page') ?>
          <?= $imageBox('university_logo', 'university_logo', 'University / institution logo', 'Square, transparent PNG ideal') ?>
          <div class="za-field">
            <span class="za-label">PDF documents <span class="za-opt">Optional</span></span>
            <label class="zsx-files"><input type="file" name="attachments[]" accept="application/pdf" multiple data-zsx-files>
              <i class="fa-solid fa-file-arrow-up"></i><b>Add PDFs</b><small data-zsx-fnames>Guidelines, brochure, forms · up to 10 at once</small></label>
            <div class="zsx-pair">
              <div class="zsx-select"><select name="attachment_kind" aria-label="Document type"><?php foreach ($o['doc_kinds'] as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select><i class="fa-solid fa-chevron-down"></i></div>
              <input type="text" name="attachment_label" maxlength="200" placeholder="Label (optional)" aria-label="Document label">
            </div>
          </div>
          <?php if (!empty($sch['attachments'])): ?>
          <div class="za-field span-2"><span class="za-label">Current documents</span>
            <ul class="zsx-att">
              <?php foreach ($sch['attachments'] as $a): ?>
                <li><i class="fa-regular fa-file-pdf"></i><a href="scholarship_file.php?id=<?= (int) $a['id'] ?>" target="_blank" rel="noopener"><?= e($a['label']) ?></a>
                  <small><?= e($o['doc_kinds'][$a['kind']] ?? 'Document') ?></small>
                  <label class="zsx-remove"><input type="checkbox" name="remove_attachments[]" value="<?= (int) $a['id'] ?>"> Remove</label></li>
              <?php endforeach; ?>
            </ul></div>
          <?php endif; ?>
        </div>
      </section>

      <!-- 8. Publishing -->
      <section class="zd-card zsx-panel" id="zsx-p-publish" role="tabpanel" data-panel="publish" hidden>
        <div class="za-sec__head"><span class="za-sec__num">8</span><div><h2>Publishing options</h2><p>Open / closed is automatic from the dates; you can still close early.</p></div></div>
        <div class="za-grid">
          <div class="za-field span-2"><span class="za-label">Visibility</span>
            <div class="za-seg" role="radiogroup" aria-label="Visibility">
              <label><input type="radio" name="status" value="published" <?= $status === 'published' ? 'checked' : '' ?> data-pv="status"><span><i class="fa-solid fa-eye"></i>&nbsp; Published (active)</span></label>
              <label><input type="radio" name="status" value="draft" <?= $status !== 'published' ? 'checked' : '' ?> data-pv="status"><span><i class="fa-solid fa-eye-slash"></i>&nbsp; Draft (inactive)</span></label>
            </div><?= $err('status') ?></div>
          <div class="za-field span-2 zsx-toggles">
            <?= $toggle('is_featured', 'Featured scholarship', 'Pinned to the top and highlighted with a star') ?>
            <?= $toggle('is_fully_funded', 'Fully funded', 'Shows the “Fully funded” label and filter') ?>
            <?= $toggle('is_closed', 'Close applications early', 'Stops new applications now, even before the deadline') ?>
            <?php if (!$wasPublished): ?>
              <?= str_replace('name="notify_subscribers" value="1"', 'name="notify_subscribers" value="1"' . (($activeSubs ?? 0) > 0 && !$old ? ' checked' : ''), $toggle('notify_subscribers', 'Email ' . (int) ($activeSubs ?? 0) . ' newsletter subscriber' . (($activeSubs ?? 0) === 1 ? '' : 's') . ' when published', 'Registered students are always notified on first publish')) ?>
            <?php endif; ?>
          </div>
          <div class="za-field span-2"><div class="zsx-state" data-zsx-state></div></div>
        </div>
      </section>
    </div>

    <!-- Side: completeness + live card preview -->
    <aside class="zsx-side">
      <div class="zd-card zsx-meter">
        <div class="zsx-meter__top"><b>Profile completeness</b><span data-zsx-pct>0%</span></div>
        <div class="zsx-meter__bar"><span data-zsx-bar></span></div>
        <small>More detail = more confident applicants.</small>
      </div>
      <div class="zsf-side__label"><i class="fa-solid fa-eye"></i> Card preview</div>
      <article class="zsx-card">
        <div class="zsx-card__media"><img data-pv-img alt="" <?= ($pi = zf_sch_media($sch['image_path'] ?? '', '')) ? 'src="' . e($pi) . '"' : 'hidden' ?>><span class="zsx-card__fb" <?= $pi ? 'hidden' : '' ?>><i class="fa-solid fa-graduation-cap"></i></span>
          <span class="zsx-card__state" data-pv-state>Open</span><span class="zsx-card__feat" data-pv-feat hidden><i class="fa-solid fa-star"></i> Featured</span></div>
        <div class="zsx-card__body">
          <small data-pv-where>University · Country</small>
          <h3 data-pv-title>Scholarship title</h3>
          <p data-pv-overview>Your overview appears here.</p>
          <div class="zsx-card__foot"><span data-pv-award>Award</span><span data-pv-level>Level</span></div>
        </div>
      </article>
      <?php if ($isEdit): ?>
        <dl class="zsf-meta">
          <div><dt>Reference</dt><dd><?= e($sch['reference_number'] ?: '—') ?></dd></div>
          <div><dt>Added</dt><dd><?= e(format_date($sch['created_at'] ?? '')) ?></dd></div>
          <div><dt>Updated</dt><dd><?= e(!empty($sch['updated_at']) ? format_date($sch['updated_at']) : '—') ?></dd></div>
          <div><dt>Applications</dt><dd><?= (int) ($appCount ?? 0) ?></dd></div>
        </dl>
        <a class="zst-act zsx-side__link" href="admin_scholarship.php?id=<?= (int) $sch['id'] ?>&amp;view=preview"><i class="fa-solid fa-display"></i> Preview saved version</a>
      <?php endif; ?>
    </aside>
  </div>

  <div class="za-submit zsx-bar">
    <div class="za-submit__txt"><b><?= $isEdit ? 'Editing ' . e($sch['reference_number'] ?: '#' . (int) $sch['id']) : 'New scholarship' ?></b><span data-zsx-sum>Fill in the required fields</span></div>
    <a class="zst-act" href="scholarships_list.php">Cancel</a>
    <button type="submit" name="action" value="draft" class="zst-act" data-loading-label="Saving…"><i class="fa-solid fa-floppy-disk"></i> Save draft</button>
    <button type="submit" name="action" value="preview" class="zst-act" data-loading-label="Saving…"><i class="fa-solid fa-display"></i> Save &amp; preview</button>
    <?php if ($wasPublished): ?>
      <button type="submit" name="action" value="save" class="zs-btn za-submit__btn" data-loading-label="Saving…"><i class="fa-solid fa-check"></i> Save changes</button>
    <?php else: ?>
      <button type="submit" name="action" value="publish" class="zs-btn za-submit__btn" data-loading-label="Publishing…"><i class="fa-solid fa-rocket"></i> Publish</button>
    <?php endif; ?>
  </div>
</form>

<script>
(function () {
  var f = document.getElementById('zsx'); if (!f) return;
  var tabs = [].slice.call(f.querySelectorAll('.zsx-tab')), panels = [].slice.call(f.querySelectorAll('.zsx-panel'));
  function show(key) {
    tabs.forEach(function (t) { var on = t.getAttribute('data-tab') === key; t.classList.toggle('is-on', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); });
    panels.forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== key; });
    try { history.replaceState(null, '', '#' + key); } catch (e) {}
  }
  tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.getAttribute('data-tab')); }); });
  var start = f.getAttribute('data-first-bad') || (location.hash || '').slice(1);
  show(tabs.some(function (t) { return t.getAttribute('data-tab') === start; }) ? start : 'basics');
  // A required field in a hidden tab: jump to its tab so the browser can show the message
  f.addEventListener('invalid', function (e) { var p = e.target.closest('.zsx-panel'); if (p && p.hidden) show(p.getAttribute('data-panel')); }, true);

  // Lightweight formatting toolbar (inserts safe Markdown — rendered server-side after escaping)
  f.addEventListener('click', function (e) {
    var b = e.target.closest('[data-rt]'); if (!b) return;
    var ta = b.closest('.zsx-rt').querySelector('textarea'), s = ta.selectionStart, en = ta.selectionEnd, v = ta.value, sel = v.slice(s, en), out;
    var kind = b.getAttribute('data-rt');
    var lines = function (prefix, num) { return (sel || 'Item').split('\n').map(function (l, i) { return (num ? (i + 1) + '. ' : prefix) + l.replace(/^\s*([-*•]|\d+[.)])\s*/, ''); }).join('\n'); };
    if (kind === 'bold') out = '**' + (sel || 'bold text') + '**';
    else if (kind === 'italic') out = '*' + (sel || 'italic text') + '*';
    else if (kind === 'h') out = '## ' + (sel || 'Heading');
    else if (kind === 'ul') out = lines('- ');
    else if (kind === 'ol') out = lines('', true);
    else if (kind === 'link') { var u = prompt('Link address (https://…)', 'https://'); if (!u || !/^https?:\/\//i.test(u)) return; out = '[' + (sel || 'link text') + '](' + u + ')'; }
    var pre = (kind === 'h' || kind === 'ul' || kind === 'ol') && s > 0 && v[s - 1] !== '\n' ? '\n' : '';
    ta.setRangeText(pre + out, s, en, 'end'); ta.focus(); ta.dispatchEvent(new Event('input', { bubbles: true }));
  });

  // Estimated value calculator
  var sumBtn = f.querySelector('[data-zsx-sum]');
  if (sumBtn) sumBtn.addEventListener('click', function () {
    var t = 0; f.querySelectorAll('[data-sum]').forEach(function (i) { var n = parseFloat(i.value); if (!isNaN(n)) t += n * parseFloat(i.getAttribute('data-sum')); });
    if (t > 0) { f.querySelector('#f_estimated_value').value = t.toFixed(2).replace(/\.00$/, ''); render(); }
  });

  // File inputs: thumbnails + names
  f.querySelectorAll('[data-zsx-img]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var fl = inp.files && inp.files[0], drop = inp.closest('.zsf-drop'); if (!fl) return;
      drop.querySelector('[data-zsx-name]').textContent = fl.name + ' · click to replace';
      var r = new FileReader(); r.onload = function (ev) { drop.querySelector('.zsf-drop__img').src = ev.target.result; drop.classList.add('has-img');
        if (inp.name === 'image') { var im = f.querySelector('[data-pv-img]'); im.src = ev.target.result; im.hidden = false; f.querySelector('.zsx-card__fb').hidden = true; } };
      r.readAsDataURL(fl);
    });
  });
  var fi = f.querySelector('[data-zsx-files]');
  if (fi) fi.addEventListener('change', function () { var n = [].map.call(fi.files, function (x) { return x.name; }); f.querySelector('[data-zsx-fnames]').textContent = n.length ? n.join(', ') : 'Guidelines, brochure, forms · up to 10 at once'; });

  // Live preview, deadline note, completeness
  var q = function (s) { return f.querySelector(s); };
  var track = ['title','university_name','country','city','category','funding_type','award_summary','overview','description','eligibility','deadline','application_procedure','fields_of_study','programmes','eligible_nationalities','required_documents','contact_email','estimated_value','study_mode','duration'];
  function render() {
    var t = q('#f_title').value.trim(), dl = q('#f_deadline').value, od = q('#f_opening_date').value;
    q('[data-pv-title]').textContent = t || 'Scholarship title';
    q('[data-pv-where]').textContent = [q('#f_university_name').value.trim(), q('#f_country').value.trim()].filter(Boolean).join(' · ') || 'University · Country';
    q('[data-pv-overview]').textContent = q('#f_overview').value.trim() || 'Your overview appears here.';
    q('[data-pv-award]').textContent = q('#f_award_summary').value.trim() || (q('#f_funding_type').value || 'Award');
    var lv = f.querySelector('input[name=study_type]:checked'); q('[data-pv-level]').textContent = lv ? lv.nextElementSibling.textContent : 'Level';
    q('[data-pv-feat]').hidden = !f.querySelector('input[name=is_featured]').checked;
    var state = 'Open', tone = 'green', today = new Date(); today.setHours(0,0,0,0);
    var closedEarly = f.querySelector('input[name=is_closed]').checked;
    var note = q('[data-zsx-days]');
    if (dl) {
      var d = Math.round((new Date(dl + 'T00:00:00') - today) / 864e5);
      if (closedEarly || d < 0) { state = 'Closed'; tone = 'ink'; }
      else if (od && new Date(od + 'T00:00:00') > today) { state = 'Opening soon'; tone = 'blue'; }
      else if (d <= 14) { state = d === 0 ? 'Closes today' : d + ' days left'; tone = d <= 7 ? 'red' : 'amber'; }
      note.textContent = d < 0 ? 'This deadline has passed: the scholarship will show as closed.' : 'Students get ' + d + ' day' + (d === 1 ? '' : 's') + ' to apply.';
      note.className = 'zsx-days' + (d < 0 ? ' is-warn' : '');
    } else { note.textContent = ''; if (closedEarly) { state = 'Closed'; tone = 'ink'; } }
    var st = q('[data-pv-state]'); st.textContent = state; st.className = 'zsx-card__state is-' + tone;
    var pub = (f.querySelector('input[name=status]:checked') || {}).value === 'published';
    q('[data-zsx-state]').innerHTML = (pub ? '<i class="fa-solid fa-eye"></i> <b>Published</b> — visible on the website and in the student portal.' : '<i class="fa-solid fa-eye-slash"></i> <b>Draft</b> — hidden from students and the public.')
      + ' Application status right now: <b>' + state + '</b>.';
    var done = track.filter(function (n) { var el = f.querySelector('[name="' + n + '"]'); return el && el.value.trim(); }).length + (lv ? 1 : 0);
    var pct = Math.round(done / (track.length + 1) * 100);
    q('[data-zsx-pct]').textContent = pct + '%'; q('[data-zsx-bar]').style.width = pct + '%';
    var req = [].slice.call(f.querySelectorAll('[required]')).filter(function (el) { return el.type !== 'radio'; });
    var rd = req.filter(function (el) { return el.value.trim(); }).length + (lv ? 1 : 0), rt = req.length + 1;
    q('[data-zsx-sum]').textContent = rd === rt ? 'All required fields done · ' + pct + '% complete' : rd + ' of ' + rt + ' required fields done';
    q('[data-zsx-count="fields"]').textContent = q('#f_fields').value.split(',').filter(function (x) { return x.trim(); }).length;
  }
  f.addEventListener('input', render); f.addEventListener('change', render); render();
  // Disable double submits but keep the clicked action
  f.addEventListener('submit', function (e) { var b = e.submitter; setTimeout(function () { f.querySelectorAll('button[type=submit]').forEach(function (x) { x.disabled = true; }); if (b && b.getAttribute('data-loading-label')) b.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> ' + b.getAttribute('data-loading-label'); }, 0); });
})();
</script>
