/* Services carousel: arrow buttons, autoplay (pauses on hover/focus/touch, off for reduced motion), loops */
(function () {
  function init() {
    var track = document.getElementById('zfSvcTrack');
    if (!track) return;
    var root = track.closest('.zf-svc__carousel');
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function step() {
      var card = track.querySelector('.zf-svc__card');
      if (!card) return track.clientWidth;
      var gap = parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap) || 0;
      return card.getBoundingClientRect().width + gap;
    }
    function atEnd()   { return track.scrollLeft + track.clientWidth >= track.scrollWidth - 4; }
    function atStart() { return track.scrollLeft <= 4; }

    function go(dir) {
      if (dir > 0 && atEnd())        track.scrollTo({ left: 0, behavior: 'smooth' });
      else if (dir < 0 && atStart()) track.scrollTo({ left: track.scrollWidth, behavior: 'smooth' });
      else                           track.scrollBy({ left: dir * step(), behavior: 'smooth' });
    }

    root.querySelectorAll('.zf-svc__arrow').forEach(function (btn) {
      btn.addEventListener('click', function () { go(parseInt(btn.dataset.dir, 10)); restart(); });
    });
    track.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') { e.preventDefault(); go(1); }
      if (e.key === 'ArrowLeft')  { e.preventDefault(); go(-1); }
    });

    // Autoplay
    var timer = null, paused = false;
    function start() { if (reduce || timer) return; timer = setInterval(function () { if (!paused && !document.hidden) go(1); }, 5000); }
    function stop()  { clearInterval(timer); timer = null; }
    function restart() { stop(); start(); }
    root.addEventListener('mouseenter', function () { paused = true; });
    root.addEventListener('mouseleave', function () { paused = false; });
    root.addEventListener('focusin',   function () { paused = true; });
    root.addEventListener('focusout',  function () { paused = false; });
    track.addEventListener('touchstart', function () { paused = true; }, { passive: true });
    track.addEventListener('touchend',   function () { setTimeout(function () { paused = false; }, 4000); }, { passive: true });

    // only run autoplay while the section is on screen
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        entries.forEach(function (en) { if (en.isIntersecting) start(); else stop(); });
      }, { threshold: 0.3 }).observe(root);
    } else { start(); }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
