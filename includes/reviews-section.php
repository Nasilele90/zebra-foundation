<?php /* Shared section: REVIEWS. Edit here; html pages are rebuilt by tools/build-headers.php */ ?>
<!-- Reviews wall -->
<?php
// Approved student reviews (submitted in the student portal, approved by admin).
$zfReviews = [];
if (isset($conn) && $conn instanceof mysqli) {
    $sql = "SELECT t.testimonial, t.rating, t.course, u.first_name, u.last_name, u.photo, u.country
            FROM testimonials t
            JOIN users u ON u.id = t.user_id
            WHERE t.status = 'approved'
            ORDER BY t.created_at DESC
            LIMIT 12";
    // A database problem must never stop the page rendering — fall back to the sample reviews.
    try { $res = $conn->query($sql); } catch (Throwable $e) { $res = false; error_log('reviews-section: ' . $e->getMessage()); }
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $name = trim($row['first_name'] . ' ' . $row['last_name']);
            $role = trim((string)$row['course']) !== '' ? $row['course'] : 'Zebra Foundation student';
            if (trim((string)$row['country']) !== '') $role .= ', ' . $row['country'];
            $zfReviews[] = [
                'text'   => $row['testimonial'],
                'name'   => $name,
                'role'   => $role,
                'img'    => trim((string)$row['photo']) !== '' ? 'zebra/' . $row['photo'] : '',
                'rating' => max(1, min(5, (int)$row['rating'])),
            ];
        }
        $res->free();
    }
}
// Fallback until enough real reviews are approved.
if (count($zfReviews) < 3) {
    // SAMPLE student stories (stock photos in assets/images/review/avatars). Replace with real students' words as they come in.
    $zfAv = 'assets/images/review/avatars/';
    $zfReviews = array_merge($zfReviews, [
        ['text' => 'I had the grades but no idea how to apply abroad. Zebra Foundation guided me through every form and I graduated with my master\'s this year.',
         'name' => 'Rahul M.', 'role' => 'MSc Graduate, India', 'img' => $zfAv . 'student-01.jpg', 'rating' => 5],
        ['text' => 'They found a scholarship I did not even know existed and helped me write my personal statement. It covered my full tuition.',
         'name' => 'Daniel K.', 'role' => 'Scholarship Recipient', 'img' => $zfAv . 'student-02.jpg', 'rating' => 5],
        ['text' => 'My visa interview scared me most. The mock interviews with the Zebra team made me confident, and I got my visa on the first try.',
         'name' => 'Samuel O.', 'role' => 'Undergraduate Student', 'img' => $zfAv . 'student-03.jpg', 'rating' => 5],
        ['text' => 'From choosing a university to booking my flight, I never felt alone. Today I am a proud graduate with a degree I once thought impossible.',
         'name' => 'Emmanuel A.', 'role' => 'Business Graduate', 'img' => $zfAv . 'student-04.jpg', 'rating' => 5],
        ['text' => 'Three universities said yes after Zebra Foundation helped me prepare my documents. Choosing between offers was a happy problem.',
         'name' => 'Arif H.', 'role' => 'Engineering Student', 'img' => $zfAv . 'student-05.jpg', 'rating' => 5],
        ['text' => 'As the first in my family to go to university, I needed someone to explain everything. Zebra Foundation did that patiently, step by step.',
         'name' => 'Grace N.', 'role' => 'First-Generation Student', 'img' => $zfAv . 'student-06.jpg', 'rating' => 5],
        ['text' => 'The scholarship and the support after I arrived made all the difference. I finished my degree on time and with honours.',
         'name' => 'John M.', 'role' => 'Scholarship Graduate', 'img' => $zfAv . 'student-07.jpg', 'rating' => 5],
        ['text' => 'I received my admission letter within two months of starting with Zebra Foundation. They answered every message, even late at night.',
         'name' => 'Amelia R.', 'role' => 'International Student', 'img' => $zfAv . 'student-08.jpg', 'rating' => 5],
        ['text' => 'Moving to a new country felt overwhelming, but the pre-departure guidance on housing and culture made settling in easy.',
         'name' => 'Fatima Z.', 'role' => 'Graduate Student', 'img' => $zfAv . 'student-09.jpg', 'rating' => 5],
        ['text' => 'Zebra Foundation helped me compare programmes and costs honestly. I picked the right course and graduated without debt.',
         'name' => 'Imran S.', 'role' => 'Master\'s Graduate', 'img' => $zfAv . 'student-10.jpg', 'rating' => 5],
        ['text' => 'I studied in China with a full scholarship that Zebra Foundation helped me win. That one opportunity changed my whole family\'s future.',
         'name' => 'Peter C.', 'role' => 'Graduate, China', 'img' => $zfAv . 'student-11.jpg', 'rating' => 5],
    ]);
}

