/* ZEBRA CONSOLE behaviors: sidebar, dropdowns, modals, toasts, tables
   (search / sort / paginate / export), floating labels, uploads, motion. */
(function () {
  'use strict';

  var EASE = 'cubic-bezier(.32,.72,0,1)';

  /* ---------------------------------------------------- Sidebar & topbar */

  var menuBtn = document.querySelector('[data-nav-toggle]');
  var veil = document.querySelector('.za-veil');
  if (menuBtn) menuBtn.addEventListener('click', function () { document.body.classList.toggle('nav-open'); });
  if (veil) veil.addEventListener('click', function () { document.body.classList.remove('nav-open'); });

  var collapseBtn = document.querySelector('[data-sb-collapse]');
  if (collapseBtn) {
    if (localStorage.getItem('za-sb-mini') === '1') document.body.classList.add('sb-mini');
    collapseBtn.addEventListener('click', function () {
      var mini = document.body.classList.toggle('sb-mini');
      localStorage.setItem('za-sb-mini', mini ? '1' : '0');
    });
  }

  /* ---------------------------------------------------------- Night mode */

  var themeBtn = document.querySelector('[data-theme-toggle]');
  if (themeBtn) {
    themeBtn.addEventListener('click', function () {
      var dark = document.documentElement.getAttribute('data-theme') === 'dark';
      var next = !dark;
      if (next) { document.documentElement.setAttribute('data-theme', 'dark'); }
      else { document.documentElement.removeAttribute('data-theme'); }
      try { localStorage.setItem('za-theme', next ? 'dark' : 'light'); } catch (e) {}
      document.dispatchEvent(new CustomEvent('zathemechange', { detail: { dark: next } }));
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.body.classList.remove('nav-open');
      closeModals(); closeDrops();
    }
    /* Ctrl/Cmd+K focuses global search */
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      var gs = document.querySelector('[data-global-search]');
      if (gs) { e.preventDefault(); gs.focus(); gs.select(); }
    }
  });

  /* Global search: filters page rows/cards if present, else jumps on Enter */
  var gsInput = document.querySelector('[data-global-search]');
  if (gsInput) {
    var target = gsInput.getAttribute('data-global-search');
    gsInput.addEventListener('input', function () {
      if (!target) return;
      var q = gsInput.value.toLowerCase().trim();
      document.querySelectorAll(target).forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
      });
      document.querySelectorAll('[data-table]').forEach(function (t) { refreshPager(t); });
    });
  }

  /* ---------------------------------------------------------- Dropdowns */

  function closeDrops() {
    document.querySelectorAll('.za-drop.open').forEach(function (d) { d.classList.remove('open'); });
  }
  document.addEventListener('click', function (e) {
    var trigger = e.target.closest('[data-drop]');
    if (trigger) {
      var dd = trigger.closest('.za-drop');
      var was = dd.classList.contains('open');
      closeDrops();
      if (!was) dd.classList.add('open');
      return;
    }
    if (!e.target.closest('.za-drop-menu')) closeDrops();
  });

  /* ------------------------------------------------------------- Modals */

  function closeModals() {
    document.querySelectorAll('.za-modal-veil.open').forEach(function (m) { m.classList.remove('open'); });
  }
  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-modal-open]');
    if (opener) {
      e.preventDefault();
      var target = document.querySelector(opener.getAttribute('data-modal-open'));
      if (target) {
        target.classList.add('open');
        var val = opener.getAttribute('data-modal-value');
        var input = target.querySelector('[data-modal-input]');
        if (val !== null && input) input.value = val;
        var nameEl = target.querySelector('[data-modal-name]');
        if (nameEl && opener.getAttribute('data-modal-label')) {
          nameEl.textContent = opener.getAttribute('data-modal-label');
        }
      }
      return;
    }
    if (e.target.closest('[data-modal-close]') || e.target.classList.contains('za-modal-veil')) closeModals();
  });

  /* ------------------------------------------------------------- Toasts */

  document.querySelectorAll('.za-toast[data-auto]').forEach(function (el, i) {
    setTimeout(function () {
      el.classList.add('leaving');
      el.addEventListener('animationend', function () { el.remove(); });
    }, 7000 + i * 400);
  });

  /* ------------------------------------------------- Double-submit guard */

  document.querySelectorAll('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var btn = form.querySelector('button[type=submit]');
      if (btn && !btn.classList.contains('loading')) {
        btn.classList.add('loading');
        /* Defer the disable: a button disabled inside the submit event is
           excluded from the POST body, which drops its name (e.g.
           send_message) and skips the PHP handler entirely. */
        setTimeout(function () {
          btn.setAttribute('disabled', 'disabled');
          var spin = btn.querySelector('.spin');
          if (!spin) {
            btn.innerHTML = '<i class="fa-solid fa-circle-notch spin" style="display:inline-block;animation:za-rot .9s linear infinite"></i> ' +
                            (btn.getAttribute('data-loading-label') || 'Working…');
          }
        }, 0);
      }
    });
  });

  /* ------------------------------------------------------ Password toggle */

  document.querySelectorAll('.za-pw .eye').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = btn.closest('.za-pw').querySelector('input');
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.innerHTML = show ? '<i class="fa-solid fa-eye-slash"></i>' : '<i class="fa-solid fa-eye"></i>';
    });
  });

  /* -------------------------------------------------- Select float helper */

  document.querySelectorAll('.ffield > select').forEach(function (sel) {
    function sync() { sel.classList.toggle('has-value', sel.value !== ''); }
    sel.addEventListener('change', sync); sync();
  });

  /* ----------------------------------------------- Upload preview / drag */

  document.querySelectorAll('.za-drop-zone').forEach(function (zone) {
    var input = zone.querySelector('input[type=file]');
    var preview = zone.querySelector('.dz-preview');
    var nameEl = zone.querySelector('.dz-name');
    if (!input) return;
    ['dragover', 'dragenter'].forEach(function (ev) {
      zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('dragover'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
      zone.addEventListener(ev, function () { zone.classList.remove('dragover'); });
    });
    var maxMb = parseFloat(input.dataset.maxMb || '8');
    input.addEventListener('change', function () {
      var f = input.files && input.files[0];
      if (!f) { zone.classList.remove('has-file'); return; }
      if (f.size > maxMb * 1024 * 1024) {
        zone.classList.remove('has-file');
        if (nameEl) nameEl.textContent = f.name + ' is too large — max ' + maxMb + ' MB';
        input.value = '';
        return;
      }
      zone.classList.add('has-file');
      if (nameEl) nameEl.textContent = f.name;
      if (preview && f.type.indexOf('image/') === 0) {
        var reader = new FileReader();
        reader.onload = function (e) { preview.src = e.target.result; };
        reader.readAsDataURL(f);
      }
    });
  });

  /* --------------------------------------------------- Entrance motion */

  var risers = document.querySelectorAll('.rise');
  if ('IntersectionObserver' in window && risers.length) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
      });
    }, { threshold: 0.08 });
    risers.forEach(function (el) { io.observe(el); });
  } else {
    risers.forEach(function (el) { el.classList.add('in'); });
  }

  /* ==================================================== Enhanced tables
     <div class="za-card" data-table data-page-size="10">
       [.za-table-tools with [data-table-search], [data-table-export]]
       table.za-table  (th[data-sort="text|num|date"])
       [.za-pager]                                                        */

  document.querySelectorAll('[data-table]').forEach(function (root) {
    var table = root.querySelector('table');
    if (!table || !table.tBodies.length) return;
    var tbody = table.tBodies[0];
    var pageSize = parseInt(root.getAttribute('data-page-size') || '10', 10);
    var page = 1;

    function allRows() { return Array.prototype.slice.call(tbody.rows); }

    /* Search within table */
    var search = root.querySelector('[data-table-search]');
    if (search) {
      search.addEventListener('input', function () {
        var q = search.value.toLowerCase().trim();
        allRows().forEach(function (row) {
          row.dataset.zaHidden = row.textContent.toLowerCase().indexOf(q) === -1 ? '1' : '';
        });
        page = 1; render();
      });
    }

    /* Sorting */
    var headers = table.tHead ? Array.prototype.slice.call(table.tHead.rows[0].cells) : [];
    headers.forEach(function (th, idx) {
      var mode = th.getAttribute('data-sort');
      if (!mode) return;
      th.classList.add('sortable');
      th.addEventListener('click', function () {
        var dir = th.classList.contains('sort-asc') ? -1 : 1;
        headers.forEach(function (h) { h.classList.remove('sort-asc', 'sort-desc'); });
        th.classList.add(dir === 1 ? 'sort-asc' : 'sort-desc');
        var rows = allRows();
        rows.sort(function (a, b) {
          var av = cellVal(a, idx, mode), bv = cellVal(b, idx, mode);
          if (av < bv) return -1 * dir;
          if (av > bv) return 1 * dir;
          return 0;
        });
        rows.forEach(function (r) { tbody.appendChild(r); });
        render();
      });
    });

    function cellVal(row, idx, mode) {
      var cell = row.cells[idx];
      if (!cell) return '';
      var raw = (cell.getAttribute('data-value') || cell.textContent).trim();
      if (mode === 'num') return parseFloat(raw.replace(/[^0-9.\-]/g, '')) || 0;
      if (mode === 'date') { var t = Date.parse(raw); return isNaN(t) ? 0 : t; }
      return raw.toLowerCase();
    }

    /* Export CSV */
    var exp = root.querySelector('[data-table-export]');
    if (exp) {
      exp.addEventListener('click', function () {
        var lines = [];
        if (table.tHead) {
          lines.push(Array.prototype.map.call(table.tHead.rows[0].cells, function (c) {
            return csv(c.textContent.replace(/[↕↑↓]/g, '').trim());
          }).join(','));
        }
        allRows().forEach(function (row) {
          if (row.dataset.zaHidden === '1') return;
          lines.push(Array.prototype.map.call(row.cells, function (c) {
            return csv(c.innerText.replace(/\s+/g, ' ').trim());
          }).join(','));
        });
        var blob = new Blob(['﻿' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = (exp.getAttribute('data-table-export') || 'export') + '.csv';
        document.body.appendChild(a); a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 200);
      });
    }
    function csv(v) { return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; }

    /* Pagination */
    var pager = root.querySelector('.za-pager');
    function visibleRows() {
      return allRows().filter(function (r) { return r.dataset.zaHidden !== '1'; });
    }
    function render() {
      var rows = allRows();
      var vis = visibleRows();
      var pages = Math.max(1, Math.ceil(vis.length / pageSize));
      if (page > pages) page = pages;
      var start = (page - 1) * pageSize, end = start + pageSize;
      var vi = 0;
      rows.forEach(function (r) {
        if (r.dataset.zaHidden === '1') { r.style.display = 'none'; return; }
        r.style.display = (vi >= start && vi < end) ? '' : 'none';
        vi++;
      });
      if (pager) {
        var info = pager.querySelector('.info');
        if (info) {
          info.textContent = vis.length
            ? 'Showing ' + (vis.length ? start + 1 : 0) + '–' + Math.min(end, vis.length) + ' of ' + vis.length
            : 'No matching rows';
        }
        var box = pager.querySelector('.pages');
        if (box) {
          box.innerHTML = '';
          var prev = pbtn('‹', page > 1, function () { page--; render(); });
          box.appendChild(prev);
          for (var p = 1; p <= pages; p++) {
            if (pages > 7 && p > 2 && p < pages - 1 && Math.abs(p - page) > 1) {
              if (box.lastChild && box.lastChild.textContent !== '…') {
                var dots = document.createElement('span'); dots.textContent = '…';
                dots.style.cssText = 'padding:0 4px;color:var(--ink-300)';
                box.appendChild(dots);
              }
              continue;
            }
            (function (pp) {
              var b = pbtn(String(pp), true, function () { page = pp; render(); });
              if (pp === page) b.classList.add('cur');
              box.appendChild(b);
            })(p);
          }
          box.appendChild(pbtn('›', page < pages, function () { page++; render(); }));
        }
      }
      var chip = root.querySelector('.za-count-chip');
      if (chip) chip.textContent = vis.length + ' record' + (vis.length === 1 ? '' : 's');
    }
    function pbtn(label, enabled, fn) {
      var b = document.createElement('button');
      b.type = 'button'; b.textContent = label;
      if (!enabled) b.setAttribute('disabled', 'disabled');
      else b.addEventListener('click', fn);
      return b;
    }
    window.requestAnimationFrame(render);
    root._zaRefresh = render;
  });

  function refreshPager(root) { if (root._zaRefresh) root._zaRefresh(); }

  /* -------------------------------------------- Chart.js shared defaults */

  if (typeof Chart !== 'undefined') {
    Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#8A948D';
    Chart.defaults.animation.duration = 900;
    Chart.defaults.animation.easing = 'easeOutQuart';
  }
})();


