/* =====================================================================
   ZEBRA MOTION — behaviour for assets/css/zmotion.css
   Shared by the admin console and the student portal. Does nothing when
   the visitor prefers reduced motion (html.zm is never set then).
   ===================================================================== */
(function () {
  'use strict';
  var d = document.documentElement;
  if (!d.classList.contains('zm')) return;

  var main = document.querySelector('.zx-main');
  var ownDashboard = d.classList.contains('zdm-js');   // admin home has its own motion

  /* ---------------------------------------------------------- Stagger indexes */
  function index(list, prop, max) {
    for (var i = 0; i < list.length; i++) list[i].style.setProperty(prop, Math.min(i, max));
  }
  index(document.querySelectorAll('.zx-tabs a'), '--zm-i', 6);
  index(document.querySelectorAll('.zx-head__right > *'), '--zm-i', 8);
  index(document.querySelectorAll('.zx-rail__nav > a, .zx-rail__nav > .zx-rail__label'), '--zm-i', 18);

  var blocks = [];
  if (main) {
    var vh = window.innerHeight || 800;
    var n = 0;
    Array.prototype.forEach.call(main.children, function (el) {
      if (/^(SCRIPT|STYLE|LINK)$/.test(el.tagName)) return;
      var r = el.getBoundingClientRect();
      if (!r.width && !r.height) return;                 // hidden (modals, toasts …)
      // Blocks that start below the fold wait for the scroll; the rest cascade now.
      if (!ownDashboard && r.top > vh * 0.92) { el.classList.add('zm-later'); blocks.push(el); return; }
      el.style.setProperty('--zm-i', Math.min(n++, 7));
    });

    main.querySelectorAll('tbody').forEach(function (tb) {
      index(tb.children, '--zm-r', 14);
    });
    main.querySelectorAll('.za-grid').forEach(function (g) { index(g.children, '--zm-c', 8); });
    var stats = main.querySelectorAll('.za-stat');
    stats.forEach(function (s) {
      var sib = Array.prototype.indexOf.call(s.parentNode.children, s);
      s.style.setProperty('--zm-c', Math.min(sib, 8));
    });
  }

  /* ---------------------------------------------------------- Scroll reveal */
  function reveal(el) {
    el.classList.add('zm-in');
    setTimeout(function () { el.classList.add('zm-settled'); }, 1600);
  }
  /* Position check instead of IntersectionObserver: a block that is
     jumped over (End key, anchor link, fast fling) is above the viewport
     without ever "intersecting", and must still be shown. */
  if (blocks.length) {
    var queued = false;
    var check = function () {
      queued = false;
      var edge = window.innerHeight * 0.92;
      blocks = blocks.filter(function (b) {
        if (b.getBoundingClientRect().top < edge) { reveal(b); return false; }
        return true;
      });
      if (!blocks.length) {
        window.removeEventListener('scroll', onScroll);
        window.removeEventListener('resize', onScroll);
      }
    };
    var onScroll = function () { if (!queued) { queued = true; requestAnimationFrame(check); } };
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
  }

  /* ---------------------------------------------------------- Entrance done
     Switch the entrance rules off once they've played, so a modal or a
     filtered table row that is shown later doesn't replay them. */
  function whenGo(fn) {
    if (d.classList.contains('zm-go')) return fn();
    var mo = new MutationObserver(function () {
      if (d.classList.contains('zm-go')) { mo.disconnect(); fn(); }
    });
    mo.observe(d, { attributes: true, attributeFilter: ['class'] });
  }
  whenGo(function () {
    setTimeout(function () { d.classList.add('zm-done'); }, 2000);
  });

  /* ---------------------------------------------------------- Reading progress */
  var bar = document.createElement('div');
  bar.className = 'zm-progress';
  bar.setAttribute('aria-hidden', 'true');
  document.body.appendChild(bar);
  if (!(window.CSS && CSS.supports && CSS.supports('animation-timeline: scroll()'))) {
    var ticking = false;
    var paint = function () {
      ticking = false;
      var max = document.documentElement.scrollHeight - window.innerHeight;
      bar.style.scale = (max > 0 ? Math.min(1, window.scrollY / max) : 0) + ' 1';
    };
    window.addEventListener('scroll', function () {
      if (!ticking) { ticking = true; requestAnimationFrame(paint); }
    }, { passive: true });
    paint();
  }

  /* ---------------------------------------------------------- Press feedback
     A quick squeeze on press and a springy release. Uses the Web Animations
     API on the `scale` property, so existing CSS transitions are untouched. */
  var PRESS = '.za-btn, .zs-btn, .btn, .zd-btn, .zx-new, .zx-round, .zx-tabs a, .zx-rail__nav a, .zx-rail__theme button, .za-stat a, .zd-stat';
  var pressed = null, pressAnim = null;
  if (Element.prototype.animate) {
    document.addEventListener('pointerdown', function (e) {
      if (e.button !== 0) return;
      var el = e.target.closest(PRESS);
      if (!el || el.disabled) return;
      pressed = el;
      pressAnim = el.animate([{ scale: 1 }, { scale: 0.96 }], { duration: 110, easing: 'ease-out', fill: 'forwards' });
    }, { passive: true });
    var release = function () {
      if (!pressed) return;
      var el = pressed; pressed = null;
      if (pressAnim) { pressAnim.cancel(); pressAnim = null; }
      el.animate([{ scale: 0.96 }, { scale: 1.015, offset: 0.55 }, { scale: 1 }],
                 { duration: 380, easing: 'cubic-bezier(.22,1,.36,1)' });
    };
    document.addEventListener('pointerup', release, { passive: true });
    document.addEventListener('pointercancel', release, { passive: true });
  }

  /* ---------------------------------------------------------- Theme circle reveal
     Wraps the existing light/dark buttons: the page re-paints inside a
     circle that grows from the button. The original click handlers still
     do the actual switching. */
  if (document.startViewTransition) {
    var replaying = false;
    document.addEventListener('click', function (e) {
      if (replaying) return;
      var btn = e.target.closest('[data-za-theme-set], [data-theme-set], [data-theme-toggle]');
      if (!btn) return;
      var isDark = d.getAttribute('data-theme') === 'dark';
      var want = btn.getAttribute('data-za-theme-set') || btn.getAttribute('data-theme-set');
      if (want && (want === 'dark') === isDark) return;   // already in that mode

      e.stopImmediatePropagation();
      e.preventDefault();
      var x = e.clientX, y = e.clientY;
      if (!e.detail || (!x && !y)) {                      // keyboard: grow from the button centre
        var r = btn.getBoundingClientRect();
        x = r.left + r.width / 2; y = r.top + r.height / 2;
      }
      var radius = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));

      d.classList.add('zm-theme-vt');
      var vt = document.startViewTransition(function () {
        replaying = true;
        try { btn.click(); } finally { replaying = false; }
      });
      vt.ready.then(function () {
        d.animate({ clipPath: ['circle(0px at ' + x + 'px ' + y + 'px)', 'circle(' + radius + 'px at ' + x + 'px ' + y + 'px)'] },
                  { duration: 620, easing: 'cubic-bezier(.65,0,.35,1)', pseudoElement: '::view-transition-new(root)' });
      }).catch(function () {});
      vt.finished.finally(function () { d.classList.remove('zm-theme-vt'); });
    }, true);
  }
})();
