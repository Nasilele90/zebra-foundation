<?php
/**
 * Public scholarship discovery page.
 * Data: the admin-managed `scholarships` table (same records as the student
 * portal) via includes/scholarships-lib.php — nothing is hard-coded here.
 * Only published scholarships are listed; drafts never appear.
 */
require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/includes/scholarships-lib.php';

$f      = zf_sch_filters($_GET);
$page   = max(1, (int) ($_GET['page'] ?? 1));
$result = zf_sch_search($conn, $f, $page);
$facets = zf_sch_facets($conn);
$opts   = zf_sch_options();

/* Headline numbers (live, published only) */
$stats = ['open' => 0, 'countries' => count($facets['countries']), 'full' => 0, 'universities' => count($facets['universities'])];
if ($res = $conn->query("SELECT SUM(" . zf_sch_state_sql('open') . ") o, SUM(s.is_fully_funded = 1 OR s.funding_type = 'Fully funded') f FROM scholarships s WHERE s.status = 'published'")) {
    $r = $res->fetch_row();
    $stats['open'] = (int) $r[0];
    $stats['full'] = (int) $r[1];
    $res->free();
}

/* Active filter chips + URLs */
$labels = [
    'q' => 'Search', 'country' => 'Country', 'university' => 'University', 'level' => 'Level', 'degree' => 'Degree type',
    'mode' => 'Study mode', 'field' => 'Field', 'category' => 'Category', 'funding' => 'Funding', 'status' => 'Status', 'before' => 'Deadline by',
];
$active = [];
foreach ($labels as $k => $l) {
    if ($f[$k] !== '') {
        $v = match ($k) {
            'level'   => zf_sch_level($f[$k]),
            'degree'  => $opts['degree_groups'][$f[$k]],
            'status'  => $f[$k] === 'available' ? 'Open or opening soon' : $opts['states'][$f[$k]],
            'country' => zf_sch_country($f[$k]),
            'before'  => date('j M Y', strtotime($f[$k])),
            default   => $f[$k],
        };
        $active[$k] = $l . ': ' . $v;
    }
}
if ($f['fully'])    $active['fully'] = 'Fully funded only';
if ($f['featured']) $active['featured'] = 'Featured only';
$query = static function (array $change = []) use ($f): string {
    $q = array_merge($f, $change);
    if ($q['sort'] === 'recommended') unset($q['sort']);
    $q = array_filter($q, static fn($v) => $v !== '' && $v !== 0 && $v !== null);
    return 'scholarships.php' . ($q ? '?' . http_build_query($q) : '') . '#scholarships';
};
$advancedOn = (bool) array_intersect(array_keys($active), ['university', 'degree', 'mode', 'field', 'category', 'funding', 'status', 'before', 'fully', 'featured']);
$from = $result['total'] ? ($result['page'] - 1) * $result['per'] + 1 : 0;
$to   = min($result['total'], $result['page'] * $result['per']);
$e = 'zf_sch_h';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <!-- Essential Meta Tags -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Scholarships | Zebra Foundation</title>
  <meta name="description" content="Search scholarships reviewed by Zebra Foundation: filter by country, university, study level, field and funding, then apply online.">
  <link rel="canonical" href="https://www.zebrafoundation.in/scholarships.php">
  <meta name="theme-color" content="#000000">

  <!-- Open Graph / Social Sharing -->
  <meta property="og:title" content="Scholarships | Zebra Foundation">
  <meta property="og:description" content="Search scholarships reviewed by Zebra Foundation: filter by country, university, study level, field and funding, then apply online.">
  <meta property="og:image" content="https://www.zebrafoundation.in/assets/images/review/impact/impact-a.jpg">
  <meta property="og:image:alt" content="Zebra Foundation graduates celebrating">
  <meta property="og:url" content="https://www.zebrafoundation.in/scholarships.php">
  <meta property="og:type" content="website">

  <!-- Twitter Card -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="Scholarships | Zebra Foundation">
  <meta name="twitter:description" content="Search scholarships reviewed by Zebra Foundation: filter by country, university, study level, field and funding, then apply online.">
  <meta name="twitter:image" content="https://www.zebrafoundation.in/assets/images/review/impact/impact-a.jpg">

  <!-- Preconnect for Performance -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <!-- Google Fonts: Raleway -->
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Raleway:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

  <!-- Animate.css -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">

  <!-- AOS (Animate On Scroll) -->
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

  <!-- Custom CSS -->
  <link rel="stylesheet" href="g.css">

  <!-- Favicons -->
  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">

  <style>

         :root {
           --primaryy: #38a169;
            --secondaryy: #51BE78; 
            --accent: #51BE78;
            --light: #f8f9fa;
            --dark: #2d3748;
            --success: #38a169;
            --warning: #d69e2e;
            --danger: #e53e3e;
            --gray: #718096;
            --light-gray: #e2e8f0;
        }
    /* Login Button Styles */
