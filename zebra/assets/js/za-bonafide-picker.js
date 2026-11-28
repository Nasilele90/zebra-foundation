/* ZEBRA CONSOLE — student picker for the bonafide certificate search
   landing page (admin_bonafide.php with no ?id=). Same AJAX-search-as-you-
   type shape as the payments picker, but selecting a result just navigates
   to that student's certificate page rather than filling a form. */
(function () {
  'use strict';

  var root = document.getElementById('bonafide-picker');
  if (!root) return;

  var searchInput = document.getElementById('bp-search');
  var panel       = document.getElementById('bp-panel');
  var resultsEl   = document.getElementById('bp-results');
  var searchUrl   = root.getAttribute('data-search-url');
  var goto_       = root.getAttribute('data-goto');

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

  function openPanel() { panel.hidden = false; }
  function closePanel() { panel.hidden = true; }

  function runSearch() {
    var q = searchInput.value.trim();
    if (q.length < 2 && !/^\d+$/.test(q)) {
      closePanel();
      return;
    }
    resultsEl.innerHTML = '';
    resultsEl.appendChild(el('div', 'za-rp-loading', 'Searching…'));
    openPanel();

    fetch(searchUrl + '?q=' + encodeURIComponent(q) + '&limit=20')
      .then(function (r) { return r.json(); })
      .then(function (data) { renderResults(data.students || []); })
      .catch(function () { renderResults([]); });
  }
  var debouncedSearch = debounce(runSearch, 300);

  function renderResults(students) {
    resultsEl.innerHTML = '';
    if (!students.length) {
      resultsEl.appendChild(el('div', 'za-rp-empty', 'No students match yet — try a different search.'));
      return;
    }
    students.forEach(function (s) {
      var row = el('div', 'za-rp-row');
      row.setAttribute('role', 'button');
      row.tabIndex = 0;

      var who = el('div', 'za-rp-row-who');
      who.appendChild(el('div', 'cell-main', s.name));
      var subBits = [s.email];
      if (s.phone) subBits.push(s.phone);
      if (s.country) subBits.push(s.country);
      who.appendChild(el('div', 'cell-sub', subBits.join(' · ')));
      row.appendChild(who);

      if (s.status) row.appendChild(el('span', 'za-badge', s.status));

      row.addEventListener('click', function () { window.location.href = goto_ + s.id; });
      row.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); window.location.href = goto_ + s.id; }
      });
      resultsEl.appendChild(row);
    });
  }

  searchInput.addEventListener('input', debouncedSearch);
  searchInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') e.preventDefault();
  });

  document.addEventListener('click', function (e) {
    var path = typeof e.composedPath === 'function' ? e.composedPath() : [e.target];
    if (path.indexOf(root) === -1) closePanel();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closePanel();
  });
})();
