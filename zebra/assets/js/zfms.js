/* ZFMS shared behaviors: sidebar, dropdowns, modals, table filter, password UX. */
(function () {
  'use strict';

  /* Mobile sidebar */
  var menuBtn = document.querySelector('[data-nav-toggle]');
  var veil = document.querySelector('.sidebar-veil');
  function closeNav() { document.body.classList.remove('nav-open'); }
  if (menuBtn) {
    menuBtn.addEventListener('click', function () {
      document.body.classList.toggle('nav-open');
    });
  }
  if (veil) veil.addEventListener('click', closeNav);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { closeNav(); closeModals(); closeDropdowns(); }
  });

  /* Dropdowns */
  function closeDropdowns() {
    document.querySelectorAll('.dropdown.open').forEach(function (d) { d.classList.remove('open'); });
  }
  document.addEventListener('click', function (e) {
    var trigger = e.target.closest('[data-dropdown]');
    if (trigger) {
      var dd = trigger.closest('.dropdown');
      var wasOpen = dd.classList.contains('open');
      closeDropdowns();
      if (!wasOpen) dd.classList.add('open');
      return;
    }
    if (!e.target.closest('.dropdown-menu')) closeDropdowns();
  });

  /* Modals: [data-modal-open="#id"], [data-modal-close] */
  function closeModals() {
    document.querySelectorAll('.modal-veil.open').forEach(function (m) { m.classList.remove('open'); });
  }
  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-modal-open]');
    if (opener) {
      e.preventDefault();
      var target = document.querySelector(opener.getAttribute('data-modal-open'));
      if (target) {
        target.classList.add('open');
        /* Confirm-form pattern: copy a value into the modal's hidden input */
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
    if (e.target.closest('[data-modal-close]') || e.target.classList.contains('modal-veil')) {
      closeModals();
    }
  });

  /* Live table / card filter: <input data-filter="#targetRowsSelector"> */
  document.querySelectorAll('[data-filter]').forEach(function (input) {
    input.addEventListener('input', function () {
      var q = input.value.toLowerCase().trim();
      document.querySelectorAll(input.getAttribute('data-filter')).forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
      });
    });
  });

  /* Password visibility toggles */
  document.querySelectorAll('.pw-eye').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = btn.closest('.pw-wrap').querySelector('input');
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.innerHTML = show ? '<i class="fa-solid fa-eye-slash"></i>' : '<i class="fa-solid fa-eye"></i>';
    });
  });

  /* Password strength meter: input[data-strength="#meterSpan"] */
  document.querySelectorAll('[data-strength]').forEach(function (input) {
    var bar = document.querySelector(input.getAttribute('data-strength'));
    if (!bar) return;
    input.addEventListener('input', function () {
      var v = input.value, s = 0;
      if (v.length >= 8) s++;
      if (v.length >= 12) s++;
      if (/[A-Z]/.test(v)) s++;
      if (/[0-9]/.test(v)) s++;
      if (/[^A-Za-z0-9]/.test(v)) s++;
      var pct = Math.min(100, s * 25);
      bar.style.width = pct + '%';
      bar.style.background = s <= 1 ? '#B3372E' : s === 2 ? '#D99221' : s === 3 ? '#D9B221' : '#1E6B4F';
    });
  });

  /* Double-submit guard */
  document.querySelectorAll('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var btn = form.querySelector('button[type=submit]');
      if (btn) {
        /* Defer the disable: a button disabled inside the submit event is
           excluded from the POST body, which drops its name (e.g.
           reply_submit) and skips the PHP handler entirely. */
        setTimeout(function () {
          btn.disabled = true;
          btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Working…';
        }, 0);
      }
    });
  });

  /* Auto-dismiss flash alerts after 6s */
  document.querySelectorAll('.alert[data-auto]').forEach(function (el) {
    setTimeout(function () {
      el.style.transition = 'opacity .4s ease';
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 450);
    }, 6000);
  });
})();
