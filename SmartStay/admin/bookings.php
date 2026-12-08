<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/operations.php';
$user = require_role(['admin']);
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $bookingId = filter_var($_POST['booking_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $action = post_str('action');
    $method = post_str('method');
    $amount = is_numeric($_POST['amount'] ?? null) ? (float) $_POST['amount'] : 0;
    $error = booking_action($pdo, $bookingId, (int) $user['id'], $action, $method, $amount);
    flash($error ? 'danger' : 'success', $error ?: 'Reservation updated.');
    redirect('admin/bookings.php');
}
$st = $pdo->query(
    'SELECT b.*, u.name AS guest_name, u.email AS guest_email, c.phone AS guest_phone,
            r.room_number, rt.name AS room_type_name,
            COALESCE(pay.paid, 0) AS paid_amount,
            COALESCE(pending.has_pending, 0) AS has_pending_payment
     FROM bookings b JOIN customers c ON c.id=b.customer_id
     JOIN users u ON u.id=c.user_id JOIN rooms r ON r.id=b.room_id
     JOIN room_types rt ON rt.id=r.room_type_id
     LEFT JOIN (SELECT booking_id, SUM(amount) AS paid FROM payments WHERE status="paid" GROUP BY booking_id) pay
       ON pay.booking_id=b.id
     LEFT JOIN (SELECT booking_id, 1 AS has_pending FROM payments WHERE status="pending" GROUP BY booking_id) pending
       ON pending.booking_id=b.id
     ORDER BY b.created_at DESC'
);
$bookings = $st->fetchAll();
$pageTitle = 'Reservations';
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-5">
  <div class="d-flex justify-content-between align-items-center gap-3 mb-4"><div><span class="eyebrow text-gold">Hotel operations</span><h1 class="h2 mt-2 mb-0">Reservations</h1></div><a class="btn btn-outline-secondary" href="<?= e(url('admin/dashboard.php')) ?>">Dashboard</a></div>
  <?= flash_render() ?>
  <?php if (!$bookings): ?><div class="card p-5 text-center"><h2 class="h4">No reservations yet</h2><p class="text-muted mb-0">Guest bookings will appear here.</p></div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($bookings as $b): $balance = max(0, round((float) $b['total_amount'] - (float) $b['paid_amount'], 2)); ?>
        <div class="col-12"><article class="card p-4">
          <div class="row g-3 align-items-start">
            <div class="col-lg-4"><span class="badge text-bg-light"><?= e($b['room_type_name']) ?> · Room <?= e($b['room_number']) ?></span><h2 class="h5 mt-2 mb-1"><?= e($b['guest_name']) ?></h2><div class="small text-muted"><?= e($b['guest_email']) ?><?= $b['guest_phone'] ? ' · ' . e($b['guest_phone']) : '' ?></div><div class="small mt-2"><?= e($b['check_in']) ?> to <?= e($b['check_out']) ?> · <?= (int) $b['guests'] ?> guest(s)</div></div>
            <div class="col-lg-2"><span class="badge status-<?= e($b['status']) ?>"><?= e(ucfirst(str_replace('_', ' ', $b['status']))) ?></span><div class="small mt-2">Total <?= e(money($b['total_amount'])) ?></div><div class="small text-muted">Due <?= e(money($balance)) ?></div></div>
            <div class="col-lg-6">
              <div class="d-flex flex-wrap gap-2">
                <?php if ($b['status'] === 'pending'): ?>
                  <form method="post"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="action" value="confirm"><button class="btn btn-sm btn-navy">Confirm</button></form>
                <?php elseif ($b['status'] === 'confirmed' && $b['check_in'] <= date('Y-m-d')): ?>
                  <form method="post"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="action" value="checkin"><button class="btn btn-sm btn-navy">Check in</button></form>
                <?php elseif ($b['status'] === 'checked_in'): ?>
                  <form method="post"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="action" value="checkout"><button class="btn btn-sm btn-navy">Check out</button></form>
                <?php endif; ?>
                <?php if (in_array($b['status'], ['pending','confirmed'], true) && $b['payment_status'] !== 'paid'): ?>
                  <form method="post"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="action" value="cancel"><button class="btn btn-sm btn-outline-danger">Cancel</button></form>
                <?php endif; ?>
              </div>
              <?php if ((int) $b['has_pending_payment'] > 0): ?><p class="small text-warning mt-2 mb-0">An online payment is pending for this reservation.</p><?php endif; ?>
              <?php if ($balance > 0 && $b['status'] !== 'cancelled' && (int) $b['has_pending_payment'] === 0): ?>
                <form method="post" class="row g-2 align-items-end mt-1">
                  <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="action" value="payment">
                  <div class="col-sm-4"><label class="form-label small" for="amount-<?= (int) $b['id'] ?>">Record payment</label><input class="form-control form-control-sm" id="amount-<?= (int) $b['id'] ?>" type="number" name="amount" min="0.01" max="<?= e(number_format($balance, 2, '.', '')) ?>" step="0.01" value="<?= e(number_format($balance, 2, '.', '')) ?>" required></div>
                  <div class="col-sm-4"><label class="form-label small" for="method-<?= (int) $b['id'] ?>">Method</label><select class="form-select form-select-sm" id="method-<?= (int) $b['id'] ?>" name="method"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank_transfer">Bank transfer</option></select></div>
                  <div class="col-sm-4"><button class="btn btn-sm btn-outline-primary">Save payment</button></div>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </article></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