.login-btn {
  /*   background: linear-gradient(135deg, #51BE78, #3FA865); */
    background-color: transparent;
    color: #51BE78;
    border: 1px solid #51BE78;
    padding: 8px 18px;          /* slightly larger padding */
    border-radius: 20px;
    font-weight: 600;
    font-size: 1rem;            /* standard readable size */
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;                   /* a bit more spacing between icon/text */
    /* box-shadow: 0 3px 6px rgba(63, 168, 101, 0.3); */
    margin-top: 1rem;           /* consistent with nav links */
    height: auto;
    line-height: 1.2;
}


        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(63, 168, 101, 0.4);
            background: linear-gradient(135deg, #3FA865, #2E8B50);
            color:white;
        }


  /* ============ Scholarship Section ============ */
        .scholarship-section {
            padding: 5rem 2rem 6rem;
            max-width: 1360px;
            margin: 0 auto;
            animation: fadeUp 1s ease-out;
        }

        .section-header {
            text-align: center;
            max-width: 680px;
            margin: 0 auto 48px;
        }

        .section-header .section-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--z-teal-dark, #3FA865);
            font-size: 0.8rem;
            font-weight: 800;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            margin-bottom: 14px;
        }

        .section-header .section-eyebrow::before,
        .section-header .section-eyebrow::after {
            content: '';
            width: 28px;
            height: 2px;
            border-radius: 999px;
            background: var(--z-teal, #51BE78);
        }

        .section-header h2 {
            font-size: clamp(1.9rem, 3vw, 2.5rem);
            color: var(--z-navy, #0B2447);
            margin-bottom: 14px;
            font-weight: 800;
            letter-spacing: -0.02em;
        }

        .section-header p {
            font-size: 1.02rem;
            color: var(--z-slate, #51617A);
            line-height: 1.7;
            max-width: 680px;
            margin: 0 auto;
        }

        .scholarship-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 2rem;
        }

        .scholarship-card {
            background: var(--z-white, #fff);
            border-radius: var(--z-r-lg, 22px);
            overflow: hidden;
            box-shadow: var(--z-shadow-sm, 0 2px 8px rgba(11,36,71,.06));
            border: 1px solid var(--z-border, #E4EAF2);
            display: flex;
            flex-direction: column;
            transition: transform 0.35s var(--z-ease, ease), box-shadow 0.35s var(--z-ease, ease);
        }

        .scholarship-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--z-shadow-lg, 0 28px 56px -16px rgba(11,36,71,.2));
        }

        /* Media */
        .card-media {
            position: relative;
            height: 200px;
            overflow: hidden;
        }

        .card-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s var(--z-ease, ease);
        }

        .scholarship-card:hover .card-media img {
            transform: scale(1.06);
        }

        .card-media-scrim {
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(7,26,54,0.55) 0%, rgba(7,26,54,0) 45%, rgba(7,26,54,0.05) 100%);
            pointer-events: none;
        }

        .card-media-top {
            position: absolute;
            top: 14px;
            left: 14px;
            right: 14px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
        }

        .card-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 0.4rem 0.85rem;
            background: rgba(11, 36, 71, 0.55);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            border: 1px solid rgba(255,255,255,0.25);
            color: #fff;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            white-space: nowrap;
        }

        .card-badge i {
            color: #8FE0AB;
        }

        .card-save-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            flex-shrink: 0;
            border-radius: 50%;
            border: 1px solid rgba(255,255,255,0.3);
            background: rgba(11, 36, 71, 0.55);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            color: #fff;
            cursor: pointer;
            transition: all 0.25s ease;
        }

        .card-save-btn:hover {
            background: var(--z-teal, #51BE78);
            border-color: var(--z-teal, #51BE78);
            transform: translateY(-2px);
        }

        .card-save-btn.is-saved {
            background: var(--z-teal, #51BE78);
            border-color: var(--z-teal, #51BE78);
        }

        .card-urgency {
            position: absolute;
            left: 14px;
            bottom: 14px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 0.35rem 0.75rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            color: #fff;
            background: rgba(81, 190, 120, 0.92);
        }

        .card-urgency.is-urgent { background: rgba(229, 62, 62, 0.92); }
        .card-urgency.is-soon { background: rgba(214, 158, 46, 0.92); }
        .card-urgency.is-closed { background: rgba(113, 128, 150, 0.92); }

        /* Body */
        .card-body {
            padding: 1.5rem 1.5rem 1.75rem;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .card-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 0.85rem;
        }

        .card-tag {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 0.3rem 0.7rem;
            background: var(--z-teal-soft, rgba(81, 190, 120,.1));
            color: var(--z-teal-dark, #3FA865);
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .card-title {
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--z-navy, #0B2447);
            line-height: 1.35;
            letter-spacing: -0.01em;
            margin: 0 0 0.6rem;
        }

        .card-desc {
            font-size: 0.92rem;
            color: var(--z-slate, #51617A);
            line-height: 1.65;
            margin: 0 0 0.75rem;
        }

        .card-field {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 0.85rem;
            color: var(--z-slate-light, #7C8CA5);
            margin: 0 0 1.1rem;
        }

        .card-field i {
            margin-top: 3px;
            color: var(--z-teal, #51BE78);
        }

        .card-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            padding: 0.9rem 1rem;
            margin-top: auto;
            margin-bottom: 1.1rem;
            background: var(--z-bg, #F5F8FB);
            border: 1px solid var(--z-border, #E4EAF2);
            border-radius: var(--z-r-md, 16px);
        }

        .card-stat {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .card-stat + .card-stat {
            border-left: 1px solid var(--z-border, #E4EAF2);
            padding-left: 12px;
        }

        .card-stat-value {
            font-size: 0.95rem;
            font-weight: 800;
            color: var(--z-navy, #0B2447);
        }

        .card-stat-label {
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--z-slate-light, #7C8CA5);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .card-posted {
            font-size: 0.78rem;
            color: var(--z-slate-light, #7C8CA5);
        }

        /* Apply Button */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            padding: 0.8rem 1.5rem;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.9rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-primary {
            background: var(--z-teal, #51BE78);
            color: #fff;
            box-shadow: var(--z-shadow-teal, 0 10px 24px -8px rgba(81, 190, 120,.45));
        }

        .btn-primary:hover {
            background: var(--z-teal-dark, #3FA865);
            transform: translateY(-2px);
            box-shadow: 0 14px 28px -8px rgba(81, 190, 120, 0.55);
            color: #fff;
        }

        .btn-primary i {
            transition: transform 0.25s ease;
        }

        .btn-primary:hover i {
            transform: translateX(3px);
        }

        /* No Scholarships Message */
        .scholarship-cards > .no-results {
            grid-column: 1 / -1;
            text-align: center;
            padding: 4rem 2rem;
            color: var(--z-slate, #51617A);
            font-size: 1.05rem;
            background: #fff;
            border-radius: var(--z-r-lg, 22px);
            border: 2px dashed var(--z-border, #E4EAF2);
        }

        .scholarship-cards > .no-results i {
            display: block;
            font-size: 2.2rem;
            color: var(--z-teal, #51BE78);
            margin-bottom: 1rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .scholarship-section {
                padding: 3rem 1.25rem 4rem;
            }

            .scholarship-cards {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }

            .card-media {
                height: 180px;
            }

            .card-body {
                padding: 1.25rem;
            }
        }

        @media (max-width: 480px) {
            .card-media {
                height: 160px;
            }

            .card-title {
                font-size: 1.125rem;
            }

            .card-footer {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }

            .card-footer .btn-primary {
                width: 100%;
                justify-content: center;
            }

            .card-posted {
                text-align: center;
            }
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Stats Section */
        .stats-section {
            background: linear-gradient(135deg, var(--primaryy) 0%, var(--secondaryy) 100%);
            background: whitesmoke;
            padding: 50px 0;
            margin-top: 50px;
            border-radius: 12px;
            box-shadow: #1a365d;
        }

        .stats-container {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 25px;
            
        }

        .stat-item {
            text-align: center;
            flex: 1;
            min-width: 150px;
              background: whitesmoke;
              border-radius: 10px;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        /* No Results State */
     
      
  </style>
  <link rel="stylesheet" href="premium.css?v=20261104e">
  <!-- Site header (shared) -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Mulish:wght@300;400;600;700&display=swap">
  <link rel="stylesheet" href="zf-header.css?v=20261104undo">
  <link rel="stylesheet" href="zf-sections.css?v=20261105f">
  <link rel="stylesheet" href="assets/css/zf-scholarships.css?v=20261105b">
</head>
<body>
    <div id="page-preloader">
        <div class="spinner"></div>
    </div>
    <!-- Scroll Progress Bar -->
    <div class="progress-container">
        <div class="progress-bar" id="progressBar"></div>
    </div>

    <!-- ZF-HEADER:START -->
    <?php include __DIR__ . '/includes/site-header.php'; ?>
    <!-- ZF-HEADER:END -->
        <!-- Hero Section -->
    <section id="home" class="hero" data-aos="fade-up" data-aos-duration="1000" style="display: none;">
       
    </section>

   <!-- Page title band (Grandoria-style) -->
    <section class="zf-pagetitle">
        <div class="container zf-pagetitle__inner">
            <h1 class="zf-pagetitle__title">Scholarships</h1>
            <nav aria-label="Breadcrumb">
                <ol class="zf-pagetitle__crumbs">
                    <li><a href="index.php">Home</a></li>
                    <li aria-current="page">Scholarships</li>
                </ol>
            </nav>
        </div>
    </section>

    <!-- Scholarship discovery (live from the admin-managed catalogue) -->
    <section class="zfx" id="scholarships" aria-labelledby="zfx-title">
      <div class="container">
        <div class="zfx-intro">
          <div>
            <span class="zfx-eyebrow"><i class="fas fa-graduation-cap" aria-hidden="true"></i> Scholarship finder</span>
            <h2 id="zfx-title">Find a scholarship that fits your plans</h2>
            <p>Every opportunity here is reviewed by the Zebra Foundation team. Filter by country, level and funding, read the full details, then apply in minutes.</p>
          </div>
          <dl class="zfx-kpis">
            <div><dt>Open now</dt><dd><?= (int) $stats['open'] ?></dd></div>
            <div><dt>Countries</dt><dd><?= (int) $stats['countries'] ?></dd></div>
            <div><dt>Fully funded</dt><dd><?= (int) $stats['full'] ?></dd></div>
          </dl>
        </div>

        <form class="zfx-search" method="get" action="scholarships.php#scholarships" role="search" aria-label="Search scholarships" id="zfxForm">
          <div class="zfx-search__main">
            <label class="zfx-field zfx-field--q">
              <span class="zfx-sr">Keyword</span>
              <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
              <input type="search" name="q" value="<?= $e($f['q']) ?>" placeholder="Search by title, university, field…" maxlength="100">
            </label>
            <label class="zfx-field">
              <span class="zfx-sr">Country</span>
              <i class="fas fa-earth-africa" aria-hidden="true"></i>
              <select name="country"><option value="">All countries</option>
                <?php foreach ($facets['countries'] as $c): ?><option value="<?= $e($c) ?>"<?= strcasecmp($c, $f['country']) === 0 ? ' selected' : '' ?>><?= $e(zf_sch_country($c)) ?></option><?php endforeach; ?>
              </select>
            </label>
            <label class="zfx-field">
              <span class="zfx-sr">Study level</span>
              <i class="fas fa-user-graduate" aria-hidden="true"></i>
              <select name="level"><option value="">All study levels</option>
                <?php foreach ($opts['levels'] as $k => $l): ?><option value="<?= $e($k) ?>"<?= $f['level'] === $k ? ' selected' : '' ?>><?= $e($l) ?></option><?php endforeach; ?>
              </select>
            </label>
            <button type="submit" class="zfx-btn"><i class="fas fa-magnifying-glass" aria-hidden="true"></i> Search</button>
          </div>

          <details class="zfx-adv"<?= $advancedOn ? ' open' : '' ?>>
            <summary><i class="fas fa-sliders" aria-hidden="true"></i> More filters<?php $advN = count(array_intersect(array_keys($active), ['university', 'degree', 'mode', 'field', 'category', 'funding', 'status', 'before', 'fully', 'featured'])); if ($advN): ?> <span class="zfx-pill"><?= $advN ?></span><?php endif; ?><i class="fas fa-chevron-down zfx-adv__caret" aria-hidden="true"></i></summary>
            <div class="zfx-adv__grid">
              <label class="zfx-lbl">University
                <select name="university"><option value="">Any university</option>
                  <?php foreach ($facets['universities'] as $u): ?><option value="<?= $e($u) ?>"<?= $f['university'] === $u ? ' selected' : '' ?>><?= $e($u) ?></option><?php endforeach; ?>
                </select></label>
              <label class="zfx-lbl">Degree type
                <select name="degree"><option value="">Any degree type</option>
                  <?php foreach ($opts['degree_groups'] as $k => $l): ?><option value="<?= $e($k) ?>"<?= $f['degree'] === $k ? ' selected' : '' ?>><?= $e($l) ?></option><?php endforeach; ?>
                </select></label>
              <label class="zfx-lbl">Field of study
                <select name="field"><option value="">Any field</option>
                  <?php foreach ($facets['fields'] as $x): ?><option value="<?= $e($x) ?>"<?= $f['field'] === $x ? ' selected' : '' ?>><?= $e($x) ?></option><?php endforeach; ?>
                </select></label>
              <label class="zfx-lbl">Scholarship category
                <select name="category"><option value="">Any category</option>
                  <?php foreach ($opts['categories'] as $x): ?><option value="<?= $e($x) ?>"<?= $f['category'] === $x ? ' selected' : '' ?>><?= $e($x) ?></option><?php endforeach; ?>
                </select></label>
              <label class="zfx-lbl">Funding type
                <select name="funding"><option value="">Any funding</option>
                  <?php foreach ($opts['funding'] as $x): ?><option value="<?= $e($x) ?>"<?= $f['funding'] === $x ? ' selected' : '' ?>><?= $e($x) ?></option><?php endforeach; ?>
                </select></label>
              <label class="zfx-lbl">Study mode
                <select name="mode"><option value="">Any mode</option>
                  <?php foreach ($opts['modes'] as $x): ?><option value="<?= $e($x) ?>"<?= $f['mode'] === $x ? ' selected' : '' ?>><?= $e($x) ?></option><?php endforeach; ?>
                </select></label>
              <label class="zfx-lbl">Application status
                <select name="status"><option value="">Any status</option>
                  <option value="available"<?= $f['status'] === 'available' ? ' selected' : '' ?>>Open or opening soon</option>
                  <?php foreach ($opts['states'] as $k => $l): ?><option value="<?= $e($k) ?>"<?= $f['status'] === $k ? ' selected' : '' ?>><?= $e($l) ?></option><?php endforeach; ?>
                </select></label>
              <label class="zfx-lbl">Deadline on or before
                <input type="date" name="before" value="<?= $e($f['before']) ?>"></label>
              <div class="zfx-checks">
                <label class="zfx-check"><input type="checkbox" name="fully" value="1"<?= $f['fully'] ? ' checked' : '' ?>><span>Fully funded only</span></label>
                <label class="zfx-check"><input type="checkbox" name="featured" value="1"<?= $f['featured'] ? ' checked' : '' ?>><span>Featured only</span></label>
              </div>
            </div>
          </details>

          <div class="zfx-results">
            <p aria-live="polite"><?php if ($result['total']): ?>Showing <b><?= $from ?>–<?= $to ?></b> of <b><?= (int) $result['total'] ?></b> scholarship<?= $result['total'] === 1 ? '' : 's' ?><?php else: ?>No scholarships found<?php endif; ?></p>
            <label class="zfx-sort">Sort by
              <select name="sort" data-autosubmit>
                <?php foreach (['recommended' => 'Recommended', 'deadline' => 'Deadline: soonest', 'newest' => 'Newest', 'value' => 'Highest value', 'title' => 'Title A–Z'] as $k => $l): ?>
                  <option value="<?= $k ?>"<?= $f['sort'] === $k ? ' selected' : '' ?>><?= $l ?></option>
                <?php endforeach; ?>
              </select></label>
          </div>
          <?php if ($active): ?>
            <ul class="zfx-chips" aria-label="Active filters">
              <?php foreach ($active as $k => $label): ?>
                <li><a href="<?= $e($query([$k => in_array($k, ['fully', 'featured'], true) ? 0 : ''])) ?>" aria-label="Remove filter <?= $e($label) ?>"><?= $e($label) ?> <i class="fas fa-xmark" aria-hidden="true"></i></a></li>
              <?php endforeach; ?>
              <li><a class="is-clear" href="scholarships.php#scholarships">Clear all</a></li>
            </ul>
          <?php endif; ?>
        </form>

        <?php if (!$result['rows']): ?>
          <div class="zfx-empty">
            <span class="zfx-empty__ico"><i class="fas fa-magnifying-glass" aria-hidden="true"></i></span>
            <h3><?= $active ? 'No scholarships match these filters' : 'New scholarships are on the way' ?></h3>
            <p><?= $active ? 'Try removing a filter or searching for something broader.' : 'Our team publishes new opportunities regularly. Subscribe to the newsletter in the footer to hear first.' ?></p>
            <?php if ($active): ?><a class="zfx-btn" href="scholarships.php#scholarships">Show all scholarships</a><?php endif; ?>
          </div>
        <?php else: ?>
          <div class="zfx-grid">
            <?php foreach ($result['rows'] as $s):
                $st    = zf_sch_state($s);
                $sid   = (int) $s['id'];
                $title = zf_sch_title($s['title']);
                $img   = zf_sch_media($s['image_path'], 'zebra/') ?: zf_sch_media($s['banner_image'], 'zebra/');
                $logo  = zf_sch_media($s['university_logo'], 'zebra/');
                $full  = !empty($s['is_fully_funded']) || $s['funding_type'] === 'Fully funded';
                $award = trim((string) $s['award_summary']) ?: (!empty($s['estimated_value']) ? 'Up to ' . zf_sch_money($s['estimated_value'], $s['currency']) : (($s['tuition_coverage'] ?? '') === 'full' ? '100% tuition' : ($s['tuition_coverage_percentage'] ? (int) $s['tuition_coverage_percentage'] . '% tuition' : '')));
                $where = implode(', ', array_filter([trim((string) $s['city']), zf_sch_country($s['country'])]));
                $elig  = zf_sch_lines($s['eligibility'])[0] ?? '';
                $nats  = zf_sch_list($s['eligible_nationalities']);
                if ($elig === '' && $nats) $elig = 'Open to: ' . implode(', ', array_slice($nats, 0, 4)) . (count($nats) > 4 ? '…' : '');
            ?>
            <article class="zfx-card<?= !empty($s['is_featured']) ? ' is-featured' : '' ?><?= $st['key'] === 'closed' ? ' is-closed' : '' ?>">
              <a class="zfx-card__media" href="apply.php?id=<?= $sid ?>" tabindex="-1" aria-hidden="true">
                <?php if ($img): ?><img src="<?= $e($img) ?>" alt="" loading="lazy"><?php else: ?><span class="zfx-card__fb"><i class="fas fa-graduation-cap"></i></span><?php endif; ?>
                <span class="zfx-card__badges">
                  <?php if (!empty($s['is_featured'])): ?><span class="zfx-badge zfx-badge--feat"><i class="fas fa-star"></i> Featured</span><?php endif; ?>
                  <?php if ($full): ?><span class="zfx-badge zfx-badge--full"><i class="fas fa-circle-check"></i> Fully funded</span><?php endif; ?>
                </span>
                <span class="zfx-state zfx-state--<?= $st['tone'] ?>"><span class="zfx-dot"></span><?= $e($st['label']) ?></span>
              </a>
              <div class="zfx-card__body">
                <div class="zfx-card__inst">
                  <?php if ($logo): ?><img src="<?= $e($logo) ?>" alt="" loading="lazy"><?php else: ?><span class="zfx-card__inst-ico"><i class="fas fa-building-columns"></i></span><?php endif; ?>
                  <span><b><?= $e($s['university_name'] ?: 'Multiple institutions') ?></b><small><i class="fas fa-location-dot"></i> <?= $e($where ?: 'Worldwide') ?></small></span>
                </div>
                <h3 class="zfx-card__title"><a href="apply.php?id=<?= $sid ?>"><?= $e($title) ?></a></h3>
                <?php $ex = zf_sch_excerpt($s['overview'] ?: $s['description'], 130); if ($ex !== ''): ?><p class="zfx-card__desc"><?= $e($ex) ?></p><?php endif; ?>
                <ul class="zfx-tags">
                  <?php if ($s['category']): ?><li><?= $e($s['category']) ?></li><?php endif; ?>
                  <?php if ($s['funding_type'] && !$full): ?><li><?= $e($s['funding_type']) ?></li><?php endif; ?>
                  <?php if ($s['fields']): ?><li title="<?= $e(implode(', ', $s['fields'])) ?>"><?= $e($s['fields'][0]) ?><?= count($s['fields']) > 1 ? ' +' . (count($s['fields']) - 1) : '' ?></li><?php endif; ?>
                </ul>
                <dl class="zfx-facts">
                  <div><dt>Award</dt><dd><?= $e($award ?: 'See details') ?></dd></div>
                  <div><dt>Level</dt><dd><?= $e(zf_sch_level($s['study_type'])) ?></dd></div>
                  <div><dt>Deadline</dt><dd><?= $e(date('j M Y', strtotime($s['deadline']))) ?></dd></div>
                </dl>
                <?php if ($elig !== ''): ?><p class="zfx-elig"><i class="fas fa-list-check" aria-hidden="true"></i> <?= $e(mb_strimwidth($elig, 0, 110, '…')) ?></p><?php endif; ?>
                <div class="zfx-card__foot">
                  <a class="zfx-btn zfx-btn--ghost" href="apply.php?id=<?= $sid ?>">View details</a>
                  <?php if ($st['can_apply']): ?>
                    <a class="zfx-btn" href="apply.php?id=<?= $sid ?>#apply">Apply now <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                  <?php else: ?>
                    <span class="zfx-btn is-disabled" aria-disabled="true"><i class="fas fa-lock" aria-hidden="true"></i> <?= $st['key'] === 'upcoming' ? 'Not open yet' : 'Closed' ?></span>
                  <?php endif; ?>
                </div>
              </div>
            </article>
            <?php endforeach; ?>
          </div>

          <?php if ($result['pages'] > 1): $p = $result['page']; ?>
          <nav class="zfx-pager" aria-label="Scholarship pages">
            <a class="<?= $p <= 1 ? 'is-off' : '' ?>" href="<?= $e($query(['page' => max(1, $p - 1)])) ?>" aria-label="Previous page"><i class="fas fa-chevron-left"></i></a>
            <?php for ($i = 1; $i <= $result['pages']; $i++):
                if ($i !== 1 && $i !== $result['pages'] && abs($i - $p) > 2) { if (abs($i - $p) === 3) echo '<span class="zfx-pager__gap">…</span>'; continue; } ?>
              <a href="<?= $e($query(['page' => $i])) ?>"<?= $i === $p ? ' class="is-on" aria-current="page"' : '' ?>><?= $i ?></a>
            <?php endfor; ?>
            <a class="<?= $p >= $result['pages'] ? 'is-off' : '' ?>" href="<?= $e($query(['page' => min($result['pages'], $p + 1)])) ?>" aria-label="Next page"><i class="fas fa-chevron-right"></i></a>
          </nav>
          <?php endif; ?>
        <?php endif; ?>

        <div class="zfx-help">
          <div><b>Have a student account?</b><span>Track your applications, messages and offer letters in the student portal.</span></div>
          <a class="zfx-btn zfx-btn--ghost" href="zebra/User.php"><i class="fas fa-user-graduate" aria-hidden="true"></i> Student portal</a>
        </div>
      </div>
    </section>

<!-- ZF-FOOTER:START -->
<?php include __DIR__ . '/includes/site-footer.php'; ?>
<!-- ZF-FOOTER:END -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (window.AOS) AOS.init({ duration: 800, once: true, offset: 80 });

  // Mobile navigation toggle
  var hamburger = document.querySelector('.hamburger'), navLinks = document.querySelector('.nav-links');
  if (hamburger && navLinks) {
    hamburger.addEventListener('click', function () {
      navLinks.classList.toggle('active');
      hamburger.innerHTML = navLinks.classList.contains('active') ? '<i class="fas fa-times"></i>' : '<i class="fas fa-bars"></i>';
    });
  }

  // Header + progress bar on scroll
  window.addEventListener('scroll', function () {
    var header = document.getElementById('header'); if (header) header.classList.toggle('scrolled', window.scrollY > 50);
    var bar = document.getElementById('progressBar');
    if (bar) { var h = document.documentElement.scrollHeight - document.documentElement.clientHeight; bar.style.width = (h > 0 ? (document.documentElement.scrollTop / h) * 100 : 0) + '%'; }
  }, { passive: true });

  // Filters: dropdowns apply instantly; the Search button still works without JS
  var form = document.getElementById('zfxForm');
  if (form) form.querySelectorAll('select, input[type=checkbox], input[type=date]').forEach(function (el) {
    el.addEventListener('change', function () { form.submit(); });
  });
});
// Preloader
window.addEventListener('load', function () {
  var p = document.getElementById('page-preloader');
  if (p) { p.classList.add('fade-out'); setTimeout(function () { p.style.display = 'none'; }, 500); }
});
</script>
    <script src="newsletter.js" defer></script>
<script src="zf-header.js?v=20261104b" defer></script>
<!-- Cookie consent (Consent Mode v2) + Google Analytics, loaded only after consent -->
<script src="cookie-consent.js" defer></script>
<script src="zf-analytics.js?v=20261106" defer></script>
</body>
</html>
