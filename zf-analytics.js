/* ==========================================================================
   ZEBRA FOUNDATION — Google Analytics 4 (public pages only)

   Privacy rules (see PrivacyPolicy.html#cookies-tracking):
   - Loads ONLY after the visitor allows "Analytics" in the cookie banner
     (cookie-consent.js must be included BEFORE this file). If they later
     withdraw consent, cookie-consent.js sends consent 'denied' and GA stops
     using cookies.
   - Never runs on localhost / staging: only on the live www domain.
   - No ads features: Google signals and ad personalisation are off.
   - No personal data: query strings and #fragments are stripped from the
     page URL and same-site referrer before they are sent, except the public
     scholarship id (?id=) — so form values, search text, reset tokens or
     reference numbers in URLs never reach Google.
   - Not included on the student / admin portal (/zebra/) at all.
   ========================================================================== */
(function () {
    'use strict';

    var MEASUREMENT_ID = 'G-L60VV0JM74';
    var LIVE_HOST = 'www.zebrafoundation.in';
    var KEEP_PARAMS = ['id'];          // only non-personal params worth keeping

    if (location.hostname !== LIVE_HOST) return;              // dev / preview: never track
    if (/^\/zebra(\/|$)/i.test(location.pathname)) return;    // portal: never track

    window.dataLayer = window.dataLayer || [];
    function gtag() { window.dataLayer.push(arguments); }

    // Safety net if this page somehow lacks cookie-consent.js: deny by default.
    if (!window.ZebraCookies) {
        gtag('consent', 'default', { ad_storage: 'denied', ad_user_data: 'denied',
            ad_personalization: 'denied', analytics_storage: 'denied' });
    }

    function cleanUrl(href) {
        try {
            var u = new URL(href, location.href);
            var keep = new URLSearchParams();
            KEEP_PARAMS.forEach(function (k) {
                var v = u.searchParams.get(k);
                if (v !== null && /^\d{1,9}$/.test(v)) keep.set(k, v);
            });
            var q = keep.toString();
            return u.origin + u.pathname + (q ? '?' + q : '');
        } catch (e) {
            return location.origin + location.pathname;
        }
    }

    var loaded = false;
    function load() {
        if (loaded) return;
        loaded = true;

        var ref = document.referrer;
        if (ref) {
            try { if (new URL(ref).hostname === location.hostname) ref = cleanUrl(ref); }
            catch (e) { ref = ''; }
        }

        // 'set' applies the cleaned URL to every event (page_view, scroll, clicks…)
        gtag('set', { page_location: cleanUrl(location.href), page_referrer: ref });
        gtag('js', new Date());
        gtag('config', MEASUREMENT_ID, {
            page_location: cleanUrl(location.href),
            page_referrer: ref,
            page_title: document.title,
            allow_google_signals: false,
            allow_ad_personalization_signals: false
        });

        var s = document.createElement('script');
        s.async = true;
        s.src = 'https://www.googletagmanager.com/gtag/js?id=' + MEASUREMENT_ID;
        document.head.appendChild(s);
    }

    // Returning visitor who already allowed analytics
    if (window.ZebraCookies && window.ZebraCookies.isAllowed('analytics')) load();

    // Visitor decides now (banner or "Cookie settings")
    document.addEventListener('zebra:cookie-consent', function (e) {
        if (e.detail && e.detail.analytics) load();
    });
})();
