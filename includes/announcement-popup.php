<?php
/**
 * Homepage photo popup — included by index.php only.
 * Shows the live announcement ONCE per visitor (per published version):
 * the browser stores "zf-announce-<id>-<published time>" in localStorage the
 * moment it is shown. Publishing a new popup (or turning one back on) changes
 * that key, so everyone sees the new one once. Nothing renders when no popup
 * is live or the table doesn't exist.
 */
require_once __DIR__ . '/announcement.php';

$zfAnn = (isset($conn) && $conn instanceof mysqli) ? zf_announce_active($conn) : null;
if (!$zfAnn || !is_file(dirname(__DIR__) . '/' . $zfAnn['image_path'])) {
    return;
}
$zfH     = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$zfLink  = (string) $zfAnn['link_url'];
$zfExt   = $zfLink !== '' && !preg_match('~^https?://(www\.)?zebrafoundation\.in(/|$)~i', $zfLink);
$zfTitle = trim((string) $zfAnn['title']);
$zfImg   = $zfAnn['image_path'] . '?v=' . strtotime((string) $zfAnn['published_at']);
?>
<div class="zf-ann" id="zfAnn" data-key="zf-announce-<?= $zfH(zf_announce_version($zfAnn)) ?>" hidden>
  <div class="zf-ann__veil" data-zf-ann-close></div>
  <div class="zf-ann__box" role="dialog" aria-modal="true" aria-label="<?= $zfH($zfTitle !== '' ? $zfTitle : 'Announcement') ?>">
    <button type="button" class="zf-ann__x" data-zf-ann-close aria-label="Close announcement">&times;</button>
    <?php if ($zfLink !== ''): ?>
      <a href="<?= $zfH($zfLink) ?>" class="zf-ann__link"<?= $zfExt ? ' target="_blank" rel="noopener"' : '' ?> data-zf-ann-go>
        <img src="<?= $zfH($zfImg) ?>" alt="<?= $zfH($zfTitle) ?>" class="zf-ann__img" decoding="async">
      </a>
      <a href="<?= $zfH($zfLink) ?>" class="zf-ann__cta"<?= $zfExt ? ' target="_blank" rel="noopener"' : '' ?> data-zf-ann-go><?= $zfH($zfTitle !== '' ? $zfTitle : 'Learn more') ?> &rarr;</a>
    <?php else: ?>
      <img src="<?= $zfH($zfImg) ?>" alt="<?= $zfH($zfTitle) ?>" class="zf-ann__img" decoding="async">
    <?php endif; ?>
  </div>