/* ==========================================================================
   Green console shell + dashboard (added with the redesign)
   ========================================================================== */
(function () {
  'use strict';

  /* ---------- Light / dark buttons in the rail ---------- */
  var syncTheme = function () {
    var dark = document.documentElement.getAttribute('data-theme') === 'dark';
    document.querySelectorAll('[data-za-theme-set]').forEach(function (b) {
      var on = b.getAttribute('data-za-theme-set') === (dark ? 'dark' : 'light');
      b.classList.toggle('is-on', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
  };
  document.querySelectorAll('[data-za-theme-set]').forEach(function (b) {
    b.addEventListener('click', function () {
      var dark = b.getAttribute('data-za-theme-set') === 'dark';
      if (dark) document.documentElement.setAttribute('data-theme', 'dark');
      else document.documentElement.removeAttribute('data-theme');
      try { localStorage.setItem('za-theme', dark ? 'dark' : 'light'); } catch (e) {}
      document.dispatchEvent(new CustomEvent('zathemechange', { detail: { dark: dark } }));
      syncTheme();
    });
  });
  syncTheme();

  /* ---------- Close button in the slide-out rail ---------- */
  document.querySelectorAll('[data-zax-close]').forEach(function (b) {
    b.addEventListener('click', function () { document.body.classList.remove('nav-open'); });
  });

  /* ---------- Search toggle (header collapses search to an icon on smaller screens) ---------- */
  var sBtn = document.querySelector('[data-zax-search]'), head = document.querySelector('.zx-head');
  if (sBtn && head) {
    sBtn.addEventListener('click', function () {
      var open = head.classList.toggle('search-open');
      sBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      var inp = head.querySelector('.zx-search input');
      if (open && inp) inp.focus();
    });
  }
  /* header search with no page filter: Enter goes to the students list */
  var hForm = document.querySelector('form.zx-search');
  if (hForm) hForm.addEventListener('submit', function (e) { if (!hForm.querySelector('input').value.trim()) e.preventDefault(); });

  /* ---------- Count-up numbers ---------- */
  document.querySelectorAll('.zax [data-count]').forEach(function (el) {
    var target = parseInt(el.getAttribute('data-count'), 10) || 0;
    if (target <= 0) { el.textContent = target; return; }
    var t0 = null, dur = 900;
    var tick = function (t) {
      if (!t0) t0 = t;
      var p = Math.min(1, (t - t0) / dur);
      el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
      if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  });

  /* ---------- Monthly bar chart ---------- */
  document.querySelectorAll('.zax [data-chart]').forEach(function (plot) {
    var data; try { data = JSON.parse(plot.getAttribute('data-chart')); } catch (e) { return; }
    var yBox = plot.querySelector('.zd-plot__y'), grid = plot.querySelector('.zd-plot__grid');
    var bars = plot.querySelector('.zd-plot__bars'), tip = plot.querySelector('.zd-tip');
    var range = document.querySelector('[data-chart-range]');
    var names = data.names || ['Applications', 'Messages', 'New scholarships'];
    var keys = [['apps', names[0], 'amber'], ['msgs', names[1], 'green'], ['sch', names[2], 'forest']];
    if (range && window.innerWidth <= 560) range.value = '6';
    var niceMax = function (v) {
      if (v <= 4) return 4;
      var p = Math.pow(10, Math.floor(Math.log10(v))), m = Math.ceil(v / p);
      return (m <= 2 ? 2 : m <= 4 ? 4 : m <= 5 ? 5 : 10) * p;
    };
    var showTip = function (col) {
      if (!col) return;
      var i = +col.getAttribute('data-i');
      bars.querySelectorAll('.zd-col').forEach(function (c) { c.classList.toggle('is-hover', c === col); });
      tip.innerHTML = '<b>' + data.full[i] + '</b>' + keys.map(function (k) {
        return '<span><i class="zd-key zd-key--' + k[2] + '"></i>' + k[1] + '<strong>' + data[k[0]][i] + '</strong></span>';
      }).join('');
      tip.hidden = false;
      var area = plot.querySelector('.zd-plot__area').getBoundingClientRect(), r = col.getBoundingClientRect();
      var left = r.left - area.left + r.width / 2, w = tip.offsetWidth;
      tip.style.left = Math.max(w / 2 + 4, Math.min(area.width - w / 2 - 4, left)) + 'px';
    };
    var draw = function () {
      var n = range ? parseInt(range.value, 10) : 12, start = data.labels.length - n, max = 0;
      keys.forEach(function (k) { data[k[0]].slice(start).forEach(function (v) { if (v > max) max = v; }); });
      var top = niceMax(max);
      yBox.innerHTML = ''; grid.innerHTML = ''; bars.innerHTML = '';
      for (var s = 4; s >= 0; s--) {
        var lab = document.createElement('span'); lab.textContent = Math.round(top * s / 4); yBox.appendChild(lab);
        grid.appendChild(document.createElement('span'));
      }
      for (var i = start; i < data.labels.length; i++) {
        var col = document.createElement('div');
        col.className = 'zd-col' + (i === data.labels.length - 1 ? ' is-now' : '');
        col.tabIndex = 0; col.setAttribute('data-i', i);
        var stack = document.createElement('div'); stack.className = 'zd-col__bars';
        keys.forEach(function (k) {
          var b = document.createElement('span'); b.className = 'zd-bar zd-bar--' + k[2];
          var h = top ? data[k[0]][i] / top * 100 : 0;
          b.style.setProperty('--h', Math.max(h, data[k[0]][i] ? 4 : 1.5) + '%');
          stack.appendChild(b);
        });
        var lb = document.createElement('span'); lb.className = 'zd-col__lbl'; lb.textContent = data.labels[i];
        col.appendChild(stack); col.appendChild(lb); bars.appendChild(col);
      }
      requestAnimationFrame(function () { plot.classList.add('is-drawn'); });
      setTimeout(function () { plot.classList.add('is-drawn'); }, 120);
      showTip(bars.lastElementChild);
    };
    bars.addEventListener('mouseover', function (e) { var c = e.target.closest('.zd-col'); if (c) showTip(c); });
    bars.addEventListener('focusin', function (e) { var c = e.target.closest('.zd-col'); if (c) showTip(c); });
    bars.addEventListener('mouseleave', function () { showTip(bars.lastElementChild); });
    if (range) range.addEventListener('change', function () { plot.classList.remove('is-drawn'); draw(); });
    window.addEventListener('resize', function () { showTip(bars.querySelector('.zd-col.is-hover') || bars.lastElementChild); });
    draw();
  });

  /* ---------- Reports: KPI strip + line chart ---------- */
  var rep = document.querySelector('[data-report]');
  if (!rep) return;
  var D; try { D = JSON.parse(rep.getAttribute('data-report')); } catch (e) { return; }
  var cur = rep.getAttribute('data-currency') || '';
  var state = { range: '30', metric: 'apps', group: 'day', level: '', compare: true };
  var LABEL = { apps: 'Applications', students: 'New students', accepted: 'Accepted', messages: 'Contact messages', paid: 'Payments received', certs: 'Certificates' };
  var N = D.days.length;
  var fmt = function (k, v) {
    if (k === 'paid') return (Math.round(v * 100) / 100).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + (cur ? ' ' + cur : '');
    return Math.round(v).toLocaleString();
  };
  var spanDays = function () {
    if (state.range === 'year') {
      var now = new Date(D.days[N - 1] + 'T00:00:00'), jan1 = new Date(now.getFullYear(), 0, 1);
      return Math.floor((now - jan1) / 864e5) + 1;
    }
    return parseInt(state.range, 10);
  };
  var series = function (k) {
    if (k === 'apps' && state.level) return D['lv_' + state.level];
    return D[k];
  };
  var sum = function (arr, a, b) { var s = 0; for (var i = Math.max(0, a); i < b; i++) s += arr[i] || 0; return s; };

  /* KPI cards */
  var kpis = [].slice.call(rep.querySelectorAll('[data-zar-metric]'));
  var drawKpis = function () {
    var n = spanDays();
    kpis.forEach(function (card) {
      var k = card.getAttribute('data-zar-metric'), arr = D[k];
      var now = sum(arr, N - n, N), prev = sum(arr, N - 2 * n, N - n);
      card.querySelector('[data-zar-val]').textContent = fmt(k, now);
      var t = card.querySelector('[data-zar-trend]');
      if (prev === 0 && now === 0) { t.className = 'zar-trend flat'; t.textContent = 'No change'; }
      else if (prev === 0) { t.className = 'zar-trend up'; t.innerHTML = '<i class="fa-solid fa-arrow-trend-up"></i> New'; }
      else {
        var pct = (now - prev) / prev * 100, up = pct >= 0;
        t.className = 'zar-trend ' + (Math.abs(pct) < 0.05 ? 'flat' : up ? 'up' : 'down');
        t.innerHTML = '<i class="fa-solid fa-arrow-trend-' + (up ? 'up' : 'down') + '"></i> ' + Math.abs(pct).toFixed(1) + '%';
      }
      /* sparkline: 8 equal buckets of the period */
      var b = 8, step = n / b, pts = [];
      for (var i = 0; i < b; i++) pts.push(sum(arr, Math.round(N - n + i * step), Math.round(N - n + (i + 1) * step)));
      var mx = Math.max.apply(null, pts.concat([1])), d = '';
      pts.forEach(function (v, i) { d += (i ? ' L' : 'M') + (i * 84 / (b - 1)).toFixed(1) + ' ' + (22 - v / mx * 18).toFixed(1); });
      card.querySelector('[data-zar-spark]').setAttribute('d', d);
    });
  };

  /* Line chart */
  var plot = rep.querySelector('[data-zar-plot]'), tip = plot.querySelector('.zar-tip');
  var buckets = function (arr, from, n) {
    var out = [];
    if (state.group === 'day') { for (var i = 0; i < n; i++) out.push({ i: from + i, v: arr[from + i] || 0, len: 1 }); return out; }
    if (state.group === 'week') { for (var j = 0; j < n; j += 7) out.push({ i: from + j, v: sum(arr, from + j, Math.min(from + j + 7, from + n)), len: Math.min(7, n - j) }); return out; }
    /* month: split on calendar month */
    var curKey = null, acc = null;
    for (var k = 0; k < n; k++) {
      var d = D.days[from + k] || '', key = d.slice(0, 7);
      if (key !== curKey) { if (acc) out.push(acc); acc = { i: from + k, v: 0, len: 0 }; curKey = key; }
      acc.v += arr[from + k] || 0; acc.len++;
    }
    if (acc) out.push(acc);
    return out;
  };
  var label = function (idx, short) {
    var d = new Date(D.days[idx] + 'T00:00:00');
    if (state.group === 'month') return d.toLocaleDateString(undefined, { month: short ? 'short' : 'long', year: short ? undefined : 'numeric' });
    return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
  };
  var smooth = function (pts) {
    if (!pts.length) return '';
    var d = 'M' + pts[0][0] + ' ' + pts[0][1];
    for (var i = 1; i < pts.length; i++) {
      var cx = ((pts[i - 1][0] + pts[i][0]) / 2).toFixed(1);
      d += ' C' + cx + ' ' + pts[i - 1][1] + ' ' + cx + ' ' + pts[i][1] + ' ' + pts[i][0] + ' ' + pts[i][1];
    }
    return d;
  };
  var drawChart = function () {
    var n = spanDays(), arr = series(state.metric);
    var nowB = buckets(arr, N - n, n), prevB = buckets(arr, N - 2 * n, n);
    var W = plot.clientWidth || 800, H = plot.clientHeight || 300, L = 46, R = 10, T = 12, B = 30;
    var max = 0;
    nowB.forEach(function (b) { if (b.v > max) max = b.v; });
    if (state.compare) prevB.forEach(function (b) { if (b.v > max) max = b.v; });
    var top = max <= 4 ? 4 : (function (v) { var p = Math.pow(10, Math.floor(Math.log10(v))), m = Math.ceil(v / p); return (m <= 2 ? 2 : m <= 4 ? 4 : m <= 5 ? 5 : 10) * p; })(max);
    var cnt = nowB.length, x = function (i) { return L + (cnt > 1 ? i * (W - L - R) / (cnt - 1) : (W - L - R) / 2); };
    var y = function (v) { return T + (H - T - B) * (1 - v / top); };
    var svg = '<svg viewBox="0 0 ' + W + ' ' + H + '" preserveAspectRatio="none" role="img" aria-label="' + LABEL[state.metric] + ' chart">'
      + '<defs><linearGradient id="zarFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#51BE78" stop-opacity=".35"/><stop offset="1" stop-color="#51BE78" stop-opacity="0"/></linearGradient></defs><g class="grid">';
    for (var s = 0; s <= 5; s++) {
      var gv = top * s / 5, gy = y(gv).toFixed(1);
      svg += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + gy + '" y2="' + gy + '"/><text class="ylab" x="' + (L - 8) + '" y="' + (+gy + 4) + '" text-anchor="end">' + fmt(state.metric, gv).replace(/\s[A-Z]{3}$/, '') + '</text>';
    }
    svg += '</g>';
    var every = Math.max(1, Math.ceil(cnt / (W < 500 ? 5 : 10)));
    nowB.forEach(function (b, i) { if (i % every === 0 || i === cnt - 1) svg += '<text class="xlab" x="' + x(i).toFixed(1) + '" y="' + (H - 8) + '" text-anchor="middle">' + label(b.i, true) + '</text>'; });
    var pts = nowB.map(function (b, i) { return [+x(i).toFixed(1), +y(b.v).toFixed(1)]; });
    if (state.compare) {
      var pp = prevB.slice(0, cnt).map(function (b, i) { return [+x(i).toFixed(1), +y(b.v).toFixed(1)]; });
      svg += '<path class="prev" d="' + smooth(pp) + '"/>';
    }
    if (pts.length) svg += '<path class="area" d="' + smooth(pts) + ' L' + pts[pts.length - 1][0] + ' ' + y(0).toFixed(1) + ' L' + pts[0][0] + ' ' + y(0).toFixed(1) + ' Z"/>';
    svg += '<path class="line" d="' + smooth(pts) + '"/><line class="hover-line" x1="0" x2="0" y1="' + T + '" y2="' + (H - B) + '" visibility="hidden"/><circle class="hover-dot" r="5" visibility="hidden"/></svg>';
    plot.querySelectorAll('svg').forEach(function (el) { el.remove(); });
    plot.insertAdjacentHTML('afterbegin', svg);

    var sv = plot.querySelector('svg'), hl = sv.querySelector('.hover-line'), hd = sv.querySelector('.hover-dot');
    sv.addEventListener('mousemove', function (e) {
      var r = sv.getBoundingClientRect(), px = (e.clientX - r.left) * W / r.width;
      var i = Math.max(0, Math.min(cnt - 1, Math.round((px - L) / ((W - L - R) / Math.max(1, cnt - 1)))));
      hl.setAttribute('x1', x(i)); hl.setAttribute('x2', x(i)); hl.setAttribute('visibility', 'visible');
      hd.setAttribute('cx', x(i)); hd.setAttribute('cy', y(nowB[i].v)); hd.setAttribute('visibility', 'visible');
      tip.innerHTML = '<b>' + label(nowB[i].i) + '</b><span>' + LABEL[state.metric] + ' <strong>' + fmt(state.metric, nowB[i].v) + '</strong></span>'
        + (state.compare && prevB[i] ? '<span>Previous period <strong>' + fmt(state.metric, prevB[i].v) + '</strong></span>' : '');
      tip.hidden = false;
      var left = x(i) * r.width / W, w = tip.offsetWidth;
      tip.style.left = Math.max(w / 2, Math.min(r.width - w / 2, left)) + 'px';
    });
    sv.addEventListener('mouseleave', function () { tip.hidden = true; hl.setAttribute('visibility', 'hidden'); hd.setAttribute('visibility', 'hidden'); });

    rep.querySelector('[data-zar-title]').textContent = LABEL[state.metric];
    rep.querySelector('[data-zar-legend]').textContent = LABEL[state.metric];
    var rl = state.range === 'year' ? 'This year' : 'Last ' + state.range + ' days';
    rep.querySelector('[data-zar-sub]').textContent = rl + ' · by ' + state.group;
    rep.querySelector('[data-zar-chips]').style.display = state.metric === 'apps' ? '' : 'none';
  };

  var redraw = function () { drawKpis(); drawChart(); };
  var group = function (sel, attr, key) {
    rep.querySelectorAll(sel).forEach(function (b) {
      b.addEventListener('click', function () {
        rep.querySelectorAll(sel).forEach(function (x) { x.classList.toggle('is-on', x === b); if (x.hasAttribute('aria-selected')) x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
        state[key] = b.getAttribute(attr) || '';
        redraw();
      });
    });
  };
  group('[data-zar-range]', 'data-zar-range', 'range');
  group('[data-zar-metric]', 'data-zar-metric', 'metric');
  group('[data-zar-group]', 'data-zar-group', 'group');
  group('[data-zar-level]', 'data-zar-level', 'level');
  var cmp = rep.querySelector('[data-zar-compare]');
  if (cmp) cmp.addEventListener('change', function () { state.compare = cmp.checked; drawChart(); });
  var rt; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(drawChart, 150); });

  /* Export the selected period, one row per day, every metric */
  var exp = rep.querySelector('[data-zar-export]');
  if (exp) exp.addEventListener('click', function () {
    var n = spanDays(), rows = [['Date', 'Applications', 'New students', 'Accepted', 'Contact messages', 'Payments received' + (cur ? ' (' + cur + ')' : ''), 'Certificates']];
    for (var i = N - n; i < N; i++) rows.push([D.days[i], D.apps[i], D.students[i], D.accepted[i], D.messages[i], D.paid[i], D.certs[i]]);
    var csv = rows.map(function (r) { return r.join(','); }).join('\r\n');
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
    a.download = 'zebra-report-' + (state.range === 'year' ? 'this-year' : state.range + '-days') + '-' + D.days[N - 1] + '.csv';
    document.body.appendChild(a); a.click(); a.remove();
  });

  redraw();
})();
