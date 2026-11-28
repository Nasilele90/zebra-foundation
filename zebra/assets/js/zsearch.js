/* =====================================================================
   ZEBRA SEARCH — header command palette for the admin console and the
   student portal (same .zx-search markup in both).

   The header <input> carries:
     data-zsearch-endpoint  JSON endpoint (ajax_global_search.php / ajax_student_search.php)
     data-zsearch-actions   JSON [{label, url, icon, keywords}]  quick actions
     data-zsearch-key       localStorage namespace for recent searches
   Pages come from the side menu (.zx-rail__nav a), so they never drift.

   Keeps the old behaviour: on pages with an in-page filter
   (data-global-search="selector" / data-filter="selector") typing still
   filters the page; the palette just adds results across the system.
   ===================================================================== */
(function () {
  'use strict';
  var input = document.querySelector('.zx-search input[data-zsearch-endpoint]');
  if (!input) return;
  var form = input.closest('.zx-search');
  var endpoint = input.getAttribute('data-zsearch-endpoint');
  var storeKey = 'zsearch-recent:' + (input.getAttribute('data-zsearch-key') || 'app');
  var actions = []; try { actions = JSON.parse(input.getAttribute('data-zsearch-actions') || '[]'); } catch (e) {}
  var pageFilter = input.getAttribute('data-global-search') || input.getAttribute('data-filter') || '';
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- pages from the side menu ---------- */
  var pages = [].slice.call(document.querySelectorAll('.zx-rail__nav a[href]'))
    .filter(function (a) { return !/logout/.test(a.getAttribute('href')); })
    .map(function (a) {
      var ico = a.querySelector('i'); var label = (a.querySelector('.zx-rail__text') || a).textContent.trim();
      var sec = a.previousElementSibling; while (sec && !sec.classList.contains('zx-rail__label')) sec = sec.previousElementSibling;
      return { label: label, url: a.getAttribute('href'), icon: ico ? ico.className : 'fa-solid fa-arrow-right', keywords: sec ? sec.textContent : '' };
    });

  /* ---------- DOM ---------- */
  var uid = 'zsr' + Math.random().toString(36).slice(2, 7);
  var panel = document.createElement('div');
  panel.className = 'zsr';
  panel.hidden = true;
  panel.innerHTML =
    '<div class="zsr__tabs" role="tablist" aria-label="Search scope"></div>' +
    '<div class="zsr__body" id="' + uid + '" role="listbox" aria-label="Search results"></div>' +
    '<div class="zsr__foot"><span class="zsr__keys"><kbd>↑</kbd><kbd>↓</kbd> move <kbd>Enter</kbd> open <kbd>Tab</kbd> scope <kbd>Esc</kbd> close</span><span class="zsr__stat" aria-live="polite"></span></div>';
  form.appendChild(panel);
  var tabsEl = panel.querySelector('.zsr__tabs'), body = panel.querySelector('.zsr__body'), stat = panel.querySelector('.zsr__stat');
  input.setAttribute('role', 'combobox');
  input.setAttribute('aria-autocomplete', 'list');
  input.setAttribute('aria-expanded', 'false');
  input.setAttribute('aria-controls', uid);
  input.setAttribute('autocomplete', 'off');
  input.setAttribute('spellcheck', 'false');

  var state = { q: '', groups: [], scope: 'all', active: -1, loading: false };
  var cache = {}, timer = null, ctl = null;

  /* ---------- helpers ---------- */
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function terms(q) { return q.toLowerCase().split(/\s+/).map(function (t) { return t.replace(/^#/, ''); }).filter(Boolean).slice(0, 5); }
  function mark(text, ts) {
    var s = esc(text); if (!ts.length) return s;
    var re = new RegExp('(' + ts.map(function (t) { return esc(t).replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }).join('|') + ')', 'gi');
    return s.replace(re, '<mark>$1</mark>');
  }
  function matchAll(hay, ts) { hay = hay.toLowerCase(); return ts.every(function (t) { return hay.indexOf(t) !== -1; }); }
  function recent() { try { return JSON.parse(localStorage.getItem(storeKey) || '[]'); } catch (e) { return []; } }
  function remember(q) {
    q = q.trim(); if (q.length < 2) return;
    var r = recent().filter(function (x) { return x.toLowerCase() !== q.toLowerCase(); }); r.unshift(q);
    try { localStorage.setItem(storeKey, JSON.stringify(r.slice(0, 6))); } catch (e) {}
  }

  /* ---------- local groups: recent / actions / pages ---------- */
  function localGroups(q) {
    var ts = terms(q), out = [];
    if (!ts.length) {
      var r = recent();
      if (r.length) out.push({ key: 'recent', label: 'Recent searches', icon: 'fa-solid fa-clock-rotate-left', clear: true,
        items: r.map(function (x) { return { title: x, icon: 'fa-solid fa-clock-rotate-left', fill: x }; }) });
      if (actions.length) out.push({ key: 'actions', label: 'Quick actions', icon: 'fa-solid fa-bolt', items: actions.slice(0, 6).map(toItem) });
      out.push({ key: 'pages', label: 'Go to', icon: 'fa-solid fa-compass', items: pages.slice(0, 8).map(toItem) });
      return out;
    }
    var a = actions.filter(function (x) { return matchAll(x.label + ' ' + (x.keywords || ''), ts); }).map(toItem);
    var p = pages.filter(function (x) { return matchAll(x.label + ' ' + (x.keywords || ''), ts); }).map(toItem);
    var both = a.concat(p).slice(0, 6);
    if (both.length) out.push({ key: 'pages', label: 'Pages & actions', icon: 'fa-solid fa-compass', items: both });
    return out;
  }
  function toItem(x) { return { title: x.label, sub: x.sub || '', url: x.url, icon: x.icon || 'fa-solid fa-arrow-right', run: x.run }; }

  /* ---------- render ---------- */
  function visibleGroups() {
    return state.groups.filter(function (g) { return state.scope === 'all' || g.key === state.scope; });
  }
  function options() { return [].slice.call(body.querySelectorAll('[role="option"]')); }

  function render() {
    var ts = terms(state.q), groups = visibleGroups(), html = '', n = 0;
    /* scope tabs (only when there are server results to split) */
    var serverGroups = state.groups.filter(function (g) { return g.server; });
    if (serverGroups.length > 1) {
      var total = serverGroups.reduce(function (s, g) { return s + g.items.length; }, 0);
      tabsEl.innerHTML = '<button type="button" role="tab" data-scope="all" aria-selected="' + (state.scope === 'all') + '">All <span>' + total + '</span></button>' +
        serverGroups.map(function (g) {
          return '<button type="button" role="tab" data-scope="' + esc(g.key) + '" aria-selected="' + (state.scope === g.key) + '"><i class="' + esc(g.icon) + '"></i> ' + esc(g.label) + ' <span>' + g.items.length + '</span></button>';
        }).join('');
      tabsEl.hidden = false;
    } else { tabsEl.innerHTML = ''; tabsEl.hidden = true; if (state.scope !== 'all' && !serverGroups.some(function (g) { return g.key === state.scope; })) state.scope = 'all'; }

    groups.forEach(function (g) {
      html += '<div class="zsr__group" role="group" aria-label="' + esc(g.label) + '"><div class="zsr__ghead"><span><i class="' + esc(g.icon) + '"></i> ' + esc(g.label) + '</span>' +
        (g.clear ? '<button type="button" class="zsr__clear" data-clear>Clear</button>' : '') +
        (g.more && state.q ? '<a class="zsr__more" href="' + esc(g.more) + '" tabindex="-1">See all</a>' : '') + '</div>';
      g.items.forEach(function (it) {
        var id = uid + '-' + (n++);
        var lead = it.photo ? '<span class="zsr__av"><img src="' + esc(it.photo) + '" alt=""></span>'
          : it.avatar ? '<span class="zsr__av">' + esc(it.avatar) + '</span>'
          : '<span class="zsr__ico"><i class="' + esc(it.icon || g.icon) + '"></i></span>';
        html += '<a class="zsr__item" role="option" id="' + id + '" aria-selected="false" href="' + esc(it.url || '#') + '"' +
          (it.fill ? ' data-fill="' + esc(it.fill) + '"' : '') + (it.run ? ' data-run="' + esc(it.run) + '"' : '') + ' tabindex="-1">' +
          lead + '<span class="zsr__txt"><b>' + mark(it.title, ts) + '</b>' + (it.sub ? '<small>' + mark(it.sub, ts) + '</small>' : '') + '</span>' +
          '<span class="zsr__end">' + (it.badge ? '<em class="zsr__badge zsr__badge--' + esc(it.tone || 'grey') + '">' + esc(it.badge) + '</em>' : '') +
          (it.meta ? '<small>' + esc(it.meta) + '</small>' : '') + '</span></a>';
      });
      html += '</div>';
    });

    if (!html) {
      html = state.loading ? '<div class="zsr__empty"><span class="zsr__spin"></span> Searching…</div>'
        : '<div class="zsr__empty"><i class="fa-regular fa-face-meh"></i><b>No results for “' + esc(state.q) + '”</b><small>Try a name, email, country, course or reference number.</small></div>';
    } else if (state.loading) {
      html += '<div class="zsr__loading"><span class="zsr__spin"></span> Searching everything…</div>';
    }
    body.innerHTML = html;
    state.active = -1;
    if (state.q && options().length) setActive(firstServerIndex());
    input.setAttribute('aria-expanded', 'true');
  }
  function firstServerIndex() { return 0; }

  function setActive(i) {
    var opts = options(); if (!opts.length) { state.active = -1; input.removeAttribute('aria-activedescendant'); return; }
    if (i < 0) i = opts.length - 1; if (i >= opts.length) i = 0;
    opts.forEach(function (o, k) { o.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
    state.active = i;
    input.setAttribute('aria-activedescendant', opts[i].id);
    var o = opts[i], top = o.offsetTop, bot = top + o.offsetHeight;
    if (top < body.scrollTop + 4) body.scrollTop = top - 36; else if (bot > body.scrollTop + body.clientHeight) body.scrollTop = bot - body.clientHeight + 8;
  }

  function open() {
    if (!panel.hidden) return;
    panel.hidden = false;
    document.documentElement.classList.add('zsr-open');
    if (!reduce && panel.animate) panel.animate([{ opacity: 0, transform: 'translateY(-6px) scale(.985)' }, { opacity: 1, transform: 'none' }], { duration: 180, easing: 'cubic-bezier(.22,1,.36,1)' });
    update(input.value);
  }
  function close() {
    if (panel.hidden) return;
    panel.hidden = true;
    document.documentElement.classList.remove('zsr-open');
    input.setAttribute('aria-expanded', 'false');
    input.removeAttribute('aria-activedescendant');
  }

  /* ---------- data ---------- */
  function update(q) {
    state.q = q.trim();
    var local = localGroups(state.q);
    if (state.q.length < 2) {
      state.loading = false; state.groups = local; stat.textContent = ''; render(); return;
    }
    var key = state.q.toLowerCase();
    if (cache[key]) { apply(cache[key], local); return; }
    state.loading = true; state.groups = local; render();
    clearTimeout(timer);
    timer = setTimeout(function () { fetchQ(state.q, local); }, 160);
  }
  function fetchQ(q, local) {
    if (ctl) ctl.abort();
    ctl = window.AbortController ? new AbortController() : null;
    fetch(endpoint + '?q=' + encodeURIComponent(q), { credentials: 'same-origin', headers: { 'Accept': 'application/json' }, signal: ctl ? ctl.signal : undefined })
      .then(function (r) {
        if (r.redirected || !r.ok) throw new Error(r.redirected ? 'signed-out' : 'HTTP ' + r.status);
        return r.json();
      })
      .then(function (data) {
        data.groups.forEach(function (g) { g.server = true; });
        cache[q.toLowerCase()] = data;
        if (q === state.q) apply(data, local);
      })
      .catch(function (e) {
        if (e.name === 'AbortError') return;
        state.loading = false;
        if (q !== state.q) return;
        state.groups = local; render();
        stat.textContent = e.message === 'signed-out' ? 'Session ended — please sign in again' : 'Search is unavailable right now';
      });
  }
  function apply(data, local) {
    state.loading = false;
    state.groups = local.concat(data.groups);
    var n = data.groups.reduce(function (s, g) { return s + g.items.length; }, 0);
    stat.textContent = n + ' result' + (n === 1 ? '' : 's') + (typeof data.ms === 'number' ? ' · ' + data.ms + ' ms' : '');
    render();
  }

  /* ---------- go ---------- */
  function go(opt, newTab) {
    if (!opt) return false;
    if (opt.hasAttribute('data-clear')) return false;
    var fill = opt.getAttribute('data-fill');
    if (fill) { input.value = fill; input.dispatchEvent(new Event('input', { bubbles: true })); input.focus(); return true; }
    var run = opt.getAttribute('data-run');
    if (run === 'theme') {
      var dark = document.documentElement.getAttribute('data-theme') === 'dark';
      var btn = document.querySelector('[data-za-theme-set="' + (dark ? 'light' : 'dark') + '"], [data-theme-set="' + (dark ? 'light' : 'dark') + '"]');
      if (btn) btn.click(); close(); return true;
    }
    remember(state.q);
    var href = opt.getAttribute('href');
    if (newTab) window.open(href, '_blank', 'noopener'); else location.href = href;
    return true;
  }

  /* ---------- events ---------- */
  input.addEventListener('focus', open);
  input.addEventListener('click', open);
  input.addEventListener('input', function () { state.scope = 'all'; if (panel.hidden) open(); else update(input.value); });
  input.addEventListener('keydown', function (e) {
    if (panel.hidden && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) { open(); e.preventDefault(); return; }
    if (panel.hidden) return;
    if (e.key === 'ArrowDown') { e.preventDefault(); setActive(state.active + 1); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(state.active - 1); }
    else if (e.key === 'Home' && e.ctrlKey) { e.preventDefault(); setActive(0); }
    else if (e.key === 'End' && e.ctrlKey) { e.preventDefault(); setActive(options().length - 1); }
    else if (e.key === 'Tab' && !tabsEl.hidden) {
      e.preventDefault();
      var scopes = [].slice.call(tabsEl.querySelectorAll('[data-scope]')).map(function (b) { return b.getAttribute('data-scope'); });
      var i = scopes.indexOf(state.scope); state.scope = scopes[(i + (e.shiftKey ? -1 : 1) + scopes.length) % scopes.length]; render();
    }
    else if (e.key === 'Enter') {
      var opt = options()[state.active];
      if (opt) { e.preventDefault(); go(opt, e.ctrlKey || e.metaKey); return; }
      /* no result picked: an in-page filter keeps the old behaviour, otherwise let the form submit */
      if (pageFilter) { e.preventDefault(); close(); }
      else remember(input.value);
    }
    else if (e.key === 'Escape') {
      e.preventDefault(); e.stopPropagation();
      if (input.value) { input.value = ''; input.dispatchEvent(new Event('input', { bubbles: true })); } else { close(); input.blur(); }
    }
  });
  panel.addEventListener('mousedown', function (e) { if (!e.target.closest('a[href].zsr__more')) e.preventDefault(); });  /* keep focus in the input */
  panel.addEventListener('mousemove', function (e) { var o = e.target.closest('[role="option"]'); if (o) { var i = options().indexOf(o); if (i !== state.active) setActive(i); } });
  panel.addEventListener('click', function (e) {
    var t = e.target.closest('[data-scope]'); if (t) { state.scope = t.getAttribute('data-scope'); render(); return; }
    if (e.target.closest('[data-clear]')) { try { localStorage.removeItem(storeKey); } catch (x) {} update(input.value); return; }
    var o = e.target.closest('[role="option"]');
    if (o) { if (e.ctrlKey || e.metaKey || e.button === 1) { remember(state.q); return; } e.preventDefault(); go(o, false); }
  });
  document.addEventListener('mousedown', function (e) { if (!panel.hidden && !form.contains(e.target)) close(); });
  /* "/" focuses search from anywhere (Ctrl/Cmd+K is already wired by the portal scripts) */
  document.addEventListener('keydown', function (e) {
    if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
    var t = e.target; if (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName)) return;
    e.preventDefault();
    var toggle = document.querySelector('[data-zax-search], [data-search-toggle]');
    if (getComputedStyle(form).display === 'none' && toggle) toggle.click();
    input.focus();
  });

  /* ?q= on a page with an in-page filter: pre-fill and filter (admin side; the student script already does this) */
  var pq = new URLSearchParams(location.search).get('q');
  if (pq && pageFilter && !input.value && input.hasAttribute('data-global-search')) {
    input.value = pq;
    setTimeout(function () { input.dispatchEvent(new Event('input', { bubbles: true })); close(); }, 0);
  }
})();
