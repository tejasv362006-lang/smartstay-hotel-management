<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/food.php';

$user = current_user();
$customerId = $user && $user['role'] === 'customer' ? current_customer_id() : null;
$pdo = db();
$menu = food_menu();
$errors = [];
$quantities = is_array($_POST['items'] ?? null) ? $_POST['items'] : [];
$activeBookings = [];

if ($customerId) {
    $st = $pdo->prepare(
        "SELECT b.id, r.room_number
         FROM bookings b JOIN rooms r ON r.id=b.room_id
         WHERE b.customer_id=? AND b.status='checked_in'
         ORDER BY b.check_in DESC"
    );
    $st->execute([$customerId]);
    $activeBookings = $st->fetchAll();
}
$canOrder = $customerId !== null && !empty($activeBookings);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    if (!$customerId) {
        $errors[] = 'Sign in with a guest account to place a room-service order.';
    }
    $bookingId = filter_var($_POST['booking_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $selected = [];
    $itemCount = 0;
    foreach ($quantities as $key => $rawQuantity) {
        if (!isset($menu[$key])) {
            $errors[] = 'The menu selection was invalid.';
            continue;
        }
        $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);
        if ($quantity === false || $quantity < 0 || $quantity > 10) {
            $errors[] = 'Choose a quantity between 0 and 10 for each item.';
            continue;
        }
        if ($quantity > 0) {
            $selected[$key] = $quantity;
            $itemCount += $quantity;
        }
    }
    if ($itemCount < 1) {
        $errors[] = 'Choose at least one menu item.';
    } elseif ($itemCount > 30) {
        $errors[] = 'An order can contain up to 30 items.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare(
                "SELECT id FROM bookings
                 WHERE id=? AND customer_id=? AND status='checked_in' FOR UPDATE"
            );
            $st->execute([$bookingId, $customerId]);
            if (!$st->fetchColumn()) {
                $pdo->rollBack();
                $errors[] = 'Room-service orders are available only during an active checked-in stay.';
            } else {
                $total = 0;
                foreach ($selected as $key => $quantity) {
                    $total += $menu[$key]['price'] * $quantity;
                }
                $st = $pdo->prepare(
                    "INSERT INTO food_orders (booking_id, customer_id, total_amount) VALUES (?, ?, ?)"
                );
                $st->execute([$bookingId, $customerId, $total]);
                $orderId = (int) $pdo->lastInsertId();
                $insertItem = $pdo->prepare(
                    'INSERT INTO food_order_items (order_id, item_name, quantity, unit_price) VALUES (?, ?, ?, ?)'
                );
                foreach ($selected as $key => $quantity) {
                    $insertItem->execute([$orderId, $menu[$key]['name'], $quantity, $menu[$key]['price']]);
                }
                $pdo->commit();
                flash('success', 'Your room-service order has been sent to the front desk.');
                redirect('food.php?booking=' . $bookingId);
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Food order creation failed: ' . $e->getMessage());
            $errors[] = 'Your order could not be placed. Please try again.';
        }
    }
}

