<?php /* Shared section: DESTINATIONS. Edit here; html pages are rebuilt by tools/build-headers.php */ ?>
<!-- Study Destinations -->
<?php
$zfDest = [
    ['key' => 'india',  'name' => 'India',  'flag' => 'in', 'tagline' => 'The Value Powerhouse',  'badge' => 'Merit Scholarships',
     'img' => 'https://images.unsplash.com/photo-1524492412937-b28074a5d7da?auto=format&fit=crop&w=1400&q=80', 'alt' => 'The Taj Mahal at sunrise',
     'desc' => "World-ranked technical universities, English-taught programmes and some of the most affordable degrees anywhere — including Zebra Foundation's own partner campuses.",
     'unis' => 'LPU · Chandigarh · IIMT', 'courses' => 'B.Tech · MBBS · Business', 'tuition' => '$3K – $8K', 'visa' => 98],
    ['key' => 'china',  'name' => 'China',  'flag' => 'cn', 'tagline' => 'The Scholarship Leader', 'badge' => 'CSC Scholarships',
     'img' => 'https://images.unsplash.com/photo-1508804185872-d7badad00f7d?auto=format&fit=crop&w=1400&q=80', 'alt' => 'The Great Wall of China',
     'desc' => 'Full government scholarships, world-class research laboratories and universities climbing the global rankings faster than anywhere else on earth.',
     'unis' => 'Tsinghua · Zhejiang · Fudan', 'courses' => 'Engineering · MBBS · Intl. Business', 'tuition' => '$3K – $10K', 'visa' => 96],
    ['key' => 'russia', 'name' => 'Russia', 'flag' => 'ru', 'tagline' => 'The STEM Heritage',      'badge' => 'Govt. Quota Seats',
     'img' => 'https://images.unsplash.com/photo-1513326738677-b964603b136d?auto=format&fit=crop&w=1400&q=80', 'alt' => "Saint Basil's Cathedral in Moscow",
     'desc' => 'A century of excellence in medicine, aerospace and the hard sciences — at tuition rates most families can realistically plan for.',
     'unis' => 'Lomonosov MSU · RUDN · Kazan', 'courses' => 'Medicine · Aerospace · Comp. Science', 'tuition' => '$2.5K – $7K', 'visa' => 97],
    ['key' => 'canada', 'name' => 'Canada', 'flag' => 'ca', 'tagline' => 'The Career Gateway',     'badge' => 'Entrance Awards',
     'img' => 'https://images.unsplash.com/photo-1519832979-6fa011b87667?auto=format&fit=crop&w=1400&q=80', 'alt' => 'Moraine Lake in Banff National Park',
     'desc' => 'Co-op work terms, a three-year post-study work permit and a clear route to permanent residency make Canada the long-term play.',
     'unis' => 'Toronto · UBC · McGill', 'courses' => 'Business · Comp. Science · Health Sciences', 'tuition' => '$15K – $35K', 'visa' => 92],
];

