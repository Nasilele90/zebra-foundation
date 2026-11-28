<?php
/**
 * Admin: student directory.
 * Expects from users.php: $admin_email, $users (incl. is_online, created_at), $online, $countries.
 */

$newWeek = count(array_filter($users, fn ($u) => ($t = safe_strtotime($u['created_at'] ?? '')) !== false && $t >= strtotime('-7 days')));
$countryList = array_values(array_unique(array_filter(array_map(fn ($u) => trim((string) $u['country']), $users))));
sort($countryList, SORT_NATURAL | SORT_FLAG_CASE);
$ini = fn ($f, $l) => mb_strtoupper(mb_substr((string) $f, 0, 1) . mb_substr((string) $l, 0, 1));

za_head('All students');
za_shell_start('students', ['title' => 'All students', 'sub' => $admin_email, 'search' => '[data-zst-item]']);
?>
<?= za_flashes() ?>

<section class="zs-head">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Students</span>
    <h1>Student directory</h1>
    <p>Everyone registered on the portal. Filter, search or switch to the table to sort and export.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Registered</dt><dd><?= number_format(count($users)) ?></dd></div>
    <div><dt>Online now</dt><dd class="is-good"><?= (int) $online ?></dd></div>
    <div><dt>New this week</dt><dd><?= (int) $newWeek ?></dd></div>
    <div><dt>Countries</dt><dd><?= (int) $countries ?></dd></div>
  </dl>
</section>

<?php if (!$users): ?>
  <div class="zd-card"><?= za_empty('fa-solid fa-users', 'No students yet', 'Students appear here as soon as they register.') ?></div>
<?php else: ?>

<div class="zs-bar">
  <div class="zs-tabs" role="tablist" aria-label="Filter by status">
    <button type="button" class="is-on" data-zst-status="" role="tab" aria-selected="true">All <span><?= count($users) ?></span></button>
    <button type="button" data-zst-status="online" role="tab" aria-selected="false">Online <span><?= (int) $online ?></span></button>
    <button type="button" data-zst-status="offline" role="tab" aria-selected="false">Offline <span><?= count($users) - (int) $online ?></span></button>
  </div>
  <div class="zs-bar__right">
    <label class="zd-select">
      <span class="sr-only">Country</span>
      <select data-zst-country aria-label="Filter by country">
        <option value="">All countries</option>
        <?php foreach ($countryList as $c): ?><option value="<?= e(strtolower($c)) ?>"><?= e($c) ?></option><?php endforeach; ?>
      </select>
      <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
    </label>
    <label class="zd-select">
      <span class="sr-only">Sort</span>
      <select data-zst-sort aria-label="Sort students">
        <option value="newest">Newest first</option>
        <option value="name">Name A–Z</option>
        <option value="seen">Recently active</option>
      </select>
      <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
    </label>
    <div class="zar-seg zar-seg--dark" role="group" aria-label="View">
      <button type="button" class="is-on" data-zst-view="cards" aria-label="Cards view"><i class="fa-solid fa-grip"></i></button>
      <button type="button" data-zst-view="table" aria-label="Table view"><i class="fa-solid fa-list"></i></button>
    </div>
  </div>
</div>
<p class="zs-count" data-zst-count></p>

<!-- Cards view -->
<div class="zst-grid" data-zst-cards>
  <?php foreach ($users as $i => $u):
      $name = trim($u['first_name'] . ' ' . $u['last_name']);
      $seen = safe_strtotime($u['last_activity']) ?: 0;
  ?>
    <article class="zst-card<?= $u['is_online'] ? ' is-online' : '' ?>" data-zst-item
             data-status="<?= $u['is_online'] ? 'online' : 'offline' ?>"
             data-country="<?= e(strtolower(trim((string) $u['country']))) ?>"
             data-name="<?= e(strtolower($name)) ?>" data-id="<?= (int) $u['id'] ?>" data-seen="<?= $seen ?>">
      <div class="zst-cover" aria-hidden="true">
        <span class="zst-cover__id">#<?= (int) $u['id'] ?></span>
        <span class="zst-pill"><i></i><?= $u['is_online'] ? 'Online' : 'Offline' ?></span>
      </div>
      <div class="zst-card__top">
        <span class="zst-av zst-av--lg">
          <?php if (photo_url($u['photo']) !== ''): ?><img src="<?= e(photo_url($u['photo'])) ?>" alt="Photo of <?= e($name) ?>" loading="lazy"><?php else: ?><?= e($ini($u['first_name'], $u['last_name'])) ?><?php endif; ?>
          <i class="zst-dot" aria-hidden="true"></i>
        </span>
        <div class="zst-card__who">
          <b><?= e($name ?: 'Unnamed student') ?></b>
          <a href="mailto:<?= e($u['email']) ?>" title="<?= e($u['email']) ?>"><?= e($u['email']) ?></a>
        </div>
      </div>
      <dl class="zst-facts">
        <div><dt><i class="fa-solid fa-location-dot"></i> Country</dt><dd><?= e($u['country'] ?: '—') ?></dd></div>
        <div><dt><i class="fa-solid fa-cake-candles"></i> Born</dt><dd><?= e(format_date($u['dob'])) ?></dd></div>
        <div><dt><i class="fa-regular fa-clock"></i> Last seen</dt><dd><?= e(time_ago($u['last_activity'])) ?></dd></div>
        <div><dt><i class="fa-regular fa-calendar-plus"></i> Joined</dt><dd><?= e(format_date($u['created_at'] ?? null)) ?></dd></div>
      </dl>
      <div class="zst-actions">
        <a class="zst-act" href="Admin_send_massages.php" title="Send a message"><i class="fa-solid fa-paper-plane"></i> Message</a>
        <a class="zst-act" href="manage-student-access.php?id=<?= (int) $u['id'] ?>" title="Password and email"><i class="fa-solid fa-key"></i> Access</a>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<div class="zd-card" data-zst-none hidden><?= za_empty('fa-solid fa-filter', 'No students match', 'Try another filter or clear the search.') ?></div>

