<?php
/**
 * Regenerates shared sections inside static .html pages from their PHP source files.
 *
 * Usage (from C:\xampp\htdocs\html):   C:\xampp\php\php.exe tools\build-headers.php
 *
 * Each block in a page is delimited by markers and fully replaced:
 *   <!-- ZF-HEADER:START -->   ... <!-- ZF-HEADER:END -->     <- includes/site-header.php
 *   <!-- ZF-SERVICES:START --> ... <!-- ZF-SERVICES:END -->   <- includes/services-section.php
 *   ABOUT / STATS / DESTINATIONS / IMPACT / REVIEWS / FOOTER  <- matching files in includes/
 * Note: html pages get a snapshot. Re-run after editing an include (and once a year for the footer year).
 * Database-driven parts (reviews, open-scholarship buttons) use their no-database fallbacks in snapshots.
 * PHP pages include these files directly and are skipped.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }

$root = dirname(__DIR__);

$blocks = [
    'HEADER'   => ['source' => 'includes/site-header.php',
                   'pages'  => ['about.html', 'services.html', 'testimonials.html', 'PrivacyPolicy.html', 'Terms_Service.html']],
    'SERVICES' => ['source' => 'includes/services-section.php',
                   'pages'  => ['services.html']],
    'ABOUT'        => ['source' => 'includes/about-section.php',        'pages' => ['about.html']],
    'STATS'        => ['source' => 'includes/stats-section.php',        'pages' => ['about.html']],
    'DESTINATIONS' => ['source' => 'includes/destinations-section.php', 'pages' => ['about.html']],
    'IMPACT'       => ['source' => 'includes/impact-gallery.php',       'pages' => ['about.html']],
    'REVIEWS'      => ['source' => 'includes/reviews-section.php',      'pages' => ['testimonials.html']],
    'FOOTER'       => ['source' => 'includes/site-footer.php',
                       'pages'  => ['about.html', 'services.html', 'testimonials.html', 'PrivacyPolicy.html', 'Terms_Service.html']],
];

foreach ($blocks as $name => $cfg) {
    foreach ($cfg['pages'] as $page) {
        $path = $root . DIRECTORY_SEPARATOR . $page;
        if (!is_file($path)) { echo "[$name] skip (missing): $page\n"; continue; }

        $zfActive = $page;               // used by site-header.php to highlight the current link
        ob_start();
        include $root . '/' . $cfg['source'];
        $html = ob_get_clean();

        $src = file_get_contents($path);
        $re  = '/(<!-- ZF-' . $name . ':START -->)(.*?)(<!-- ZF-' . $name . ':END -->)/s';
        if (!preg_match($re, $src)) { echo "[$name] no markers: $page\n"; continue; }

        $out = preg_replace_callback($re, function ($m) use ($html) {
            return $m[1] . "\n" . $html . '    ' . $m[3];
        }, $src, 1);

        if ($out !== $src) { file_put_contents($path, $out); echo "[$name] updated: $page\n"; }
        else               { echo "[$name] unchanged: $page\n"; }
    }
}
