<?php
/**
 * Public bonafide certificate verification — anyone with the code on a
 * certificate (a university, an employer, the student themself) can
 * confirm it's genuine. No login required by design; the verification_code
 * is long and random enough that it can't be guessed or enumerated, and
 * only a deliberately limited set of fields is shown here (no email/phone).
 *
 * Every successful lookup is counted (bonafide_certificates.verify_count /
 * last_verified_at) — the same audit trail pattern as verify_receipt.php.
 */
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/connect.php';
require_once __DIR__ . '/includes/bonafide_helpers.php';

$rawCode = trim((string) ($_GET['code'] ?? ''));
$code    = strtoupper($rawCode);

$formatValid = $code === '' || preg_match('/^[A-F0-9]{16,40}$/', $code) === 1;

$cert      = null;
$checkedAt = null;

if ($code !== '' && $formatValid) {
    $stmt = $conn->prepare(
        'SELECT bc.id, bc.university_name, bc.course_name, bc.intake, bc.academic_year, bc.nationality,
                bc.passport_number, bc.admission_number, bc.status, bc.issue_date, bc.generated_at,
                bc.verify_count, bc.last_verified_at, u.first_name, u.last_name
         FROM bonafide_certificates bc
         JOIN users u ON u.id = bc.user_id
         WHERE bc.verification_code = ?'
    );
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $cert = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($cert) {
        $checkedAt = time();
        $upd = $conn->prepare('UPDATE bonafide_certificates SET verify_count = verify_count + 1, last_verified_at = NOW() WHERE id = ?');
        $upd->bind_param('i', $cert['id']);
        $upd->execute();
        $upd->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="description" content="Confirm the authenticity of a Zebra Foundation bonafide certificate.">
<title><?= ($cert && $cert['status'] === 'Active') ? 'Valid certificate' : ($code !== '' ? 'Verification result' : 'Verify a certificate') ?> · Zebra Foundation</title>
<link rel="icon" type="image/png" sizes="32x32" href="../assets/brand/favicon-32.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
  :root {
    --green-900:#0A2A20; --green-800:#0E3B2C; --green-700:#12503B; --green-600:#176448; --green-500:#1F7A58;
    --green-150:#DCEBE2; --green-100:#EAF3EE; --green-050:#F2F8F4;
    --ink-950:#0C120F; --ink-900:#141B17; --ink-700:#333D37; --ink-500:#5F6B64; --ink-400:#8A948D; --ink-300:#B4BCB6;
    --line:#E4E9E5; --line-soft:#EEF1EE; --card:#FFFFFF; --canvas:#F5F7F5;
    --red-700:#7A241C; --red-600:#AC3A31; --red-100:#F7E6E4;
    --gold-600:#B57E1E; --gold-100:#F7EEDC;
    --shadow: 0 4px 10px rgba(16,22,19,.06), 0 32px 64px -24px rgba(16,22,19,.24);
  }
  @media (prefers-color-scheme: dark) {
    :root {
      --ink-950:#F5F8F6; --ink-900:#ECF1EE; --ink-700:#C7D0CA; --ink-500:#96A19A; --ink-400:#6A756E; --ink-300:#454F49;
      --line:#232D27; --line-soft:#1B2320; --card:#141B17; --canvas:#0B0F0D;
      --green-150:rgba(31,122,88,.32); --green-100:rgba(31,122,88,.18); --green-050:rgba(31,122,88,.10);
      --green-600:#29A06D; --green-500:#33B37E;
      --red-100:rgba(172,58,49,.2); --gold-100:rgba(181,126,30,.2);
      --shadow: 0 4px 10px rgba(0,0,0,.35), 0 32px 64px -24px rgba(0,0,0,.7);
    }
  }
  * { box-sizing: border-box; }
  html, body { margin:0; }
  body {
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    background:
      radial-gradient(circle at 1px 1px, var(--line) 1px, transparent 0) 0 0/22px 22px,
      var(--canvas);
    color: var(--ink-900);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
  }
  .wrap { max-width: 600px; margin: 0 auto; padding: 40px 18px 60px; }
  .brand { display:flex; align-items:center; gap:11px; margin-bottom:26px; }
  .brand img { width:auto; height:44px; max-width:90px; object-fit:contain; }
  .brand .name { font-family:'Sora',sans-serif; font-weight:700; font-size:16px; letter-spacing:.02em; }
  .brand .tag { display:block; font-size:11px; color: var(--ink-400); letter-spacing:.06em; text-transform:uppercase; margin-top:1px; }

  .card { background: var(--card); border-radius:20px; border:1px solid var(--line); overflow:hidden; box-shadow: var(--shadow); }
  .card + .card { margin-top:16px; }

  .lookup p { margin:0 0 16px; font-size:13.5px; line-height:1.6; color: var(--ink-500); }
  .lookup { padding:26px; }
  .lookup-row { display:flex; gap:10px; }
  .lookup-row input {
    flex:1; padding:13px 15px; border:1.5px solid var(--line); border-radius:12px;
    font:inherit; font-size:14px; letter-spacing:.03em; background: var(--canvas); color: var(--ink-900);
    text-transform:uppercase;
  }
  .lookup-row input:focus { outline:none; border-color: var(--green-500); box-shadow: 0 0 0 4px var(--green-100); }
  .btn {
    display:inline-flex; align-items:center; justify-content:center; gap:8px;
    padding:0 20px; height:46px; border:none; border-radius:12px; cursor:pointer;
    font:inherit; font-weight:700; font-size:13.5px; text-decoration:none; white-space:nowrap;
    transition: transform .15s ease;
  }
  .btn:active { transform: scale(.97); }
  .btn-primary { background: linear-gradient(96deg, var(--green-700), var(--green-600)); color:#fff; box-shadow: 0 8px 20px -6px rgba(23,100,72,.5); }
  .btn-ghost { background: var(--green-050); color: var(--green-700); }
  @media (prefers-color-scheme: dark) { .btn-ghost { color: var(--green-500); } }

  .seal-band { padding:30px 26px 24px; text-align:center; color:#fff; }
  .seal-band.ok   { background: linear-gradient(160deg, var(--green-800), var(--green-600)); }
  .seal-band.bad  { background: linear-gradient(160deg, var(--red-700), var(--red-600)); }
  .seal-band.warn { background: linear-gradient(160deg, #7A5A0E, var(--gold-600)); }
  .seal {
    width:74px; height:74px; margin:0 auto 14px; border-radius:50%;
    display:flex; align-items:center; justify-content:center; font-size:30px;
    background: rgba(255,255,255,.14); border:2px solid rgba(255,255,255,.35);
    box-shadow: 0 0 0 6px rgba(255,255,255,.08), 0 0 0 13px rgba(255,255,255,.05);
  }
  .seal-band h1 { margin:0; font-family:'Sora',sans-serif; font-size:20px; letter-spacing:-.01em; }
  .seal-band .sub { margin:6px 0 0; font-size:12.5px; opacity:.85; letter-spacing:.02em; }

  .name-hero { text-align:center; padding:22px 26px 6px; }
  .name-hero .value { font-family:'Sora',sans-serif; font-size:24px; font-weight:800; color: var(--green-800); letter-spacing:-.01em; }
  @media (prefers-color-scheme: dark) { .name-hero .value { color: var(--green-500); } }
  .name-hero .sub2 { font-size:12.5px; color: var(--ink-400); margin-top:4px; }

  .grid { display:grid; grid-template-columns:1fr 1fr; gap:0; padding:6px 26px 8px; }
  .grid .field { padding:12px 0; border-bottom:1px solid var(--line-soft); }
  .grid .field.span-2 { grid-column: 1 / -1; }
  .grid .field span { display:block; font-size:10.5px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color: var(--ink-400); margin-bottom:4px; }
  .grid .field b { font-size:14px; font-weight:600; color: var(--ink-900); }
  @media (max-width:480px) { .grid { grid-template-columns:1fr; } }

  .code-block { margin:14px 26px 22px; padding:16px 18px; border-radius:14px; background: var(--green-050); border:1px dashed var(--green-150); }
  .code-block span { display:block; font-size:10.5px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color: var(--green-700); margin-bottom:7px; }
  @media (prefers-color-scheme: dark) { .code-block span { color: var(--green-500); } }
  .code-row { display:flex; align-items:center; gap:10px; }
  .code-row code { flex:1; font-family:'SFMono-Regular',Consolas,'Courier New',monospace; font-size:14.5px; letter-spacing:.08em; color: var(--green-800); word-break:break-all; }
  @media (prefers-color-scheme: dark) { .code-row code { color: var(--green-500); } }
  .copy-btn {
    flex-shrink:0; border:none; background: var(--card); color: var(--green-700); width:34px; height:34px;
    border-radius:9px; cursor:pointer; font-size:13px; box-shadow: 0 1px 2px rgba(16,22,19,.08);
  }
  @media (prefers-color-scheme: dark) { .copy-btn { color: var(--green-500); } }
  .copy-btn.done { color: var(--green-500); }

  .provenance { padding:0 26px 22px; display:flex; flex-wrap:wrap; gap:6px 18px; font-size:12px; color: var(--ink-400); }
  .provenance b { color: var(--ink-700); font-weight:600; }
  .actions { padding:0 26px 26px; display:flex; gap:10px; flex-wrap:wrap; }

  .again { padding:20px 26px; border-top:1px solid var(--line-soft); }
  .again p { margin:0 0 10px; font-size:12.5px; color: var(--ink-400); }

  .foot { text-align:center; font-size:11.5px; line-height:1.7; color: var(--ink-300); margin-top:24px; padding:0 10px; }
  .foot a { color: var(--ink-400); }

  @media print {
    body { background:#fff !important; }
    .brand img, .again, .foot, .actions, .lookup, .copy-btn { display:none !important; }
    .card { box-shadow:none; border:1px solid #ccc; }
    .wrap { padding:0; max-width:100%; }
  }
</style>
</head>
<body>
<div class="wrap">
  <div class="brand">
    <img src="../assets/img/logo-green.png" alt="Zebra Foundation">
    <div><div class="name">ZEBRA FOUNDATION</div><span class="tag">Certificate verification</span></div>
  </div>

  <?php if ($code === ''): ?>
    <div class="card"><div class="lookup">
      <p>Enter the verification code printed on a Zebra Foundation bonafide certificate to confirm it's genuine.</p>
      <form method="GET" class="lookup-row">
        <input type="text" name="code" placeholder="e.g. 4F9A2B1C0D3E5678AB90" autocomplete="off" autocapitalize="characters" spellcheck="false" autofocus>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-shield-halved"></i> Verify</button>
      </form>
    </div></div>

  <?php elseif (!$formatValid): ?>
    <div class="card">
      <div class="seal-band bad"><div class="seal"><i class="fa-solid fa-triangle-exclamation"></i></div>
        <h1>That code doesn't look right</h1>
        <div class="sub">Verification codes are 20-character combinations of letters and numbers.</div>
      </div>
      <div class="again">
        <p>Double check the code on the certificate and try again.</p>
        <form method="GET" class="lookup-row">
          <input type="text" name="code" placeholder="e.g. 4F9A2B1C0D3E5678AB90" autocomplete="off" autocapitalize="characters" spellcheck="false">
          <button type="submit" class="btn btn-primary"><i class="fa-solid fa-shield-halved"></i> Verify</button>
        </form>
      </div>
    </div>

  <?php elseif (!$cert): ?>
    <div class="card">
      <div class="seal-band bad"><div class="seal"><i class="fa-solid fa-circle-xmark"></i></div>
        <h1>Not a valid certificate</h1>
        <div class="sub">No Zebra Foundation certificate matches this code.</div>
      </div>
      <div class="again">
        <p>If you believe this is an error, contact the admissions office using the details below.</p>
        <form method="GET" class="lookup-row">
          <input type="text" name="code" placeholder="e.g. 4F9A2B1C0D3E5678AB90" autocomplete="off" autocapitalize="characters" spellcheck="false">
          <button type="submit" class="btn btn-primary"><i class="fa-solid fa-shield-halved"></i> Verify</button>
        </form>
      </div>
    </div>

  <?php else:
      $name        = trim($cert['first_name'] . ' ' . $cert['last_name']);
      $totalChecks = (int) $cert['verify_count'] + 1;
      $revoked     = $cert['status'] === 'Revoked';
  ?>
    <div class="card">
      <div class="seal-band <?= $revoked ? 'warn' : 'ok' ?>">
        <div class="seal"><i class="fa-solid <?= $revoked ? 'fa-ban' : 'fa-circle-check' ?>"></i></div>
        <h1><?= $revoked ? 'Certificate revoked' : 'Valid certificate' ?></h1>
        <div class="sub">Issued by Zebra Foundation · <?= e(zfms_certificate_number((int) $cert['id'])) ?></div>
      </div>

      <div class="name-hero">
        <div class="value"><?= e($name) ?></div>
        <div class="sub2"><?= e($cert['course_name']) ?> · <?= e($cert['university_name']) ?></div>
      </div>

      <div class="grid">
        <div class="field"><span>Nationality</span><b><?= e((string) ($cert['nationality'] ?: '-')) ?></b></div>
        <div class="field"><span>Status</span><b><?= e($cert['status']) ?></b></div>
        <?php if ($cert['passport_number']): ?><div class="field"><span>Passport number</span><b><?= e($cert['passport_number']) ?></b></div><?php endif; ?>
        <?php if ($cert['admission_number']): ?><div class="field"><span>Admission number</span><b><?= e($cert['admission_number']) ?></b></div><?php endif; ?>
        <?php if ($cert['intake']): ?><div class="field"><span>Intake</span><b><?= e($cert['intake']) ?></b></div><?php endif; ?>
        <?php if ($cert['academic_year']): ?><div class="field"><span>Academic year</span><b><?= e($cert['academic_year']) ?></b></div><?php endif; ?>
        <div class="field"><span>Issue date</span><b><?= e(format_date($cert['issue_date'])) ?></b></div>
        <div class="field"><span>Certificate generated</span><b><?= e(format_date($cert['generated_at'])) ?></b></div>
      </div>

      <div class="code-block">
        <span>Verification code</span>
        <div class="code-row">
          <code id="vcode"><?= e($code) ?></code>
          <button type="button" class="copy-btn" id="copy-btn" title="Copy code" aria-label="Copy verification code"><i class="fa-solid fa-copy"></i></button>
        </div>
      </div>

      <div class="provenance">
        <span>Verified <b><?= $totalChecks ?></b> time<?= $totalChecks === 1 ? '' : 's' ?></span>
        <span>This check: <b><?= e(date('M j, Y g:i A', $checkedAt)) ?></b></span>
      </div>

      <div class="actions">
        <button type="button" class="btn btn-ghost" onclick="window.print()"><i class="fa-solid fa-print"></i> Print</button>
      </div>

      <div class="again">
        <p>Verifying a different certificate?</p>
        <form method="GET" class="lookup-row">
          <input type="text" name="code" placeholder="e.g. 4F9A2B1C0D3E5678AB90" autocomplete="off" autocapitalize="characters" spellcheck="false">
          <button type="submit" class="btn btn-primary"><i class="fa-solid fa-shield-halved"></i> Verify</button>
        </form>
      </div>
    </div>
  <?php endif; ?>

  <div class="foot">
    This page confirms only that a certificate with this code was issued by Zebra Foundation — it does not verify the
    identity of whoever is presenting it.<br>
    Questions about a certificate? Contact <a href="mailto:<?= e(MAIL_USER) ?>"><?= e(MAIL_USER) ?></a>.
  </div>
</div>
<script>
(function () {
  document.querySelectorAll('input[name="code"]').forEach(function (el) {
    el.addEventListener('input', function () { el.value = el.value.toUpperCase(); });
  });
  var copyBtn = document.getElementById('copy-btn');
  if (copyBtn) {
    copyBtn.addEventListener('click', function () {
      var text = document.getElementById('vcode').textContent;
      var done = function () {
        copyBtn.classList.add('done');
        copyBtn.innerHTML = '<i class="fa-solid fa-check"></i>';
        setTimeout(function () {
          copyBtn.classList.remove('done');
          copyBtn.innerHTML = '<i class="fa-solid fa-copy"></i>';
        }, 1600);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done).catch(function () {});
      } else {
        var ta = document.createElement('textarea');
        ta.value = text; document.body.appendChild(ta); ta.select();
        try { document.execCommand('copy'); done(); } catch (e) {}
        document.body.removeChild(ta);
      }
    });
  }
})();
</script>
</body>
</html>