// Live count of open scholarships per destination (drives each panel's main button)
$zfOpen = [];
if (isset($conn) && $conn instanceof mysqli) {
    // A database problem must never stop the page rendering (the preloader
    // would then spin forever) — fall back to "no counts" and log it.
    try {
        // Same catalogue as scholarships.php: published + open for applications right now
        if ($res = $conn->query("SELECT LOWER(country) AS c, COUNT(*) AS n FROM scholarships s
                                 WHERE s.status = 'published' AND s.is_closed = 0 AND s.deadline >= CURDATE()
                                   AND (s.opening_date IS NULL OR s.opening_date <= CURDATE())
                                 GROUP BY LOWER(country)")) {
            while ($row = $res->fetch_assoc()) $zfOpen[$row['c']] = (int)$row['n'];
            $res->free();
        }
    } catch (Throwable $e) {
        error_log('destinations-section: ' . $e->getMessage());
    }
}
?>
    <section id="country" class="zf-dest" aria-labelledby="zf-dest-title">
        <div class="container">
            <!-- Section title (same style as Services: uppercase title + accent line, muted subtitle) -->
            <div class="zf-svc__head" data-aos="fade-up">
                <h2 id="zf-dest-title" class="zf-svc__heading">Global Pathways</h2>
                <p class="zf-svc__sub">Study destinations chosen for quality, affordability and opportunity. Four countries, thousands of programmes — we match you to the university, course and scholarship that fit your ambition, then walk with you from application to arrival.</p>
            </div>

            <div class="zf-dest__explorer" data-aos="fade-up" data-aos-delay="100">
                <div class="zf-dest__side">
                <div class="zf-dest__tabs" role="tablist" aria-label="Choose a destination" aria-orientation="vertical">
                    <?php foreach ($zfDest as $i => $d): ?>
                    <button type="button" class="zf-dest__tab" role="tab"
                            id="zf-tab-<?= $d['key'] ?>" aria-controls="zf-panel-<?= $d['key'] ?>"
                            aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" tabindex="<?= $i === 0 ? '0' : '-1' ?>">
                        <span class="zf-dest__num"><?= sprintf('%02d', $i + 1) ?></span>
                        <img class="zf-dest__flag" src="https://flagcdn.com/w80/<?= $d['flag'] ?>.png" alt="" width="32" height="32" loading="lazy">
                        <span class="zf-dest__tabtext">
                            <span class="zf-dest__name"><?= $d['name'] ?></span>
                            <span class="zf-dest__tagline"><?= $d['tagline'] ?></span>
                        </span>
                        <i class="fas fa-arrow-right zf-dest__chev" aria-hidden="true"></i>
                    </button>
                    <?php endforeach; ?>
                </div>
                    <div class="zf-dest__help">
                        <span class="zf-dest__help-icon"><i class="fas fa-headset" aria-hidden="true"></i></span>
                        <p><strong>Not sure which country fits?</strong> Our counsellors compare costs, courses and visas with you — free.</p>
                        <a href="contact.php">Talk to a counsellor <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                    </div>
                </div>

                <div class="zf-dest__stage">
                    <?php foreach ($zfDest as $i => $d):
                        $open = isset($zfOpen[$d['key']]) ? $zfOpen[$d['key']] : 0; ?>
                    <article class="zf-dest__panel<?= $i === 0 ? ' is-active' : '' ?>" role="tabpanel"
                             id="zf-panel-<?= $d['key'] ?>" aria-labelledby="zf-tab-<?= $d['key'] ?>"<?= $i === 0 ? '' : ' hidden' ?>>
                        <div class="zf-dest__media">
                            <img src="<?= $d['img'] ?>" alt="<?= htmlspecialchars($d['alt'], ENT_QUOTES) ?> — study in <?= $d['name'] ?>" loading="<?= $i === 0 ? 'eager' : 'lazy' ?>">
                            <span class="zf-dest__badge"><i class="fas fa-award" aria-hidden="true"></i><?= $d['badge'] ?></span>
                            <div class="zf-dest__caption">
                                <span><?= $d['tagline'] ?></span>
                                <h3>Study in <?= $d['name'] ?></h3>
                            </div>
                        </div>

                        <div class="zf-dest__body">
                            <p class="zf-dest__desc"><?= $d['desc'] ?></p>

                            <dl class="zf-dest__facts">
                                <div>
                                    <dt><i class="fas fa-building-columns" aria-hidden="true"></i>Top universities</dt>
                                    <dd><?= $d['unis'] ?></dd>
                                </div>
                                <div>
                                    <dt><i class="fas fa-book-open-reader" aria-hidden="true"></i>Popular courses</dt>
                                    <dd><?= $d['courses'] ?></dd>
                                </div>
                            </dl>

                            <div class="zf-dest__stats">
                                <div class="zf-dest__stat">
                                    <span class="zf-dest__statlabel">Annual tuition</span>
                                    <strong><?= $d['tuition'] ?></strong>
                                </div>
                                <div class="zf-dest__stat">
                                    <span class="zf-dest__statlabel">Visa success</span>
                                    <div class="zf-dest__ring" style="--p: <?= (int)$d['visa'] ?>" role="img" aria-label="<?= (int)$d['visa'] ?> percent visa success">
                                        <strong><?= (int)$d['visa'] ?>%</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="zf-dest__actions">
                                <?php if ($open > 0): ?>
                                <a href="scholarships.php?country=<?= urlencode($d['key']) ?>" class="zf-dest__btn zf-dest__btn--primary">
                                    View <?= $open ?> open scholarship<?= $open === 1 ? '' : 's' ?> <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                </a>
                                <?php else: ?>
                                <a href="contact.php" class="zf-dest__btn zf-dest__btn--primary">
                                    Ask about <?= $d['name'] ?> <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                </a>
                                <?php endif; ?>
                                <a href="scholarships.php" class="zf-dest__link">All scholarships</a>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
    <script>
    /* Destination explorer: accessible tabs (click, arrow keys, Home/End) */
    (function () {
      var root = document.getElementById('country');
      if (!root) return;
      var tabs = [].slice.call(root.querySelectorAll('.zf-dest__tab'));
      function select(tab, focus) {
        tabs.forEach(function (t) {
          var on = t === tab, panel = document.getElementById(t.getAttribute('aria-controls'));
          t.setAttribute('aria-selected', on ? 'true' : 'false');
          t.tabIndex = on ? 0 : -1;
          if (on) { panel.hidden = false; requestAnimationFrame(function () { panel.classList.add('is-active'); }); }
          else { panel.classList.remove('is-active'); panel.hidden = true; }
        });
        if (focus) tab.focus();
        // On phones the list is a horizontal chip row: scroll only that row (never the page)
        var row = tab.parentElement;
        if (row.scrollWidth > row.clientWidth) {
          row.scrollTo({ left: tab.offsetLeft - (row.clientWidth - tab.offsetWidth) / 2, behavior: 'smooth' });
        }
      }
      tabs.forEach(function (tab, i) {
        tab.addEventListener('click', function () { select(tab, false); });
        tab.addEventListener('keydown', function (e) {
          var k = e.key, n = null;
          if (k === 'ArrowDown' || k === 'ArrowRight') n = tabs[(i + 1) % tabs.length];
          else if (k === 'ArrowUp' || k === 'ArrowLeft') n = tabs[(i - 1 + tabs.length) % tabs.length];
          else if (k === 'Home') n = tabs[0];
          else if (k === 'End') n = tabs[tabs.length - 1];
          if (n) { e.preventDefault(); select(n, true); }
        });
      });
    })();
    </script>
