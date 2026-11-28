/* Site header: mobile menu toggle + sticky main header (shared by all public pages) */
(function () {
  function init() {
    var hdr = document.getElementById('zfHeader');
    if (!hdr) return;
    var toggle = hdr.querySelector('.zf-hdr__toggle');
    var zone = hdr.querySelector('.zf-hdr__zone');

    function setOpen(open) {
      hdr.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    }
    toggle.addEventListener('click', function () { setOpen(!hdr.classList.contains('is-open')); });
    hdr.querySelectorAll('.zf-hdr__menu a').forEach(function (a) {
      a.addEventListener('click', function () { setOpen(false); });
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
    document.addEventListener('click', function (e) { if (!hdr.contains(e.target)) setOpen(false); });
    window.addEventListener('resize', function () { if (window.innerWidth > 991) setOpen(false); });

    var ticking = false;
    function onScroll() {
      hdr.classList.toggle('is-stuck', zone.getBoundingClientRect().top <= 0);
      ticking = false;
    }
    window.addEventListener('scroll', function () {
      if (!ticking) { ticking = true; requestAnimationFrame(onScroll); }
    }, { passive: true });
    onScroll();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();

/* Back-to-top button: the pages' older "smooth scroll" script cancels every "#..." link and then
   finds no element for "#top", so the button did nothing. Handle it first (capture phase). */
document.addEventListener('click', function (e) {
  var btn = e.target.closest && e.target.closest('.float-btn');
  if (!btn) return;
  e.preventDefault();
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
  if (history.replaceState) history.replaceState(null, '', location.pathname + location.search);
}, true);
