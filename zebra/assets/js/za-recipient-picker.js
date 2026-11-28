/* ZEBRA CONSOLE — AJAX recipient picker (Admin_send_massages.php).
   Never holds more than one fetched page of students: search results are
   paginated from the server, and "select all matching" sends a filter
   snapshot (not a list of ids) that the server expands at send time. */
(function () {
  'use strict';

  var root = document.getElementById('recipient-picker');
  if (!root) return;

  var form         = root.closest('form');
  var searchInput  = document.getElementById('rp-search');
  var statusSelect = document.getElementById('rp-status');
  var panel        = document.getElementById('rp-panel');
  var resultsEl    = document.getElementById('rp-results');
  var footEl       = document.getElementById('rp-panel-foot');
  var chipsEl      = document.getElementById('rp-chips');
  var chipsEmptyEl = document.getElementById('rp-chips-empty');
  var summaryEl    = document.getElementById('rp-summary');
  var searchUrl    = root.getAttribute('data-search-url');
  var PAGE_SIZE    = 30;

  var statusLabels = {};
  Array.prototype.forEach.call(statusSelect.options, function (o) {
    statusLabels[o.value] = o.textContent;
  });

  var state = {
    q: '',
    status: '',
    offset: 0,
    hasMore: false,
    loading: false,
    results: [],
    selected: new Map(),  // id -> {id, name, email}
    bulkGroups: []        // [{key, q, status, label, count}]
  };

  function debounce(fn, wait) {
    var t;
    return function () {
      var args = arguments, ctx = this;
      clearTimeout(t);
      t = setTimeout(function () { fn.apply(ctx, args); }, wait);
    };
  }

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined && text !== null) n.textContent = text;
    return n;
  }

  function statusLabel(status) {
    return statusLabels[status] || status;
  }

  function criteriaValid() {
    return searchInput.value.trim().length >= 2 || statusSelect.value !== '';
  }

  function openPanel() { panel.hidden = false; }
  function closePanel() { panel.hidden = true; }

  function runSearch(reset) {
    var q = searchInput.value.trim();
    var status = statusSelect.value;
    if (reset) { state.offset = 0; state.results = []; }
    state.q = q;
    state.status = status;

    if (!criteriaValid()) {
      closePanel();
      return;
    }

    state.loading = true;
    openPanel();
    renderResults();

    var url = searchUrl + '?mode=search&q=' + encodeURIComponent(q) +
      '&status=' + encodeURIComponent(status) + '&offset=' + state.offset + '&limit=' + PAGE_SIZE;

    fetch(url)
      .then(function (r) { return r.json(); })
      .then(function (data) {
        state.loading = false;
        var rows = data.students || [];
        state.results = reset ? rows : state.results.concat(rows);
        state.hasMore = !!data.has_more;
        renderResults();
      })
      .catch(function () {
        state.loading = false;
        renderResults();
      });
  }

  var debouncedSearch = debounce(function () { runSearch(true); }, 300);

  function renderResults() {
    resultsEl.innerHTML = '';
    footEl.innerHTML = '';

    if (state.results.length) {
      state.results.forEach(function (s) {
        var row = el('div', 'za-rp-row' + (state.selected.has(s.id) ? ' added' : ''));
        row.setAttribute('role', 'button');
        row.tabIndex = 0;

        var who = el('div', 'za-rp-row-who');
        who.appendChild(el('div', 'cell-main', s.name));
        who.appendChild(el('div', 'cell-sub', s.email));
        row.appendChild(who);

        row.appendChild(el('span', 'za-badge' + (s.tone ? ' ' + s.tone : ''), s.status || 'No application'));

        var mark = el('span', 'za-rp-row-mark');
        mark.innerHTML = '<i class="fa-solid fa-check"></i>';
        row.appendChild(mark);

        row.addEventListener('click', function () { toggleStudent(s); });
        row.addEventListener('keydown', function (e) {
          if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleStudent(s); }
        });

        resultsEl.appendChild(row);
      });
    } else if (!state.loading) {
      resultsEl.appendChild(el('div', 'za-rp-empty', 'No students match yet — try a different search or status.'));
    }

    if (state.loading) {
      var loadingRow = el('div', 'za-rp-loading');
      loadingRow.innerHTML = '<i class="fa-solid fa-circle-notch za-rp-spin"></i> Searching…';
      resultsEl.appendChild(loadingRow);
    }

    if (!state.loading && criteriaValid()) {
      var selectAllBtn = el('button', 'za-btn za-btn-ghost za-btn-sm', 'Select all matching');
      selectAllBtn.type = 'button';
      selectAllBtn.addEventListener('click', onSelectAllMatching);
      footEl.appendChild(selectAllBtn);

      if (state.hasMore) {
        var moreBtn = el('button', 'za-btn za-btn-ghost za-btn-sm', 'Load more');
        moreBtn.type = 'button';
        moreBtn.addEventListener('click', function () {
          state.offset += PAGE_SIZE;
          runSearch(false);
        });
        footEl.appendChild(moreBtn);
      }
    }
  }

  function toggleStudent(s) {
    if (state.selected.has(s.id)) {
      state.selected.delete(s.id);
    } else {
      state.selected.set(s.id, { id: s.id, name: s.name, email: s.email });
    }
    renderResults();
    renderChips();
  }

  function onSelectAllMatching(e) {
    var btn = e.currentTarget;
    var q = state.q, status = state.status;
    var key = status + '::' + q.toLowerCase();
    if (state.bulkGroups.some(function (g) { return g.key === key; })) {
      closePanel();
      return;
    }

    btn.disabled = true;
    var original = btn.textContent;
    btn.textContent = 'Counting…';

    var url = searchUrl + '?mode=count&q=' + encodeURIComponent(q) + '&status=' + encodeURIComponent(status);
    fetch(url)
      .then(function (r) { return r.json(); })
      .then(function (data) {
        state.bulkGroups.push({
          key: key, q: q, status: status,
          label: bulkLabel(q, status),
          count: data.total || 0
        });
        renderChips();
        closePanel();
        searchInput.value = '';
        statusSelect.value = '';
      })
      .catch(function () {
        btn.disabled = false;
        btn.textContent = original;
      });
  }

  function bulkLabel(q, status) {
    var parts = [];
    if (q) parts.push('"' + q + '"');
    if (status) parts.push(statusLabel(status));
    return parts.length ? parts.join(' · ') : 'All students';
  }

  function makeChip(title, sub, icon, onRemove) {
    var chip = el('span', 'za-chip');
    chip.appendChild(el('i', icon));
    var text = el('span', 'za-chip-text');
    text.appendChild(el('b', null, title));
    if (sub) {
      text.appendChild(document.createElement('br'));
      text.appendChild(el('small', null, sub));
    }
    chip.appendChild(text);
    var rm = el('button', 'za-chip-remove', '×');
    rm.type = 'button';
    rm.setAttribute('aria-label', 'Remove ' + title);
    rm.addEventListener('click', onRemove);
    chip.appendChild(rm);
    return chip;
  }

  function renderChips() {
    chipsEl.innerHTML = '';
    var any = false;

    state.selected.forEach(function (s) {
      any = true;
      chipsEl.appendChild(makeChip(s.name, s.email, 'fa-solid fa-user', function () {
        state.selected.delete(s.id);
        renderChips();
        renderResults();
      }));
    });

    state.bulkGroups.forEach(function (g) {
      any = true;
      chipsEl.appendChild(makeChip(
        'All matching: ' + g.label,
        '≈ ' + g.count + ' student' + (g.count === 1 ? '' : 's'),
        'fa-solid fa-layer-group',
        function () {
          state.bulkGroups = state.bulkGroups.filter(function (x) { return x.key !== g.key; });
          renderChips();
        }
      ));
    });

    if (!any) {
      chipsEl.appendChild(chipsEmptyEl);
      summaryEl.textContent = '';
      return;
    }

    var bits = [];
    if (state.selected.size) {
      bits.push(state.selected.size + ' individual student' + (state.selected.size === 1 ? '' : 's'));
    }
    if (state.bulkGroups.length) {
      var totalBulk = state.bulkGroups.reduce(function (sum, g) { return sum + g.count; }, 0);
      bits.push(state.bulkGroups.length + ' group' + (state.bulkGroups.length === 1 ? '' : 's') +
        ' (≈' + totalBulk + ' students)');
    }
    summaryEl.textContent = bits.join(' + ') + ' selected.';
  }

  searchInput.addEventListener('input', debouncedSearch);
  searchInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') e.preventDefault(); // this input lives inside the compose <form>
  });
  searchInput.addEventListener('focus', function () {
    if (criteriaValid()) openPanel();
  });
  statusSelect.addEventListener('change', function () { runSearch(true); });

  document.addEventListener('click', function (e) {
    // Row clicks synchronously rebuild #rp-results (innerHTML reset), which
    // detaches e.target from the document before this bubbles here — so
    // root.contains(e.target) would wrongly read false. composedPath()
    // captures the path at dispatch time, before any mutation.
    var path = typeof e.composedPath === 'function' ? e.composedPath() : [e.target];
    if (path.indexOf(root) === -1) closePanel();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closePanel();
  });

  if (form) {
    form.addEventListener('submit', function () {
      form.querySelectorAll('.rp-hidden-field').forEach(function (n) { n.remove(); });

      state.selected.forEach(function (s) {
        var inp = el('input');
        inp.type = 'hidden';
        inp.name = 'selected_ids[]';
        inp.value = s.id;
        inp.className = 'rp-hidden-field';
        form.appendChild(inp);
      });

      if (state.bulkGroups.length) {
        var bulkInp = el('input');
        bulkInp.type = 'hidden';
        bulkInp.name = 'bulk_criteria';
        bulkInp.className = 'rp-hidden-field';
        bulkInp.value = JSON.stringify(state.bulkGroups.map(function (g) {
          return { q: g.q, status: g.status };
        }));
        form.appendChild(bulkInp);
      }
    });
  }

  renderChips();
})();
