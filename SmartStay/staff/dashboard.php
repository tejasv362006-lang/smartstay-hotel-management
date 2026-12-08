<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/operations.php';
$user = require_role(['staff']);
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $bookingId = filter_var($_POST['booking_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $action = post_str('action');
    $method = post_str('method');
    $amount = is_numeric($_POST['amount'] ?? null) ? (float) $_POST['amount'] : 0;
    $error = booking_action($pdo, $bookingId, (int) $user['id'], $action, $method, $amount);
    flash($error ? 'danger' : 'success', $error ?: 'Reservation updated.');
    redirect('staff/dashboard.php');
}
$st = $pdo->query(
    "SELECT b.*, u.name AS guest_name, u.email AS guest_email, c.phone AS guest_phone,
            r.room_number, rt.name AS room_type_name,
            COALESCE(pay.paid, 0) AS paid_amount,
            COALESCE(pending.has_pending, 0) AS has_pending_payment
     FROM bookings b JOIN customers c ON c.id=b.customer_id
     JOIN users u ON u.id=c.user_id JOIN rooms r ON r.id=b.room_id
     JOIN room_types rt ON rt.id=r.room_type_id
     LEFT JOIN (SELECT booking_id, SUM(amount) AS paid FROM payments WHERE status='paid' GROUP BY booking_id) pay
       ON pay.booking_id=b.id
     LEFT JOIN (SELECT booking_id, 1 AS has_pending FROM payments WHERE status='pending' GROUP BY booking_id) pending
       ON pending.booking_id=b.id
     WHERE b.status IN ('pending','confirmed','checked_in')
     ORDER BY b.check_in, b.created_at"
);
$bookings = $st->fetchAll();
$dueSt = $pdo->query(
    "SELECT b.id, b.total_amount, u.name AS guest_name, r.room_number,
            rt.name AS room_type_name, co.balance_due
     FROM checkouts co JOIN bookings b ON b.id=co.booking_id
     JOIN customers c ON c.id=b.customer_id JOIN users u ON u.id=c.user_id
     JOIN rooms r ON r.id=b.room_id JOIN room_types rt ON rt.id=r.room_type_id
     WHERE co.balance_due > 0 ORDER BY co.checked_out_at DESC"
);
$outstanding = $dueSt->fetchAll();
$pageTitle = 'Front desk';
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-5">
  <div class="mb-4"><span class="eyebrow text-gold">Front desk</span><h1 class="h2 mt-2">Welcome, <?= e($user['name']) ?></h1></div>
  <?= flash_render() ?>
  <h2 class="h4 mb-3">Active reservations</h2>
  <?php if (!$bookings): ?><div class="card p-5 text-center"><i class="bi bi-calendar-check display-5 text-gold"></i><h3 class="h4 mt-3">No active stays</h3><p class="text-muted mb-0">New reservations will appear here.</p></div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($bookings as $b): $balance = max(0, round((float) $b['total_amount'] - (float) $b['paid_amount'], 2)); ?>
        <div class="col-12"><article class="card p-4">
          <div class="row g-3 align-items-start">
            <div class="col-lg-4"><span class="badge text-bg-light"><?= e($b['room_type_name']) ?> · Room <?= e($b['room_number']) ?></span><h3 class="h5 mt-2 mb-1"><?= e($b['guest_name']) ?></h3><div class="small text-muted"><?= e($b['guest_email']) ?><?= $b['guest_phone'] ? ' · ' . e($b['guest_phone']) : '' ?></div><div class="small mt-2"><?= e($b['check_in']) ?> to <?= e($b['check_out']) ?> · <?= (int) $b['guests'] ?> guest(s)</div></div>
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
              </div>
              <?php if ((int) $b['has_pending_payment'] > 0): ?><p class="small text-warning mt-2 mb-0">An online payment is pending. Ask the guest to complete it first.</p><?php endif; ?>
              <?php if ($balance > 0 && (int) $b['has_pending_payment'] === 0): ?>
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
  <?php if ($outstanding): ?>
    <h2 class="h4 mt-5 mb-3">Outstanding checkout balances</h2>
    <div class="row g-3">
      <?php foreach ($outstanding as $due): ?>
        <div class="col-md-6"><article class="card p-4">
          <div class="d-flex justify-content-between gap-3"><div><h3 class="h6 mb-1"><?= e($due['guest_name']) ?></h3><div class="small text-muted"><?= e($due['room_type_name']) ?> · Room <?= e($due['room_number']) ?></div></div><strong><?= e(money($due['balance_due'])) ?> due</strong></div>
          <form method="post" class="row g-2 align-items-end mt-2">
            <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $due['id'] ?>"><input type="hidden" name="action" value="payment">
            <div class="col-5"><label class="form-label small" for="due-amount-<?= (int) $due['id'] ?>">Amount</label><input class="form-control form-control-sm" id="due-amount-<?= (int) $due['id'] ?>" type="number" name="amount" min="0.01" max="<?= e(number_format((float) $due['balance_due'], 2, '.', '')) ?>" step="0.01" value="<?= e(number_format((float) $due['balance_due'], 2, '.', '')) ?>" required></div>
            <div class="col-4"><label class="form-label small" for="due-method-<?= (int) $due['id'] ?>">Method</label><select class="form-select form-select-sm" id="due-method-<?= (int) $due['id'] ?>" name="method"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank_transfer">Bank transfer</option></select></div>
            <div class="col-3"><button class="btn btn-sm btn-outline-primary">Record</button></div>
          </form>
        </article></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
