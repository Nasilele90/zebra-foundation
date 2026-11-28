<?php
/**
 * Admin: testimonial moderation.
 * Expects: $pending, $approved (latest 5), $approvedTotal.
 * Forms unchanged: id + approve / reject; delete via za_confirm_modal (delete_id).
 */
$ini = fn ($f, $l) => mb_strtoupper(mb_substr((string) $f, 0, 1) . mb_substr((string) $l, 0, 1));
$avatar = function (array $t) use ($ini): string {
    $url = photo_url($t['photo'] ?? '');
    return '<span class="zst-av">' . ($url !== '' ? '<img src="' . e($url) . '" alt="">' : e($ini($t['first_name'], $t['last_name']))) . '</span>';
};

za_head('Testimonials');
za_shell_start('testimonials', ['title' => 'Testimonials', 'sub' => $admin_email]);
?>
<?= za_flashes() ?>

<section class="zs-head">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Moderation</span>
    <h1>Student stories</h1>
    <p>Approve stories to publish them on the website and portal, or reject them. Nothing goes public without your approval.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Awaiting review</dt><dd class="<?= $pending ? 'is-warn' : '' ?>"><?= count($pending) ?></dd></div>
    <div><dt>Published</dt><dd class="is-good"><?= (int) $approvedTotal ?></dd></div>
  </dl>
</section>

<div class="zd-card__head ztm-title"><h2>Waiting for you <span class="zs-count">(<?= count($pending) ?>)</span></h2></div>
<?php if (!$pending): ?>
  <div class="zd-card"><?= za_empty('fa-solid fa-mug-hot', 'All caught up', 'New stories students submit will wait here for your review.') ?></div>
<?php else: ?>
  <div class="ztm-queue">
    <?php foreach ($pending as $t): $name = trim($t['first_name'] . ' ' . $t['last_name']); ?>
      <article class="ztm-card">
        <div class="ztm-card__top">
          <?= $avatar($t) ?>
          <div class="ztm-card__who"><b><?= e($name) ?></b><small><?= e($t['course'] ?: 'General') ?> · <?= e(time_ago($t['created_at'])) ?></small></div>
          <?= za_stars((int) $t['rating']) ?>
        </div>
        <blockquote class="ztm-quote"><?= nl2br(e($t['testimonial'])) ?></blockquote>
        <form method="POST" class="ztm-act">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
          <button type="submit" name="reject" value="1" class="zst-act zst-act--danger"><i class="fa-solid fa-xmark"></i> Reject</button>
          <button type="submit" name="approve" value="1" class="zs-btn"><i class="fa-solid fa-check"></i> Approve &amp; publish</button>
        </form>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="zd-card__head ztm-title"><h2>Recently published</h2><span class="zs-count">Latest 5 of <?= (int) $approvedTotal ?></span></div>
<?php if (!$approved): ?>
  <div class="zd-card"><?= za_empty('fa-solid fa-comment-dots', 'Nothing published yet', 'Approved stories appear on the portal and are listed here.') ?></div>
<?php else: ?>
  <div class="ztm-wall">
    <?php foreach ($approved as $t): $name = trim($t['first_name'] . ' ' . $t['last_name']); ?>
      <figure class="zr-story ztm-pub">
        <div class="zr-story__top"><?= za_stars((int) $t['rating']) ?>
          <button type="button" class="zst-act zst-act--danger zsl-del" data-modal-open="#delete-testimonial" data-modal-value="<?= (int) $t['id'] ?>" data-modal-label="<?= e($name) ?>" aria-label="Delete story by <?= e($name) ?>" title="Delete"><i class="fa-solid fa-trash-can"></i></button>
        </div>
        <blockquote><?= nl2br(e(mb_strimwidth($t['testimonial'], 0, 320, '…'))) ?></blockquote>
        <figcaption><?= $avatar($t) ?><span><b><?= e($name) ?></b><small>Published <?= e(time_ago($t['updated_at'])) ?></small></span></figcaption>
      </figure>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?= za_confirm_modal('delete-testimonial', 'Delete testimonial?', 'This permanently removes the published testimonial from:', 'delete_id', 'Delete testimonial') ?>

<?php za_shell_end(); ?>