function zf_initials($name) {
    $parts = preg_split('/\s+/', trim($name));
    $ini = '';
    foreach (array_slice($parts, 0, 2) as $p) $ini .= mb_strtoupper(mb_substr($p, 0, 1));
    return $ini;
}

function zf_e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function zf_review_card($r) {
    $e = 'zf_e';
    $stars = '';
    for ($i = 1; $i <= 5; $i++) $stars .= '<i class="fas fa-star' . ($i > $r['rating'] ? ' is-off' : '') . '"></i>';
    $img = $r['img'] !== ''
        ? '<img src="' . $e($r['img']) . '" alt="Photo of ' . $e($r['name']) . '" width="40" height="40" loading="lazy" onerror="this.remove()">'
        : '';
    return '<figure class="zf-review">'
         . '<div class="zf-review__stars" aria-label="' . (int)$r['rating'] . ' out of 5 stars">' . $stars . '</div>'
         . '<blockquote class="zf-review__text">' . $e($r['text']) . '</blockquote>'
         . '<figcaption class="zf-review__author">'
         . '<span class="zf-review__avatar">' . $e(zf_initials($r['name'])) . $img . '</span>'
         . '<span><cite class="zf-review__name">' . $e($r['name']) . '</cite>'
         . '<span class="zf-review__role">' . $e($r['role']) . '</span></span>'
         . '</figcaption></figure>';
}

// Three columns, each starting at a different review, scrolling at different speeds.
$zfCols = [['speed' => '30s', 'md' => false], ['speed' => '38s', 'md' => true], ['speed' => '26s', 'md' => true]];
$zfCount = count($zfReviews);
?>
<section id="testimonials" class="zf-reviews" aria-labelledby="zf-reviews-title">
    <div class="container">
        <div class="zf-svc__head" data-aos="fade-up">
            <h2 id="zf-reviews-title" class="zf-svc__heading">Reviews that say more</h2>
            <p class="zf-svc__sub">See how studying with Zebra Foundation turned ambition into admission letters, scholarships and new careers abroad.</p>
        </div>
    </div>

    <div class="zf-reviews__wall">
        <?php foreach ($zfCols as $ci => $col):
            // Rotate the order per column, then repeat so each half is tall enough to loop seamlessly.
            $ordered = array_merge(array_slice($zfReviews, $ci % $zfCount), array_slice($zfReviews, 0, $ci % $zfCount));
            $half = $ordered;
            while (count($half) < 6) $half = array_merge($half, $ordered);
            $groupHtml = implode('', array_map('zf_review_card', $half));
        ?>
        <div class="zf-reviews__col<?= $col['md'] ? ' zf-reviews__col--md' : '' ?>"<?= $col['md'] ? ' aria-hidden="true"' : '' ?>>
            <div class="zf-reviews__track" style="--zf-speed: <?= $col['speed'] ?>;">
                <div class="zf-reviews__group"><?= $groupHtml ?></div>
                <div class="zf-reviews__group" aria-hidden="true"><?= $groupHtml ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