</div>
<style>
  .zf-ann { position: fixed; inset: 0; z-index: 100000; display: grid; place-items: center; padding: 24px; }
  .zf-ann[hidden] { display: none; }
  .zf-ann__veil { position: absolute; inset: 0; background: rgba(6, 20, 12, .74); backdrop-filter: blur(4px); opacity: 0; transition: opacity .35s ease; }
  /* Large but never cropped: as big as the screen allows, up to 900px wide, photo keeps its proportions */
  .zf-ann__box { position: relative; width: auto; max-width: min(900px, 94vw); max-height: calc(100vh - 48px); display: flex; flex-direction: column; align-items: center; gap: 14px;
    opacity: 0; transform: translateY(18px) scale(.96); transition: opacity .4s cubic-bezier(.22,1,.36,1), transform .45s cubic-bezier(.22,1,.36,1); }
  .zf-ann.is-open .zf-ann__veil { opacity: 1; }
  .zf-ann.is-open .zf-ann__box { opacity: 1; transform: none; }
  .zf-ann__link { display: block; line-height: 0; border-radius: 22px; overflow: hidden; box-shadow: 0 40px 90px -24px rgba(0,0,0,.7), 0 0 0 6px rgba(255,255,255,.9); }
  .zf-ann__img { display: block; width: auto; height: auto; max-width: min(900px, 94vw); max-height: calc(100vh - 150px); min-width: min(420px, 88vw); border-radius: 22px; object-fit: contain; background: #fff; }
  .zf-ann__box > .zf-ann__img { box-shadow: 0 40px 90px -24px rgba(0,0,0,.7), 0 0 0 6px rgba(255,255,255,.9); }
  .zf-ann__link .zf-ann__img { border-radius: 0; transition: transform .4s ease; }
  .zf-ann__link:hover .zf-ann__img { transform: scale(1.015); }
  .zf-ann__cta { display: inline-flex; align-items: center; gap: 8px; padding: 14px 30px; border-radius: 999px; background: #51BE78; color: #fff !important; font: 700 16px/1.2 'Poppins', 'Segoe UI', Arial, sans-serif; letter-spacing: .01em; text-decoration: none; box-shadow: 0 12px 26px -10px rgba(81,190,120,.8); text-align: center; }
  .zf-ann__cta:hover { background: #1C5C36; }
  .zf-ann__x { position: absolute; top: -16px; right: -16px; z-index: 2; width: 44px; height: 44px; border-radius: 50%; border: 0; background: #fff; color: #1C5C36; font-size: 26px; line-height: 1; cursor: pointer; box-shadow: 0 8px 20px rgba(0,0,0,.3); display: grid; place-items: center; }
  .zf-ann__x:hover { background: #51BE78; color: #fff; }
  .zf-ann__x:focus-visible, .zf-ann__cta:focus-visible, .zf-ann__link:focus-visible { outline: 3px solid #C6F36B; outline-offset: 3px; }
  @media (max-width: 560px) {
    .zf-ann { padding: 14px; }
    .zf-ann__img { max-width: 92vw; max-height: calc(100vh - 140px); min-width: 0; }
    .zf-ann__x { top: 8px; right: 8px; }
    .zf-ann__cta { padding: 12px 22px; font-size: 15px; }
  }
  @media (prefers-reduced-motion: reduce) { .zf-ann__veil, .zf-ann__box { transition: none; } }
  body.zf-ann-lock { overflow: hidden; }
</style>
<script>
(function () {
  var box = document.getElementById('zfAnn'); if (!box) return;
  var key = box.getAttribute('data-key');
  try { if (localStorage.getItem(key)) { box.remove(); return; } } catch (e) {}
  var lastFocus = null;
  function remember() { try { localStorage.setItem(key, String(Date.now())); } catch (e) {} }
  function open() {
    lastFocus = document.activeElement;
    box.hidden = false; document.body.classList.add('zf-ann-lock');
    requestAnimationFrame(function () { requestAnimationFrame(function () { box.classList.add('is-open'); }); });
    remember();                                   // shown once — never again for this version
    var x = box.querySelector('.zf-ann__x'); if (x) setTimeout(function () { x.focus({ preventScroll: true }); }, 60);
  }
  function close() {
    box.classList.remove('is-open'); document.body.classList.remove('zf-ann-lock');
    setTimeout(function () { box.hidden = true; box.remove(); }, 350);
    if (lastFocus && lastFocus.focus) lastFocus.focus({ preventScroll: true });
  }
  box.querySelectorAll('[data-zf-ann-close]').forEach(function (el) { el.addEventListener('click', close); });
  box.querySelectorAll('[data-zf-ann-go]').forEach(function (el) { el.addEventListener('click', function () { setTimeout(close, 0); }); });
  document.addEventListener('keydown', function (e) {
    if (box.hidden) return;
    if (e.key === 'Escape') close();
    if (e.key === 'Tab') {                         // keep keyboard focus inside the dialog
      var f = [].slice.call(box.querySelectorAll('a[href], button')); if (!f.length) return;
      var i = f.indexOf(document.activeElement);
      if (e.shiftKey && i <= 0) { e.preventDefault(); f[f.length - 1].focus(); }
      else if (!e.shiftKey && i === f.length - 1) { e.preventDefault(); f[0].focus(); }
    }
  });
  /* 5 s after the page (and its loading screen) has finished */
  var start = function () { setTimeout(open, 5000); };   // 5 seconds after the page has fully loaded
  if (document.readyState === 'complete') start(); else window.addEventListener('load', start);
})();
</script>
