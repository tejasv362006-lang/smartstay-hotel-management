<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['customer']);
$customerId = current_customer_id();
if (!$customerId) {
    http_response_code(403);
    exit('Your account does not have a guest profile. Contact the hotel administrator.');
}
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $bookingId = filter_var($_POST['booking_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $st = $pdo->prepare(
        "UPDATE bookings b SET status='cancelled'
         WHERE b.id=? AND b.customer_id=? AND b.status='pending' AND b.payment_status='pending'
           AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.booking_id=b.id AND p.status='pending')"
    );
    $st->execute([$bookingId, $customerId]);
    if ($st->rowCount()) {
        flash('success', 'Reservation request cancelled.');
    } else {
        flash('warning', 'Only unpaid pending reservations can be cancelled here.');
    }
    redirect('customer/dashboard.php');
}
$st = $pdo->prepare(
    "SELECT b.*, r.room_number, rt.name AS room_type_name,
            COALESCE(pending.has_pending, 0) AS has_pending_payment
     FROM bookings b JOIN rooms r ON r.id=b.room_id
     JOIN room_types rt ON rt.id=r.room_type_id
     LEFT JOIN (SELECT booking_id, 1 AS has_pending FROM payments WHERE status='pending' GROUP BY booking_id) pending
       ON pending.booking_id=b.id
     WHERE b.customer_id=? ORDER BY b.created_at DESC"
);
$st->execute([$customerId]);
$bookings = $st->fetchAll();
$pageTitle = 'My stays';
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><span class="eyebrow text-gold">Guest account</span><h1 class="h2 mt-2 mb-0">Welcome, <?= e($user['name']) ?></h1></div>
    <div class="d-flex gap-2"><a class="btn btn-outline-secondary" href="<?= e(url('food.php')) ?>">Food menu</a><a class="btn btn-gold" href="<?= e(url('index.php#rooms')) ?>">Book a room</a></div>
  </div>
  <?= flash_render() ?>
  <h2 class="h4 mb-3">My reservations</h2>
  <?php if (!$bookings): ?>
    <div class="card p-5 text-center"><i class="bi bi-suitcase-lg display-5 text-gold"></i><h3 class="h4 mt-3">No stays yet</h3><p class="text-muted">Browse rooms to plan your next stay.</p><a class="btn btn-navy mx-auto" href="<?= e(url('index.php#rooms')) ?>">Explore rooms</a></div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($bookings as $booking): ?>
        <div class="col-12"><article class="card p-4">
          <div class="row align-items-center g-3">
            <div class="col-md-4"><span class="badge text-bg-light"><?= e($booking['room_type_name']) ?> · Room <?= e($booking['room_number']) ?></span><h3 class="h5 mt-2 mb-1">Reservation #<?= (int) $booking['id'] ?></h3><span class="text-muted"><?= e($booking['check_in']) ?> to <?= e($booking['check_out']) ?></span></div>
            <div class="col-md-3"><strong><?= e(money($booking['total_amount'])) ?></strong><div class="small text-muted"><?= (int) $booking['nights'] ?> night(s) · <?= (int) $booking['guests'] ?> guest(s)</div></div>
            <div class="col-md-3"><span class="badge status-<?= e($booking['status']) ?>"><?= e(ucfirst(str_replace('_', ' ', $booking['status']))) ?></span><div class="small text-muted mt-1">Payment: <?= e(ucfirst($booking['payment_status'])) ?></div></div>
            <div class="col-md-2 text-md-end">
              <?php if ($booking['payment_status'] === 'pending' && !in_array($booking['status'], ['cancelled', 'checked_out'], true)): ?><a class="btn btn-sm btn-outline-primary" href="<?= e(url('book.php?booking=' . (int) $booking['id'])) ?>">View / pay</a><?php endif; ?>
              <?php if ($booking['status'] === 'pending' && $booking['payment_status'] === 'pending' && (int) $booking['has_pending_payment'] === 0): ?>
                <form method="post" class="mt-2"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Cancel this reservation request?')">Cancel</button></form>
              <?php endif; ?>
            </div>
          </div>
        </article></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
