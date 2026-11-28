<?php /* Shared section: STATS. Edit here; html pages are rebuilt by tools/build-headers.php */ ?>
<section class="zf-stats" aria-label="Zebra Foundation in numbers">
    <div class="zf-stats__bg" aria-hidden="true"></div>
    <div class="zf-stats__row">
        <div class="zf-stat">
            <span class="zf-stat__num" data-count="500" data-suffix="+">500+</span>
            <span class="zf-stat__label">Scholarships awarded</span>
        </div>
        <span class="zf-stats__line" aria-hidden="true"></span>
        <div class="zf-stat">
            <span class="zf-stat__num" data-count="1200" data-suffix="+">1,200+</span>
            <span class="zf-stat__label">Students helped</span>
        </div>
        <span class="zf-stats__line" aria-hidden="true"></span>
        <div class="zf-stat">
            <span class="zf-stat__num" data-count="5">5</span>
            <span class="zf-stat__label">Years of service</span>
        </div>
        <span class="zf-stats__line" aria-hidden="true"></span>
        <div class="zf-stat">
            <span class="zf-stat__num" data-count="50" data-suffix="+">50+</span>
            <span class="zf-stat__label">Workshops supported</span>
        </div>
    </div>
</section>
<script>
/* Count-up for the stats band (numbers are already correct in the HTML; this only animates them) */
(function () {
  var nums = document.querySelectorAll('.zf-stat__num[data-count]');
  if (!nums.length || !('IntersectionObserver' in window)) return;
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var fmt = function (n) { return n.toLocaleString('en-US'); };
  var run = function (el) {
    var target = parseInt(el.dataset.count, 10) || 0, suffix = el.dataset.suffix || '', start = null, dur = 1800;
    function step(ts) {
      if (start === null) start = ts;
      var p = Math.min(1, (ts - start) / dur), eased = 1 - Math.pow(1 - p, 3);
      el.textContent = fmt(Math.round(target * eased)) + suffix;
      if (p < 1) requestAnimationFrame(step);
    }
    el.textContent = '0' + suffix;
    requestAnimationFrame(step);
  };
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (e) { if (e.isIntersecting) { run(e.target); io.unobserve(e.target); } });
  }, { threshold: 0.6 });
  nums.forEach(function (el) { io.observe(el); });
})();
</script>
