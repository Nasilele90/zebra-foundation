/* ZEBRA CONSOLE — single-select student picker for "New payment"
   (admin_payments.php). Same AJAX-search-as-you-type shape as the
   messaging recipient picker, but picks exactly one student. */
(function () {
  'use strict';

  var root = document.getElementById('payment-picker');
  if (!root) return;

  var searchInput   = document.getElementById('pp-search');
  var panel         = document.getElementById('pp-panel');
  var resultsEl     = document.getElementById('pp-results');
  var selectedEl    = document.getElementById('pp-selected');
  var userIdInput   = document.getElementById('pp-user-id');
  var appIdInput    = document.getElementById('pp-application-id');
  var courseInput   = document.getElementById('course_name');
  var searchUrl     = root.getAttribute('data-search-url');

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
      who.appendChild(el('div', 'cell-sub', s.email + (s.phone ? ' · ' + s.phone : '')));
      row.appendChild(who);

      if (s.status) row.appendChild(el('span', 'za-badge', s.status));

      row.addEventListener('click', function () { selectStudent(s); });
      row.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); selectStudent(s); }
      });
      resultsEl.appendChild(row);
    });
  }

  function selectStudent(s) {
    userIdInput.value = s.id;
    appIdInput.value = s.application_id || '';
    if (courseInput && !courseInput.value && s.course) courseInput.value = s.course;

    selectedEl.innerHTML = '';
    selectedEl.hidden = false;

    var chip = el('span', 'za-chip');
    chip.appendChild(el('i', 'fa-solid fa-user'));
    var text = el('span', 'za-chip-text');
    text.appendChild(el('b', null, s.name));
    text.appendChild(document.createElement('br'));
    text.appendChild(el('small', null, s.email + (s.application_id ? ' · Application #' + s.application_id : '')));
    chip.appendChild(text);

    var change = el('button', 'za-chip-remove', '×');
    change.type = 'button';
    change.setAttribute('aria-label', 'Change student');
    change.addEventListener('click', function () {
      userIdInput.value = '';
      appIdInput.value = '';
      selectedEl.hidden = true;
      selectedEl.innerHTML = '';
    });
    chip.appendChild(change);
    selectedEl.appendChild(chip);

    searchInput.value = '';
    closePanel();
  }

  searchInput.addEventListener('input', debouncedSearch);
  searchInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') e.preventDefault(); // lives inside the payment <form>
  });
  searchInput.addEventListener('focus', function () {
    if (resultsEl.children.length) openPanel();
  });

  document.addEventListener('click', function (e) {
    var path = typeof e.composedPath === 'function' ? e.composedPath() : [e.target];
    if (path.indexOf(root) === -1) closePanel();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closePanel();
  });
})();
