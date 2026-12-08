<?php
$pageTitle = 'Find your stay';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/booking.php';

$checkIn = trim((string) ($_GET['check_in'] ?? ''));
$checkOut = trim((string) ($_GET['check_out'] ?? ''));
$guests = filter_var($_GET['guests'] ?? 1, FILTER_VALIDATE_INT);
$guests = $guests && $guests > 0 && $guests <= 12 ? $guests : 1;
$datesValid = ($checkIn !== '' || $checkOut !== '') && valid_booking_dates($checkIn, $checkOut);
$rooms = room_catalog($datesValid ? $checkIn : null, $datesValid ? $checkOut : null, $guests);
$sampleImages = [
    'Single Room' => 'room-single.jpg',
    'Double Room' => 'room-double.jpg',
    'Deluxe Room' => 'room-deluxe.jpg',
    'Suite Room' => 'room-suite.jpg',
    'Family Room' => 'room-family.jpg',
];
?>
<header class="hero">
  <div class="container py-5">
    <div class="row align-items-center min-vh-50">
      <div class="col-lg-7 py-5">
        <span class="eyebrow">A better kind of stay</span>
        <h1 class="display-3 text-white mt-3">Rest easy.<br><span class="text-gold">Stay beautifully.</span></h1>
        <p class="lead text-white-50 mt-3">Thoughtful rooms, warm hospitality, and a smoother way to plan your next stay.</p>
        <a class="btn btn-gold btn-lg mt-3" href="#rooms">Explore rooms <i class="bi bi-arrow-down-right"></i></a>
      </div>
      <div class="col-lg-5">
        <div class="card search-card p-4">
          <h2 class="h4 mb-3">Find your room</h2>
          <form method="get" action="<?= e(url('index.php')) ?>#rooms">
            <div class="mb-3"><label class="form-label" for="check_in">Check-in</label>
              <input class="form-control" type="date" id="check_in" name="check_in" min="<?= e(date('Y-m-d')) ?>" value="<?= e($checkIn) ?>" required></div>
            <div class="mb-3"><label class="form-label" for="check_out">Check-out</label>
              <input class="form-control" type="date" id="check_out" name="check_out" min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" value="<?= e($checkOut) ?>" required></div>
            <div class="mb-3"><label class="form-label" for="guests">Guests</label>
              <select class="form-select" id="guests" name="guests"><?php for ($i = 1; $i <= 8; $i++): ?>
                <option value="<?= $i ?>" <?= $guests === $i ? 'selected' : '' ?>><?= $i ?> guest<?= $i === 1 ? '' : 's' ?></option>
              <?php endfor; ?></select></div>
            <button class="btn btn-navy w-100" type="submit">Search availability</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</header>
<main>
  <section class="container py-5" id="rooms">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div><span class="eyebrow text-gold">Comfort meets character</span><h2 class="mt-2 mb-0"><?= $datesValid ? 'Available for your dates' : 'Find your perfect room' ?></h2></div>
      <?php if ($datesValid): ?><p class="text-muted mb-1"><?= e(date('M j', strtotime($checkIn))) ?> – <?= e(date('M j, Y', strtotime($checkOut))) ?> · <?= $guests ?> guest<?= $guests === 1 ? '' : 's' ?></p><?php endif; ?>
    </div>
    <?php if (($checkIn !== '' || $checkOut !== '') && !$datesValid): ?>
      <div class="alert alert-warning">Choose a valid future check-in and check-out date. Stays can be up to 365 nights.</div>
    <?php endif; ?>
    <?php if (!$rooms): ?>
      <div class="card p-5 text-center"><i class="bi bi-calendar-x display-5 text-gold"></i><h3 class="h4 mt-3">No rooms match those dates</h3><p class="text-muted mb-0">Try different dates or fewer guests.</p></div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($rooms as $room): ?>
          <div class="col-md-6 col-xl-4">
            <article class="card room-card h-100">
              <?php $roomPhoto = $room['image'] ? url('uploads/' . basename($room['image'])) : asset('images/' . ($sampleImages[$room['room_type_name']] ?? 'room-double.jpg')); ?>
              <img class="room-image" src="<?= e($roomPhoto) ?>" alt="Sample <?= e($room['room_type_name']) ?> interior" loading="lazy">
              <div class="card-body d-flex flex-column p-4">
                <div class="d-flex justify-content-between gap-2"><span class="badge text-bg-light"><?= e($room['room_type_name']) ?></span><span class="text-muted small">Room <?= e($room['room_number']) ?></span></div>
                <h3 class="h4 mt-3"><?= e($room['room_type_name']) ?></h3>
                <p class="text-muted flex-grow-1"><?= e($room['description'] ?: 'A comfortable room with everything you need for a relaxing stay.') ?></p>
                <p class="small text-muted">Illustrative sample photo</p>
                <p class="small text-muted mb-3"><i class="bi bi-people"></i> Up to <?= (int) $room['capacity'] ?> guests<?= $room['facilities'] ? ' · ' . e($room['facilities']) : '' ?></p>
                <div class="d-flex justify-content-between align-items-center">
                  <div><strong class="fs-5"><?= e(money($room['price_per_night'])) ?></strong><span class="text-muted"> / night</span></div>
                  <a class="btn btn-gold" href="<?= e(url('book.php?room=' . (int) $room['id'] . ($datesValid ? '&check_in=' . rawurlencode($checkIn) . '&check_out=' . rawurlencode($checkOut) . '&guests=' . $guests : ''))) ?>">Book</a>
                </div>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
  <section class="amenities py-5">
    <div class="container"><div class="row g-4 text-center">
      <div class="col-md-4"><i class="bi bi-shield-check"></i><h3 class="h5 mt-3">A stay you can trust</h3><p class="text-muted mb-0">Clear booking details and attentive service.</p></div>
      <div class="col-md-4"><i class="bi bi-cup-hot"></i><h3 class="h5 mt-3">Thoughtful comfort</h3><p class="text-muted mb-0">Rooms designed to help you settle in.</p></div>
      <div class="col-md-4"><i class="bi bi-stars"></i><h3 class="h5 mt-3">Easy from start to finish</h3><p class="text-muted mb-0">Plan, book, and manage your stay in one place.</p></div>
    </div></div>
  </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
