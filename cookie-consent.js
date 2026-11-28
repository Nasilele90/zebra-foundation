/* ==========================================================================
   ZEBRA FOUNDATION — GDPR COOKIE CONSENT / PRIVACY PREFERENCE CENTER
   Self-contained: injects the consent banner + preference center, remembers
   the visitor's choice, and re-opens from any [data-cookie-settings] trigger.

   Integrations & API:
     - Google Consent Mode v2: defaults to "denied" before any tag loads,
       updates automatically when the visitor decides.
     - Global Privacy Control / DNT: detected and surfaced in the UI.
     - ZebraCookies.isAllowed('analytics')          -> true/false
     - ZebraCookies.open()                          -> open preference center
     - document.addEventListener('zebra:cookie-consent', e => e.detail)
   ========================================================================== */
(function () {
    'use strict';

    var VERSION = 2;              // bump to re-ask everyone after a policy change
    var TTL_DAYS = 180;           // re-ask after 6 months (GDPR good practice)
    var KEY = 'zebra_cookie_consent';

    /* ---- Google Consent Mode v2: deny everything non-essential up front ---- */
    window.dataLayer = window.dataLayer || [];
    function gtag() { window.dataLayer.push(arguments); }
    gtag('consent', 'default', {
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied',
        analytics_storage: 'denied',
        functionality_storage: 'denied',
        personalization_storage: 'denied',
        security_storage: 'granted',
        wait_for_update: 500
    });

    /* ---- Privacy signals (Global Privacy Control / Do Not Track) ---- */
    var privacySignal = navigator.globalPrivacyControl === true || navigator.doNotTrack === '1';

    /* ---- Category & cookie register (single source of truth for the UI) ---- */
    var CATS = [
        {
            key: 'necessary',
            name: 'Strictly Necessary',
            locked: true,
            desc: 'Required for security, session management and the scholarship application forms. These cannot be turned off.',
            cookies: [
                { n: 'PHPSESSID', d: 'Session', p: 'Secures forms and keeps your session while you browse.' },
                { n: 'zebra_cookie_consent', d: '180 days', p: 'Remembers the cookie choices you make here.' }
            ]
        },
        {
            key: 'functional',
            name: 'Functional',
            locked: false,
            desc: 'Remember choices you make — like saved form details and display preferences — for a smoother experience.',
            cookies: [
                { n: 'zebra_prefs', d: 'Until cleared', p: 'Stores interface preferences and partially completed form details on this device.' }
            ]
        },
        {
            key: 'analytics',
            name: 'Analytics',
            locked: false,
            desc: 'Help us understand how visitors use the site so we can improve content and usability. Data is aggregated and anonymous.',
            cookies: [
                { n: '_ga / _ga_*', d: 'Up to 2 years', p: 'Google Analytics — counts visits and traffic sources. Set only while analytics is active.' }
            ]
        },
        {
            key: 'marketing',
            name: 'Marketing',
            locked: false,
            desc: 'Show you relevant updates about scholarships and programs, and measure the reach of our outreach and social media embeds.',
            cookies: [
                { n: 'Social embeds', d: 'Set by third parties', p: 'Facebook, Instagram and X may set cookies when their embedded content loads.' }
            ]
        }
    ];
    var OPTIONAL = CATS.filter(function (c) { return !c.locked; });

    /* ---- Storage: localStorage with cookie fallback (private browsing) ---- */
    function store(value) {
        try { localStorage.setItem(KEY, value); return; } catch (e) { /* fall through */ }
        var d = new Date(Date.now() + TTL_DAYS * 864e5);
        document.cookie = KEY + '=' + encodeURIComponent(value) + ';expires=' + d.toUTCString() + ';path=/;SameSite=Lax';
    }
    function retrieve() {
        try {
            var v = localStorage.getItem(KEY);
            if (v) return v;
        } catch (e) { /* fall through */ }
        var m = document.cookie.match(new RegExp('(?:^|; )' + KEY + '=([^;]*)'));
        return m ? decodeURIComponent(m[1]) : null;
    }

    function readConsent() {
        var raw = retrieve();
        if (!raw) return null;
        var c;
        try { c = JSON.parse(raw); } catch (e) { return null; }
        if (!c || c.v !== VERSION || !c.ts || !c.categories) return null;
        if (Date.now() - c.ts > TTL_DAYS * 864e5) return null;   // consent expired
        return c;
    }

    var current = readConsent();

    function consentId() {
        var s = 'ZF-';
        for (var i = 0; i < 8; i++) s += 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'[Math.floor(Math.random() * 31)];
        return s;
    }

    function applyConsent(categories) {
        gtag('consent', 'update', {
            ad_storage: categories.marketing ? 'granted' : 'denied',
            ad_user_data: categories.marketing ? 'granted' : 'denied',
            ad_personalization: categories.marketing ? 'granted' : 'denied',
            analytics_storage: categories.analytics ? 'granted' : 'denied',
            functionality_storage: categories.functional ? 'granted' : 'denied',
            personalization_storage: categories.functional ? 'granted' : 'denied'
        });
        document.dispatchEvent(new CustomEvent('zebra:cookie-consent', { detail: categories }));
    }

    function saveConsent(cats, method) {
        current = {
            v: VERSION,
            ts: Date.now(),
            id: consentId(),
            method: method,
            gpc: privacySignal,
            categories: {
                necessary: true,
                functional: !!cats.functional,
                analytics: !!cats.analytics,
                marketing: !!cats.marketing
            }
        };
        store(JSON.stringify(current));
        applyConsent(current.categories);
    }

    function fmtDate(ts) {
        try {
            return new Date(ts).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
        } catch (e) { return ''; }
    }

    /* ---- Markup ---- */
    var banner = document.createElement('div');
    banner.className = 'cc-banner';
    banner.setAttribute('role', 'region');
    banner.setAttribute('aria-label', 'Cookie consent');
    banner.innerHTML =
        '<div class="cc-banner-head">' +
        '  <span class="cc-banner-icon" aria-hidden="true"><i class="fas fa-cookie-bite"></i></span>' +
        '  <div><h3>Your privacy, your choice</h3>' +
        '  <span class="cc-banner-tag">Zebra Foundation uses cookies</span></div>' +
        '</div>' +
        '<p>Welcome! Zebra Foundation helps students and professionals unlock scholarships, design training and career opportunities. ' +
        'We use cookies to keep this site secure, remember your preferences and understand what helps visitors most. ' +
        'Strictly necessary cookies always stay on — everything else is your call. ' +
        'See our <a href="PrivacyPolicy.html#cookies-tracking">Privacy Policy</a>.</p>' +
        '<div class="cc-actions">' +
        '  <button type="button" class="cc-btn cc-btn-primary" data-cc="accept">Accept All</button>' +
        '  <button type="button" class="cc-btn cc-btn-secondary" data-cc="reject">Reject Non-Essential</button>' +
        '  <button type="button" class="cc-btn cc-btn-ghost" data-cc="customize"><i class="fas fa-sliders" aria-hidden="true"></i> Customize</button>' +
        '</div>';

    function catRow(cat) {
        var control = cat.locked
            ? '<span class="cc-always">Always active</span>'
            : '<label class="cc-switch"><input type="checkbox" id="ccT-' + cat.key + '" data-cc-toggle>' +
              '<span class="cc-slider" aria-hidden="true"></span>' +
              '<span class="sr-only">Allow ' + cat.name.toLowerCase() + ' cookies</span></label>';
        var rows = cat.cookies.map(function (ck) {
            return '<div class="cc-cookie">' +
                '<code class="cc-cookie-name">' + ck.n + '</code>' +
                '<span class="cc-cookie-dur">' + ck.d + '</span>' +
                '<span class="cc-cookie-purpose">' + ck.p + '</span>' +
                '</div>';
        }).join('');
        var count = cat.cookies.length;
        return '<div class="cc-cat" data-cat="' + cat.key + '">' +
            '<div class="cc-cat-row">' +
            '  <div class="cc-cat-text"><h4>' + cat.name + '</h4><p>' + cat.desc + '</p></div>' +
            '  ' + control +
            '</div>' +
            '<button type="button" class="cc-details-toggle" aria-expanded="false" aria-controls="ccD-' + cat.key + '">' +
            '  <i class="fas fa-chevron-down" aria-hidden="true"></i> ' + count + (count === 1 ? ' cookie' : ' cookies') +
            '</button>' +
            '<div class="cc-details" id="ccD-' + cat.key + '"><div class="cc-details-inner">' + rows + '</div></div>' +
            '</div>';
    }

    var overlay = document.createElement('div');
    overlay.className = 'cc-overlay';
    overlay.innerHTML =
        '<div class="cc-modal" role="dialog" aria-modal="true" aria-labelledby="ccModalTitle">' +
        '  <div class="cc-modal-head">' +
        '    <div class="cc-modal-title">' +
        '      <span class="cc-banner-icon" aria-hidden="true"><i class="fas fa-shield-halved"></i></span>' +
        '      <div><h3 id="ccModalTitle">Privacy Preference Center</h3>' +
        '      <p>Control how Zebra Foundation uses cookies on this device. Your choice is stored for ' + TTL_DAYS + ' days and can be changed anytime from &ldquo;Cookie Settings&rdquo; in the footer.</p></div>' +
        '    </div>' +
        '    <button type="button" class="cc-close" data-cc="close" aria-label="Close preference center"><i class="fas fa-times" aria-hidden="true"></i></button>' +
        '  </div>' +
        (privacySignal
            ? '<div class="cc-signal" role="note"><i class="fas fa-user-shield" aria-hidden="true"></i> Your browser sent a privacy signal (GPC/DNT) — optional cookies default to off.</div>'
            : '') +
        '  <div class="cc-summary" aria-live="polite"><span id="ccSummary"></span></div>' +
        '  <div class="cc-cats">' + CATS.map(catRow).join('') + '</div>' +
        '  <div class="cc-modal-actions">' +
        '    <button type="button" class="cc-btn cc-btn-primary" data-cc="save">Save Preferences</button>' +
        '    <button type="button" class="cc-btn cc-btn-secondary" data-cc="accept">Accept All</button>' +
        '    <button type="button" class="cc-btn cc-btn-secondary" data-cc="reject">Reject All</button>' +
        '  </div>' +
        '  <p class="cc-receipt" id="ccReceipt"></p>' +
        '</div>';

    var toast = document.createElement('div');
    toast.className = 'cc-toast';
    toast.setAttribute('role', 'status');

    document.body.appendChild(banner);
    document.body.appendChild(overlay);
    document.body.appendChild(toast);

    var modal = overlay.querySelector('.cc-modal');
    var lastFocus = null;
    var toastTimer = null;

    function getToggle(key) { return overlay.querySelector('#ccT-' + key); }

    function updateSummary() {
        var on = OPTIONAL.filter(function (c) { return getToggle(c.key).checked; }).length;
        var el = overlay.querySelector('#ccSummary');
        el.textContent = on + ' of ' + OPTIONAL.length + ' optional categories enabled';
    }

    function updateReceipt() {
        var el = overlay.querySelector('#ccReceipt');
        if (current && current.id) {
            el.innerHTML = 'Consent ID <b>' + current.id + '</b> &middot; saved ' + fmtDate(current.ts) +
                ' &middot; <a href="PrivacyPolicy.html#your-rights">Your rights</a>';
            el.style.display = '';
        } else {
            el.textContent = '';
            el.style.display = 'none';
        }
    }

    function showToast(msg) {
        toast.textContent = msg;
        toast.classList.add('cc-show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toast.classList.remove('cc-show'); }, 2600);
    }

    function showBanner() { banner.classList.add('cc-visible'); }
    function hideBanner() { banner.classList.remove('cc-visible'); }

    function openModal() {
        var cats = current ? current.categories : { functional: false, analytics: false, marketing: false };
        OPTIONAL.forEach(function (c) { getToggle(c.key).checked = !!cats[c.key]; });
        updateSummary();
        updateReceipt();
        lastFocus = document.activeElement;
        overlay.classList.add('cc-open');
        document.body.classList.add('cc-lock');
        hideBanner();
        modal.scrollTop = 0;
        modal.querySelector('[data-cc="save"]').focus();
    }

    function closeModal() {
        overlay.classList.remove('cc-open');
        document.body.classList.remove('cc-lock');
        if (lastFocus && lastFocus.focus) lastFocus.focus();
        if (!current) showBanner();   // no decision made yet — keep asking
    }

    function decide(cats, method, msg) {
        saveConsent(cats, method);
        overlay.classList.remove('cc-open');
        document.body.classList.remove('cc-lock');
        hideBanner();
        showToast(msg);
    }

    function allOn() { return { functional: true, analytics: true, marketing: true }; }
    function allOff() { return { functional: false, analytics: false, marketing: false }; }

    /* ---- Wiring ---- */
    banner.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-cc]');
        if (!btn) return;
        var action = btn.getAttribute('data-cc');
        if (action === 'accept') decide(allOn(), 'accept_all', 'All cookies enabled. Thank you!');
        else if (action === 'reject') decide(allOff(), 'reject_all', 'Only essential cookies will be used.');
        else if (action === 'customize') openModal();
    });

    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) { closeModal(); return; }
        var detailsBtn = e.target.closest('.cc-details-toggle');
        if (detailsBtn) {
            var open = detailsBtn.getAttribute('aria-expanded') === 'true';
            detailsBtn.setAttribute('aria-expanded', open ? 'false' : 'true');
            detailsBtn.closest('.cc-cat').classList.toggle('cc-expanded', !open);
            return;
        }
        var btn = e.target.closest('[data-cc]');
        if (!btn) return;
        var action = btn.getAttribute('data-cc');
        if (action === 'close') closeModal();
        else if (action === 'accept') decide(allOn(), 'accept_all', 'All cookies enabled. Thank you!');
        else if (action === 'reject') decide(allOff(), 'reject_all', 'Only essential cookies will be used.');
        else if (action === 'save') {
            var cats = {};
            OPTIONAL.forEach(function (c) { cats[c.key] = getToggle(c.key).checked; });
            decide(cats, 'custom', 'Your cookie preferences have been saved.');
        }
    });

    overlay.addEventListener('change', function (e) {
        if (e.target.hasAttribute('data-cc-toggle')) updateSummary();
    });

    document.addEventListener('keydown', function (e) {
        if (!overlay.classList.contains('cc-open')) return;
        if (e.key === 'Escape') { closeModal(); return; }
        if (e.key === 'Tab') {
            var focusables = modal.querySelectorAll('button, input:not([disabled]), a[href]');
            var first = focusables[0], last = focusables[focusables.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
    });

    // Footer "Cookie Settings" (or any other trigger) re-opens preferences
    document.querySelectorAll('[data-cookie-settings]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            openModal();
        });
    });

    /* ---- First visit: show banner once; returning visitors never see it ---- */
    if (!current) {
        setTimeout(showBanner, 3000);
    } else {
        applyConsent(current.categories);   // replay stored choice on every load
    }

    /* ---- Public API ---- */
    window.ZebraCookies = {
        open: openModal,
        get: function () { return current ? JSON.parse(JSON.stringify(current.categories)) : null; },
        isAllowed: function (cat) {
            if (cat === 'necessary') return true;
            return !!(current && current.categories[cat]);
        }
    };
})();
