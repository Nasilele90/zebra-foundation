/* ZEBRA FOUNDATION — Student Portal behaviors
   Sidebar · forms · reveals · counters · previews · filters · modals */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {

    var app = document.querySelector('.sp');

    /* ------------------------------------------------ Night mode toggle */
    var themeToggles = [].slice.call(document.querySelectorAll('[data-theme-toggle]'));
    var syncThemeIcon = function () {
      var dark = document.documentElement.getAttribute('data-theme') === 'dark';
      themeToggles.forEach(function (t) {
        t.setAttribute('aria-pressed', dark ? 'true' : 'false');
        t.title = dark ? 'Switch to light mode' : 'Switch to night mode';
        var icon = t.querySelector('[data-theme-icon]');
        if (icon) icon.className = dark ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
        var label = t.querySelector('[data-theme-label]');
        if (label) label.textContent = dark ? 'Light mode' : 'Night mode';
      });
    };
    syncThemeIcon();
    themeToggles.forEach(function (t) {
      t.addEventListener('click', function () {
        var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        try { localStorage.setItem('sp-theme', next); } catch (e) {}
        syncThemeIcon();
      });
    });

    /* ------------------------------------------------ Phone search toggle (top bar) */
    var searchBtn = document.querySelector('[data-search-toggle]');
    var topbar = document.querySelector('.zx-head') || document.querySelector('.sp-topbar');
    if (searchBtn && topbar) {
      searchBtn.addEventListener('click', function () {
        var open = topbar.classList.toggle('search-open');
        searchBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) { var inp = topbar.querySelector('.zx-search input, .sp-search input'); if (inp) inp.focus(); }
      });
    }

    /* ------------------------------------------------ Light / dark buttons in the rail */
    var syncThemeSet = function () {
      var cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
      document.querySelectorAll('[data-theme-set]').forEach(function (b) {
        var on = b.getAttribute('data-theme-set') === cur;
        b.classList.toggle('is-on', on);
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
    };
    document.querySelectorAll('[data-theme-set]').forEach(function (b) {
      b.addEventListener('click', function () {
        var t = b.getAttribute('data-theme-set');
        document.documentElement.setAttribute('data-theme', t);
        try { localStorage.setItem('sp-theme', t); } catch (e) {}
        syncThemeSet();
        syncThemeIcon();
      });
    });
    syncThemeSet();

    /* ------------------------------------------------ Header search
       On pages with a list filter it filters in place; elsewhere it opens Scholarships with ?q= */
    var hSearch = document.querySelector('.zx-search');
    if (hSearch) {
      var hInput = hSearch.querySelector('input');
      hSearch.addEventListener('submit', function (e) {
        if (hInput.hasAttribute('data-filter')) e.preventDefault();
      });
      var q = new URLSearchParams(location.search).get('q');
      if (q && hInput.hasAttribute('data-filter')) {
        hInput.value = q;
        setTimeout(function () { hInput.dispatchEvent(new Event('input')); }, 0);
      }
      document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
          e.preventDefault();
          if (getComputedStyle(hSearch).display === 'none' && searchBtn) searchBtn.click();
          hInput.focus();
          hInput.select();
        }
      });
    }

    /* ------------------------------------------------ Dashboard activity chart */
    document.querySelectorAll('[data-chart]').forEach(function (plot) {
      var data; try { data = JSON.parse(plot.getAttribute('data-chart')); } catch (e) { return; }
      var yBox = plot.querySelector('.zd-plot__y');
      var grid = plot.querySelector('.zd-plot__grid');
      var bars = plot.querySelector('.zd-plot__bars');
      var tip  = plot.querySelector('.zd-tip');
      var range = document.querySelector('[data-chart-range]');
      if (range && window.innerWidth <= 560) range.value = '6';   /* 12 month labels don't fit on phones */
      var keys = [['apps', 'Applications', 'amber'], ['msgs', 'Messages', 'green'], ['sch', 'New scholarships', 'forest']];

      var niceMax = function (v) {
        if (v <= 4) return 4;
        var p = Math.pow(10, Math.floor(Math.log10(v)));
        var m = Math.ceil(v / p);
        m = m <= 2 ? 2 : m <= 4 ? 4 : m <= 5 ? 5 : 10;
        return m * p;
      };

      var draw = function () {
        var n = range ? parseInt(range.value, 10) : 12;
        var start = data.labels.length - n;
        var max = 0;
        keys.forEach(function (k) { data[k[0]].slice(start).forEach(function (v) { if (v > max) max = v; }); });
        var top = niceMax(max);
        yBox.innerHTML = ''; grid.innerHTML = '';
        for (var s = 4; s >= 0; s--) {
          var val = Math.round(top * s / 4);
          var lab = document.createElement('span'); lab.textContent = val; yBox.appendChild(lab);
          var line = document.createElement('span'); grid.appendChild(line);
        }
        bars.innerHTML = '';
        for (var i = start; i < data.labels.length; i++) {
          var col = document.createElement('div');
          col.className = 'zd-col' + (i === data.labels.length - 1 ? ' is-now' : '');
          col.tabIndex = 0;
          col.setAttribute('data-i', i);
          var stack = document.createElement('div'); stack.className = 'zd-col__bars';
          keys.forEach(function (k) {
            var b = document.createElement('span');
            b.className = 'zd-bar zd-bar--' + k[2];
            var h = top ? (data[k[0]][i] / top) * 100 : 0;
            b.style.setProperty('--h', Math.max(h, data[k[0]][i] ? 4 : 1.5) + '%');
            stack.appendChild(b);
          });
          var lb = document.createElement('span'); lb.className = 'zd-col__lbl'; lb.textContent = data.labels[i];
          col.appendChild(stack); col.appendChild(lb);
          bars.appendChild(col);
        }
        requestAnimationFrame(function () { plot.classList.add('is-drawn'); });
        setTimeout(function () { plot.classList.add('is-drawn'); }, 120);
        showTip(bars.lastElementChild);
      };

      var showTip = function (col) {
        if (!col) return;
        var i = +col.getAttribute('data-i');
        bars.querySelectorAll('.zd-col').forEach(function (c) { c.classList.toggle('is-hover', c === col); });
        tip.innerHTML = '<b>' + data.full[i] + '</b>' + keys.map(function (k) {
          return '<span><i class="zd-key zd-key--' + k[2] + '"></i>' + k[1] + '<strong>' + data[k[0]][i] + '</strong></span>';
        }).join('');
        tip.hidden = false;
        var area = plot.querySelector('.zd-plot__area').getBoundingClientRect();
        var r = col.getBoundingClientRect();
        var left = r.left - area.left + r.width / 2;
        var w = tip.offsetWidth;
        left = Math.max(w / 2 + 4, Math.min(area.width - w / 2 - 4, left));
        tip.style.left = left + 'px';
      };

      bars.addEventListener('mouseover', function (e) { var c = e.target.closest('.zd-col'); if (c) showTip(c); });
      bars.addEventListener('focusin', function (e) { var c = e.target.closest('.zd-col'); if (c) showTip(c); });
      bars.addEventListener('mouseleave', function () { showTip(bars.lastElementChild); });
      if (range) range.addEventListener('change', function () { plot.classList.remove('is-drawn'); draw(); });
      window.addEventListener('resize', function () { showTip(bars.querySelector('.zd-col.is-hover') || bars.lastElementChild); });
      draw();
    });

    /* ------------------------------------------------ Profile dropdown (top bar) */
    document.querySelectorAll('[data-menu]').forEach(function (wrap) {
      var btn  = wrap.querySelector('[data-menu-toggle]');
      var menu = wrap.querySelector('[role="menu"]');
      if (!btn || !menu) return;
      var items = function () { return [].slice.call(menu.querySelectorAll('[role="menuitem"]')); };
      var open = function (focusFirst) {
        menu.hidden = false;
        requestAnimationFrame(function () { wrap.classList.add('is-open'); });
        btn.setAttribute('aria-expanded', 'true');
        if (focusFirst) { var f = items()[0]; if (f) f.focus(); }
      };
      var close = function (returnFocus) {
        wrap.classList.remove('is-open');
        btn.setAttribute('aria-expanded', 'false');
        setTimeout(function () { if (!wrap.classList.contains('is-open')) menu.hidden = true; }, 160);
        if (returnFocus) btn.focus();
      };
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        wrap.classList.contains('is-open') ? close(false) : open(false);
      });
      btn.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown') { e.preventDefault(); open(true); }
      });
      menu.addEventListener('keydown', function (e) {
        var list = items(), i = list.indexOf(document.activeElement);
        if (e.key === 'Escape') { e.preventDefault(); close(true); }
        else if (e.key === 'ArrowDown') { e.preventDefault(); list[(i + 1) % list.length].focus(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); list[(i - 1 + list.length) % list.length].focus(); }
        else if (e.key === 'Tab') { close(false); }
      });
      document.addEventListener('click', function (e) {
        if (wrap.classList.contains('is-open') && !wrap.contains(e.target)) close(false);
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && wrap.classList.contains('is-open')) close(true);
      });
    });

    /* ------------------------------------------------ Scholarships: search + level + hide closed + sort */
    var zsGrid = document.querySelector('[data-zs-grid]');
    if (zsGrid) {
      var zsItems  = [].slice.call(zsGrid.querySelectorAll('[data-zs-item]'));
      var zsTabs   = [].slice.call(document.querySelectorAll('[data-zs-level]'));
      var zsOpen   = document.querySelector('[data-zs-open]');
      var zsSort   = document.querySelector('[data-zs-sort]');
      var zsCount  = document.querySelector('[data-zs-count]');
      var zsEmpty  = document.querySelector('[data-zs-empty]');
      var zsSearch = document.querySelector('.zx-search input');
      var zsLevel  = '';

      var zsApply = function () {
        var q = zsSearch ? zsSearch.value.toLowerCase().trim() : '';
        var shown = 0;
        zsItems.forEach(function (el) {
          var ok = (!zsLevel || el.getAttribute('data-level') === zsLevel)
                && (!zsOpen || !zsOpen.checked || el.getAttribute('data-closed') !== '1')
                && (!q || el.getAttribute('data-text').indexOf(q) !== -1);
          el.hidden = !ok;
          if (ok) shown++;
        });
        if (zsCount) zsCount.textContent = 'Showing ' + shown + ' of ' + zsItems.length + ' scholarship' + (zsItems.length === 1 ? '' : 's');
        if (zsEmpty) zsEmpty.hidden = shown !== 0;
      };

      var zsOrder = function () {
        var mode = zsSort ? zsSort.value : 'deadline';
        var now = Date.now() / 1000;
        zsItems.slice().sort(function (a, b) {
          if (mode === 'newest') return (+b.getAttribute('data-created')) - (+a.getAttribute('data-created'));
          if (mode === 'title')  return a.getAttribute('data-title').localeCompare(b.getAttribute('data-title'));
          /* closing soonest: open ones first by deadline, closed ones last */
          var ca = a.getAttribute('data-closed') === '1', cb = b.getAttribute('data-closed') === '1';
          if (ca !== cb) return ca ? 1 : -1;
          var da = +a.getAttribute('data-deadline'), db = +b.getAttribute('data-deadline');
          return ca ? db - da : da - db;
        }).forEach(function (el) { zsGrid.appendChild(el); });
      };

      zsTabs.forEach(function (t) {
        t.addEventListener('click', function () {
          zsTabs.forEach(function (x) { x.classList.remove('is-on'); x.setAttribute('aria-selected', 'false'); });
          t.classList.add('is-on'); t.setAttribute('aria-selected', 'true');
          zsLevel = t.getAttribute('data-zs-level') || '';
          zsApply();
        });
      });
      if (zsOpen) zsOpen.addEventListener('change', zsApply);
      if (zsSort) zsSort.addEventListener('change', zsOrder);
      if (zsSearch) zsSearch.addEventListener('input', zsApply);
      zsOrder();
      setTimeout(zsApply, 0);   /* after a ?q= search term has been filled in */
    }

    /* ------------------------------------------------ Esc closes the slide-out menu */
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && app && app.classList.contains('nav-open')) app.classList.remove('nav-open');
    });

    /* ------------------------------------------------ Sidebar: mobile drawer */
    document.querySelectorAll('[data-nav-toggle]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (window.innerWidth <= 980) {
          app.classList.toggle('nav-open');
        } else {
          app.classList.toggle('mini');
          try { localStorage.setItem('sp-mini', app.classList.contains('mini') ? '1' : ''); } catch (e) {}
        }
      });
    });
    var veil = document.querySelector('.sp-veil');
    if (veil) veil.addEventListener('click', function () { app.classList.remove('nav-open'); });

    /* ------------------------------------------------ Presence heartbeat
       Refreshes last_activity while a portal page is open; the admin side
       treats anyone silent for over 3 minutes as offline. */
    if (app) {
      var beat = function () {
        fetch('ping.php', { cache: 'no-store' }).catch(function () {});
      };
      beat();
      setInterval(beat, 60000);
    }
    try {
      if (app && localStorage.getItem('sp-mini') === '1' && window.innerWidth > 980) {
        app.classList.add('mini');
      }
    } catch (e) {}

    /* ------------------------------------------------ Auto-dismiss alerts */
    document.querySelectorAll('.alert[data-auto]').forEach(function (el, i) {
      setTimeout(function () {
        el.classList.add('leaving');
        el.addEventListener('animationend', function () { el.remove(); });
      }, 5600 + i * 400);
    });

    /* ------------------------------------------------ Double-submit guard
       The disable is DEFERRED (setTimeout 0): a button disabled inside the
       submit event is excluded from the POST body, which would drop its
       name (e.g. reply_submit) and skip the PHP handler entirely. */
    document.querySelectorAll('form[data-once]').forEach(function (form) {
      form.addEventListener('submit', function () {
        var btn = form.querySelector('button[type=submit]');
        if (btn && !btn.classList.contains('loading')) {
          btn.classList.add('loading');
          setTimeout(function () {
            btn.setAttribute('disabled', 'disabled');
            if (!btn.querySelector('.spin')) {
              btn.innerHTML = '<i class="fa-solid fa-circle-notch spin" style="display:inline-block;animation:sp-rot .8s linear infinite"></i> ' +
                              (btn.getAttribute('data-loading-label') || 'Working…');
            }
          }, 0);
        }
      });
    });

    /* ------------------------------------------------ Password eye toggle */
    document.querySelectorAll('.pw-eye').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var input = btn.closest('.pw-wrap').querySelector('input');
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.innerHTML = show ? '<i class="fa-solid fa-eye-slash"></i>' : '<i class="fa-solid fa-eye"></i>';
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      });
    });

    /* ------------------------------------------------ Password strength */
    document.querySelectorAll('input[data-strength]').forEach(function (input) {
      var bar = document.querySelector(input.getAttribute('data-strength'));
      if (!bar) return;
      input.addEventListener('input', function () {
        var v = input.value, s = 0;
        if (v.length >= 8) s++;
        if (/[A-Z]/.test(v)) s++;
        if (/[0-9]/.test(v)) s++;
        if (/[^A-Za-z0-9]/.test(v)) s++;
        bar.style.width = Math.min(100, s * 25) + '%';
        bar.style.background = s <= 1 ? '#C24138' : s === 2 ? '#E3A63A' : s === 3 ? '#4E9DF2' : '#17A374';
      });
    });

    /* ------------------------------------------------ Live page filter */
    document.querySelectorAll('input[data-filter]').forEach(function (input) {
      var sel = input.getAttribute('data-filter');
      input.addEventListener('input', function () {
        var q = input.value.toLowerCase().trim();
        document.querySelectorAll(sel).forEach(function (item) {
          item.style.display = item.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
        });
      });
    });

    /* ------------------------------------------------ Chip group filters
       <button class="chip" data-chip-filter=".target" data-chip-value="x">
       Items carry data-tags="a b c"; empty value = show all. */
    document.querySelectorAll('[data-chip-filter]').forEach(function (chip) {
      chip.addEventListener('click', function () {
        var group = chip.parentElement.querySelectorAll('[data-chip-filter]');
        group.forEach(function (c) { c.classList.remove('on'); });
        chip.classList.add('on');
        var v = (chip.getAttribute('data-chip-value') || '').toLowerCase();
        document.querySelectorAll(chip.getAttribute('data-chip-filter')).forEach(function (item) {
          var tags = (item.getAttribute('data-tags') || '').toLowerCase();
          item.style.display = (!v || tags.indexOf(v) !== -1) ? '' : 'none';
        });
      });
    });

    /* ------------------------------------------------ Confirm modal */
    document.querySelectorAll('[data-modal-open]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var m = document.querySelector(btn.getAttribute('data-modal-open'));
        if (!m) return;
        var inp = m.querySelector('[data-modal-input]');
        var nm  = m.querySelector('[data-modal-name]');
        if (inp) inp.value = btn.getAttribute('data-modal-value') || '';
        if (nm)  nm.textContent = btn.getAttribute('data-modal-label') || '';
        m.classList.add('open');
      });
    });
    document.querySelectorAll('.modal-veil').forEach(function (m) {
      m.addEventListener('click', function (ev) { if (ev.target === m) m.classList.remove('open'); });
      var close = m.querySelector('[data-modal-close]');
      if (close) close.addEventListener('click', function () { m.classList.remove('open'); });
    });
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape') {
        document.querySelectorAll('.modal-veil.open').forEach(function (m) { m.classList.remove('open'); });
        if (app) app.classList.remove('nav-open');
      }
    });

    /* ------------------------------------------------ Reveal on scroll */
    var revealEls = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && revealEls.length) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
        });
      }, { threshold: 0.08 });
      revealEls.forEach(function (el) { io.observe(el); });
    } else {
      revealEls.forEach(function (el) { el.classList.add('in'); });
    }

    /* ------------------------------------------------ Animated counters */
    var counters = document.querySelectorAll('[data-count]');
    var runCounter = function (el) {
      var target = parseInt(el.getAttribute('data-count'), 10) || 0;
      var suffix = el.getAttribute('data-count-suffix') || '';
      if (target <= 0) { el.textContent = target + suffix; return; }
      var dur = 900, t0 = null;
      var tick = function (t) {
        if (!t0) t0 = t;
        var p = Math.min(1, (t - t0) / dur);
        var eased = 1 - Math.pow(1 - p, 3);
        el.textContent = Math.round(target * eased) + suffix;
        if (p < 1) requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    };
    if ('IntersectionObserver' in window && counters.length) {
      var cio = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting) { runCounter(en.target); cio.unobserve(en.target); }
        });
      }, { threshold: 0.4 });
      counters.forEach(function (el) { cio.observe(el); });
    } else {
      counters.forEach(runCounter);
    }

    /* ------------------------------------------------ Progress bar fill */
    document.querySelectorAll('.p-fill[data-pct]').forEach(function (el) {
      setTimeout(function () { el.style.width = el.getAttribute('data-pct') + '%'; }, 250);
    });

    /* ------------------------------------------------ File input: name + image preview */
    document.querySelectorAll('.file-drop input[type=file]').forEach(function (input) {
      var drop = input.closest('.file-drop');
      var nameEl = drop.querySelector('.fd-name');
      var img = drop.querySelector('img.fd-preview');
      ['dragenter', 'dragover'].forEach(function (ev) {
        drop.addEventListener(ev, function () { drop.classList.add('drag'); });
      });
      ['dragleave', 'drop'].forEach(function (ev) {
        drop.addEventListener(ev, function () { drop.classList.remove('drag'); });
      });
      input.addEventListener('change', function () {
        var f = input.files && input.files[0];
        drop.classList.toggle('has-file', !!f);
        if (nameEl) nameEl.textContent = f ? f.name : '';
        if (img && f && /^image\//.test(f.type)) {
          var reader = new FileReader();
          reader.onload = function (e) { img.src = e.target.result; drop.classList.add('has-img'); };
          reader.readAsDataURL(f);
        } else if (img) {
          drop.classList.remove('has-img');
        }
      });
    });

  });
})();