$requestedBookingId = filter_var($_GET['booking'] ?? $_POST['booking_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$selectedBookingId = 0;
foreach ($activeBookings as $booking) {
    if ((int) $booking['id'] === $requestedBookingId) {
        $selectedBookingId = (int) $booking['id'];
        break;
    }
}
if (!$selectedBookingId && $activeBookings) {
    $selectedBookingId = (int) $activeBookings[0]['id'];
}

$orders = [];
$orderItems = [];
if ($customerId) {
    $st = $pdo->prepare(
        'SELECT o.id, o.total_amount, o.status, o.payment_status, o.payment_method, o.created_at, r.room_number
         FROM food_orders o JOIN bookings b ON b.id=o.booking_id JOIN rooms r ON r.id=b.room_id
         WHERE o.customer_id=? ORDER BY o.created_at DESC LIMIT 20'
    );
    $st->execute([$customerId]);
    $orders = $st->fetchAll();
    $st = $pdo->prepare(
        'SELECT i.order_id, i.item_name, i.quantity, i.unit_price
         FROM food_order_items i JOIN food_orders o ON o.id=i.order_id
         WHERE o.customer_id=? ORDER BY i.id'
    );
    $st->execute([$customerId]);
    foreach ($st->fetchAll() as $item) {
        $orderItems[$item['order_id']][] = $item;
    }
}

$categories = [];
foreach ($menu as $key => $item) {
    $categories[$item['category']][$key] = $item;
}
$pageTitle = 'Room service menu';
require __DIR__ . '/includes/header.php';
?>
<main class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div><span class="eyebrow text-gold">Dining at SmartStay</span><h1 class="h2 mt-2 mb-0">Room service menu</h1></div>
    <?php if ($user && $user['role'] === 'customer'): ?><a class="btn btn-outline-secondary" href="<?= e(url('customer/dashboard.php')) ?>">My stays</a><?php endif; ?>
  </div>
  <?= flash_render() ?>
  <p class="text-muted mb-4">A curated hotel menu featuring Indian favourites, Continental dishes, Asian flavours and classic desserts. Prices are in <?= e(CURRENCY) ?>.</p>
  <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>

  <?php if (!$user): ?>
    <div class="alert alert-info">Room-service ordering is available to checked-in guests. <a href="<?= e(url('login.php')) ?>">Sign in to your guest account</a>.</div>
  <?php elseif ($user['role'] !== 'customer'): ?>
    <div class="alert alert-info">You are signed in to hotel operations. To place an order, log out and sign in with a guest account that has an active checked-in stay.</div>
  <?php elseif (!$customerId): ?>
    <div class="alert alert-warning">This guest login has no guest profile. Please contact the hotel administrator.</div>
  <?php elseif (!$activeBookings): ?>
    <div class="alert alert-info">No checked-in stay was found for your account. You can browse the menu; room-service ordering becomes available after front desk check-in. <a href="<?= e(url('customer/dashboard.php')) ?>">View my stays</a>.</div>
  <?php endif; ?>

  <?php if ($canOrder): ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="card p-3 mb-4">
      <label class="form-label mb-1" for="booking_id">Deliver to</label>
      <select class="form-select" name="booking_id" id="booking_id" required>
        <?php foreach ($activeBookings as $booking): ?>
          <option value="<?= (int) $booking['id'] ?>" <?= $selectedBookingId === (int) $booking['id'] ? 'selected' : '' ?>>Room <?= e($booking['room_number']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  <?php endif; ?>

  <?php foreach ($categories as $category => $items): ?>
    <section class="mb-5">
      <h2 class="h4 mb-3"><?= e($category) ?></h2>
      <div class="row g-3">
        <?php foreach ($items as $key => $item): ?>
          <div class="col-md-6 col-xl-4">
            <article class="card h-100 p-3">
              <div class="d-flex justify-content-between gap-2"><h3 class="h6 mb-1"><?= e($item['name']) ?></h3><span class="badge text-bg-light"><?= e($item['type']) ?></span></div>
              <p class="small text-muted flex-grow-1 mt-2 mb-2"><?= e($item['description']) ?></p>
              <div class="d-flex justify-content-between align-items-center">
                <strong><?= e(money($item['price'])) ?></strong>
                <label class="small d-flex align-items-center gap-2" for="item-<?= e($key) ?>">Qty
                  <input class="form-control form-control-sm" style="width: 76px" type="number" id="item-<?= e($key) ?>" name="items[<?= e($key) ?>]" min="0" max="10" value="<?= e((string) ($quantities[$key] ?? 0)) ?>" <?= $canOrder ? '' : 'disabled' ?>>
                </label>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>

  <?php if ($canOrder): ?>
    <div class="card p-4 mb-5">
      <p class="mb-3">Payment is collected separately by hotel staff and is not added to your room bill.</p>
      <button class="btn btn-gold" type="submit">Place room-service order</button>
    </div>
  </form>
  <?php else: ?>
    <div class="card p-4 mb-5">
      <p class="mb-3">Select quantities and place an order after signing in as a guest with an active checked-in stay.</p>
      <button class="btn btn-gold" type="button" disabled>Place room-service order</button>
    </div>
  <?php endif; ?>

  <?php if ($orders): ?>
    <section class="mt-5">
      <h2 class="h4 mb-3">Your food orders</h2>
      <div class="row g-3">
        <?php foreach ($orders as $order): ?>
          <div class="col-12"><article class="card p-4">
            <div class="d-flex flex-wrap justify-content-between gap-3">
              <div><h3 class="h6 mb-1">Order #<?= (int) $order['id'] ?> · Room <?= e($order['room_number']) ?></h3><span class="small text-muted"><?= e(date('M j, Y H:i', strtotime($order['created_at']))) ?></span></div>
              <div class="text-md-end"><span class="badge text-bg-secondary"><?= e(ucfirst($order['status'])) ?></span><div class="small mt-1"><?= e(ucfirst($order['payment_status'])) ?><?= $order['payment_method'] ? ' · ' . e(str_replace('_', ' ', $order['payment_method'])) : '' ?></div></div>
            </div>
            <ul class="small my-3"><?php foreach ($orderItems[$order['id']] ?? [] as $item): ?><li><?= (int) $item['quantity'] ?> × <?= e($item['item_name']) ?> — <?= e(money((float) $item['unit_price'] * (int) $item['quantity'])) ?></li><?php endforeach; ?></ul>
            <strong>Total <?= e(money($order['total_amount'])) ?></strong>
          </article></div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