<!-- Table view (sort, page, export) -->
<div class="za-card zst-table" data-table data-page-size="10" data-zst-table hidden>
  <?= za_table_tools('zebra-students', 'Search name, email or country…') ?>
  <div class="za-table-wrap">
    <table class="za-table">
      <thead>
        <tr>
          <th data-sort="text">Student</th>
          <th data-sort="text">Country</th>
          <th data-sort="date">Date of birth</th>
          <th data-sort="date">Last seen</th>
          <th class="r">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): $uName = trim($u['first_name'] . ' ' . $u['last_name']); ?>
        <tr>
          <td><div class="za-who"><?= za_avatar($u['photo'], $uName) ?><div style="min-width:0"><div class="cell-main"><?= e($uName) ?></div><div class="cell-sub"><?= e($u['email']) ?></div></div></div></td>
          <td><?= e($u['country']) ?></td>
          <td data-value="<?= e((string) $u['dob']) ?>"><?= e(format_date($u['dob'])) ?></td>
          <td class="cell-sub" data-value="<?= e((string) $u['last_activity']) ?>"><?= e(time_ago($u['last_activity'])) ?></td>
          <td class="r"><?= $u['is_online'] ? za_badge('Online', 'green', true) : za_badge('Offline') ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= za_pager() ?>
</div>

<script>
(function () {
  var grid = document.querySelector('[data-zst-cards]'), table = document.querySelector('[data-zst-table]');
  var items = [].slice.call(grid.querySelectorAll('[data-zst-item]'));
  var none = document.querySelector('[data-zst-none]'), count = document.querySelector('[data-zst-count]');
  var country = document.querySelector('[data-zst-country]'), sortSel = document.querySelector('[data-zst-sort]');
  var search = document.querySelector('.zx-search input');
  var st = '';
  var apply = function () {
    var q = search ? search.value.toLowerCase().trim() : '', c = country.value, n = 0;
    items.forEach(function (el) {
      var ok = (!st || el.getAttribute('data-status') === st) && (!c || el.getAttribute('data-country') === c)
            && (!q || el.textContent.toLowerCase().indexOf(q) !== -1);
      el.hidden = !ok; if (ok) n++;
    });
    count.textContent = 'Showing ' + n + ' of ' + items.length + ' student' + (items.length === 1 ? '' : 's');
    none.hidden = n !== 0 || !table.hidden;
  };
  var order = function () {
    var m = sortSel.value;
    items.slice().sort(function (a, b) {
      if (m === 'name') return a.getAttribute('data-name').localeCompare(b.getAttribute('data-name'));
      if (m === 'seen') return (+b.getAttribute('data-seen')) - (+a.getAttribute('data-seen'));
      return (+b.getAttribute('data-id')) - (+a.getAttribute('data-id'));
    }).forEach(function (el) { grid.appendChild(el); });
  };
  document.querySelectorAll('[data-zst-status]').forEach(function (t, _, all) {
    t.addEventListener('click', function () {
      all.forEach(function (x) { x.classList.toggle('is-on', x === t); x.setAttribute('aria-selected', x === t ? 'true' : 'false'); });
      st = t.getAttribute('data-zst-status'); apply();
    });
  });
  document.querySelectorAll('[data-zst-view]').forEach(function (b, _, all) {
    b.addEventListener('click', function () {
      all.forEach(function (x) { x.classList.toggle('is-on', x === b); });
      var cards = b.getAttribute('data-zst-view') === 'cards';
      grid.hidden = !cards; table.hidden = cards; count.hidden = !cards; apply();
      try { localStorage.setItem('zst-view', cards ? 'cards' : 'table'); } catch (e) {}
    });
  });
  country.addEventListener('change', apply);
  sortSel.addEventListener('change', order);
  if (search) search.addEventListener('input', apply);
  try { if (localStorage.getItem('zst-view') === 'table') document.querySelector('[data-zst-view="table"]').click(); } catch (e) {}
  order(); apply();
})();
</script>
<?php endif; ?>

<?php za_shell_end(); ?>
