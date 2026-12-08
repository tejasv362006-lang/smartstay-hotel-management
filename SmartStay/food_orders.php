<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/food.php';

$user = require_role(['staff', 'admin']);
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $orderId = filter_var($_POST['order_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $error = food_order_action($pdo, $orderId, post_str('action'), post_str('method'), (int) $user['id']);
    flash($error ? 'danger' : 'success', $error ?: 'Food order updated.');
    redirect('food_orders.php');
}

$orders = $pdo->query(
    'SELECT o.id, o.total_amount, o.status, o.payment_status, o.payment_method, o.created_at,
            u.name AS guest_name, r.room_number
     FROM food_orders o JOIN bookings b ON b.id=o.booking_id
     JOIN customers c ON c.id=o.customer_id JOIN users u ON u.id=c.user_id
     JOIN rooms r ON r.id=b.room_id
     ORDER BY FIELD(o.status, "pending", "preparing", "ready", "delivered", "cancelled"), o.created_at'
)->fetchAll();
$itemsByOrder = [];
if ($orders) {
    $items = $pdo->query(
        'SELECT i.order_id, i.item_name, i.quantity, i.unit_price
         FROM food_order_items i ORDER BY i.order_id DESC, i.id'
    )->fetchAll();
    foreach ($items as $item) {
        $itemsByOrder[$item['order_id']][] = $item;
    }
}

$pageTitle = 'Food orders';
require __DIR__ . '/includes/header.php';
?>
<main class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><span class="eyebrow text-gold">Hotel operations</span><h1 class="h2 mt-2 mb-0">Food orders</h1></div>
    <a class="btn btn-outline-secondary" href="<?= e(url($user['role'] === 'admin' ? 'admin/dashboard.php' : 'staff/dashboard.php')) ?>">Dashboard</a>
  </div>
  <?= flash_render() ?>
  <?php if (!$orders): ?>
    <div class="card p-5 text-center"><i class="bi bi-cup-hot display-5 text-gold"></i><h2 class="h4 mt-3">No food orders yet</h2><p class="text-muted mb-0">New room-service orders will appear here.</p></div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($orders as $order): ?>
        <div class="col-12"><article class="card p-4">
          <div class="d-flex flex-wrap justify-content-between gap-3">
            <div><h2 class="h5 mb-1">Order #<?= (int) $order['id'] ?> · Room <?= e($order['room_number']) ?></h2><div><?= e($order['guest_name']) ?> <span class="text-muted">· <?= e(date('M j, Y H:i', strtotime($order['created_at']))) ?></span></div></div>
            <div class="text-md-end"><span class="badge text-bg-secondary"><?= e(ucfirst($order['status'])) ?></span><div class="small mt-1"><?= e(ucfirst($order['payment_status'])) ?><?= $order['payment_method'] ? ' · ' . e(str_replace('_', ' ', $order['payment_method'])) : '' ?></div></div>
          </div>
          <ul class="small my-3"><?php foreach ($itemsByOrder[$order['id']] ?? [] as $item): ?><li><?= (int) $item['quantity'] ?> × <?= e($item['item_name']) ?> — <?= e(money((float) $item['unit_price'] * (int) $item['quantity'])) ?></li><?php endforeach; ?></ul>
          <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <strong>Total <?= e(money($order['total_amount'])) ?></strong>
            <div class="d-flex flex-wrap gap-2">
              <?php if ($order['status'] === 'pending'): ?>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><input type="hidden" name="action" value="prepare"><button class="btn btn-sm btn-navy">Start preparing</button></form>
                <?php if ($order['payment_status'] === 'unpaid'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><input type="hidden" name="action" value="cancel"><button class="btn btn-sm btn-outline-danger">Cancel</button></form><?php endif; ?>
              <?php elseif ($order['status'] === 'preparing'): ?>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><input type="hidden" name="action" value="ready"><button class="btn btn-sm btn-navy">Mark ready</button></form>
              <?php elseif ($order['status'] === 'ready'): ?>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><input type="hidden" name="action" value="deliver"><button class="btn btn-sm btn-navy">Mark delivered</button></form>
              <?php endif; ?>
              <?php if ($order['payment_status'] === 'unpaid' && $order['status'] !== 'cancelled'): ?>
                <form method="post" class="d-flex gap-2">
                  <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><input type="hidden" name="action" value="pay">
                  <select class="form-select form-select-sm" name="method" aria-label="Food order payment method"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank_transfer">Bank transfer</option></select>
                  <button class="btn btn-sm btn-outline-primary">Record payment</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </article></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
