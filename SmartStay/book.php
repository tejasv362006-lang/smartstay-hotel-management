<?php
$pageTitle = 'Book a room';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/booking.php';
require_once __DIR__ . '/includes/razorpay.php';

if (!is_logged_in()) {
    $returnParams = [
        'room' => filter_var($_GET['room'] ?? 0, FILTER_VALIDATE_INT) ?: 0,
        'guests' => filter_var($_GET['guests'] ?? 1, FILTER_VALIDATE_INT) ?: 1,
    ];
    $requestedIn = trim((string) ($_GET['check_in'] ?? ''));
    $requestedOut = trim((string) ($_GET['check_out'] ?? ''));
    if (valid_booking_dates($requestedIn, $requestedOut)) {
        $returnParams = [
            'room' => $returnParams['room'],
            'check_in' => $requestedIn,
            'check_out' => $requestedOut,
            'guests' => $returnParams['guests'],
        ];
    }
    $returnTo = 'book.php?' . http_build_query($returnParams, '', '&', PHP_QUERY_RFC3986);
    flash('warning', 'Please log in or create a guest account before booking.');
    redirect('login.php?next=' . rawurlencode($returnTo));
}
$user = require_role(['customer']);
$pdo = db();
$customerId = current_customer_id();
if (!$customerId) {
    http_response_code(403);
    exit('Your account does not have a guest profile. Contact the hotel administrator.');
}

$bookingId = filter_var($_GET['booking'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$booking = null;
$pendingPayment = null;
if ($bookingId > 0) {
    $st = $pdo->prepare(
        'SELECT b.*, r.room_number, rt.name AS room_type_name
         FROM bookings b JOIN rooms r ON r.id=b.room_id
         JOIN room_types rt ON rt.id=r.room_type_id
         WHERE b.id=? AND b.customer_id=?'
    );
    $st->execute([$bookingId, $customerId]);
    $booking = $st->fetch();
    if (!$booking) {
        http_response_code(404);
        exit('Booking not found.');
    }
    if (razorpay_is_configured()) {
        $st = $pdo->prepare("SELECT * FROM payments WHERE booking_id=? AND customer_id=? AND status='pending' ORDER BY id DESC LIMIT 1");
        $st->execute([$bookingId, $customerId]);
        $pendingPayment = $st->fetch() ?: null;
    }
}

$roomId = filter_var($_POST['room_id'] ?? $_GET['room'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$room = null;
if (!$booking && $roomId > 0) {
    $st = $pdo->prepare(
        'SELECT r.*, rt.name AS room_type_name FROM rooms r
         JOIN room_types rt ON rt.id=r.room_type_id WHERE r.id=?'
    );
    $st->execute([$roomId]);
    $room = $st->fetch() ?: null;
}

$checkIn = trim((string) ($_POST['check_in'] ?? $_GET['check_in'] ?? date('Y-m-d', strtotime('+1 day'))));
$checkOut = trim((string) ($_POST['check_out'] ?? $_GET['check_out'] ?? date('Y-m-d', strtotime('+2 days'))));
$guests = filter_var($_POST['guests'] ?? $_GET['guests'] ?? 1, FILTER_VALIDATE_INT);
$guests = $guests && $guests > 0 ? $guests : 1;
$errors = [];
$createdBooking = false;

if (!$booking && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    if (!$room) {
        $errors[] = 'Choose a valid room.';
    } elseif ($room['status'] !== 'available') {
        $errors[] = 'This room is not currently available.';
    }
    if (!valid_booking_dates($checkIn, $checkOut)) {
        $errors[] = 'Choose valid future dates. Stays can be up to 365 nights.';
    }
    if ($room && ($guests < 1 || $guests > (int) $room['capacity'])) {
        $errors[] = 'Guest count must fit this room (maximum ' . (int) $room['capacity'] . ').';
    }
    if (!$errors && !room_is_available($pdo, $roomId, $checkIn, $checkOut)) {
        $errors[] = 'This room was just booked for those dates. Please choose another room or dates.';
    }

    if (!$errors) {
        $nights = nights_between($checkIn, $checkOut);
        $total = round($nights * (float) $room['price_per_night'], 2);
        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT status FROM rooms WHERE id=? FOR UPDATE');
            $lock->execute([$roomId]);
            if ($lock->fetchColumn() !== 'available' || !room_is_available($pdo, $roomId, $checkIn, $checkOut)) {
                $pdo->rollBack();
                $errors[] = 'This room was just booked for those dates. Please choose another room or dates.';
            } else {
                $st = $pdo->prepare(
                    "INSERT INTO bookings
                     (customer_id, room_id, check_in, check_out, guests, nights, price_per_night, total_amount, payment_status, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending')"
                );
                $st->execute([$customerId, $roomId, $checkIn, $checkOut, $guests, $nights, $room['price_per_night'], $total]);
                $bookingId = (int) $pdo->lastInsertId();
                $pdo->commit();
                $createdBooking = true;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Booking create failed: ' . $e->getMessage());
            $errors[] = 'The reservation could not be saved. Please try again.';
        }
    }

    if ($createdBooking) {
        if (razorpay_is_configured()) {
            try {
                $order = razorpay_create_order($total, 'smartstay-' . $bookingId, ['booking_id' => (string) $bookingId]);
                $st = $pdo->prepare(
                    "INSERT INTO payments (booking_id, customer_id, amount, method, transaction_ref, status)
                     VALUES (?, ?, ?, 'card', ?, 'pending')"
                );
                $st->execute([$bookingId, $customerId, $total, $order['id']]);
                redirect('book.php?booking=' . $bookingId);
            } catch (RuntimeException $e) {
                $pdo->prepare("UPDATE bookings SET status='cancelled', payment_status='failed' WHERE id=? AND customer_id=?")
                    ->execute([$bookingId, $customerId]);
                $errors[] = $e->getMessage();
            } catch (PDOException $e) {
                error_log('Razorpay order save failed: ' . $e->getMessage());
                $pdo->prepare("UPDATE bookings SET status='cancelled', payment_status='failed' WHERE id=? AND customer_id=?")
                    ->execute([$bookingId, $customerId]);
                $errors[] = 'A payment order could not be saved. Please retry the reservation.';
            }
        } else {
            flash('success', 'Reservation request received. The front desk will confirm it and record payment.');
            redirect('customer/dashboard.php');
        }
    }
}

$nights = valid_booking_dates($checkIn, $checkOut) ? nights_between($checkIn, $checkOut) : 0;
$total = $room && $nights ? round($nights * (float) $room['price_per_night'], 2) : 0;
$pageTitle = 'Book a room';
require_once __DIR__ . '/includes/header.php';
?>
<main class="container py-5">
  <?php if ($booking): ?>
    <div class="row justify-content-center"><div class="col-lg-8">
      <div class="card p-4 p-md-5">
        <span class="eyebrow text-gold">Reservation #<?= (int) $booking['id'] ?></span>
        <h1 class="h2 mt-2">Your stay at SmartStay</h1>
        <p class="text-muted"><?= e($booking['room_type_name']) ?> · Room <?= e($booking['room_number']) ?> · <?= e($booking['check_in']) ?> to <?= e($booking['check_out']) ?></p>
        <div class="d-flex justify-content-between border-top pt-3"><span><?= (int) $booking['nights'] ?> night(s) × <?= e(money($booking['price_per_night'])) ?></span><strong><?= e(money($booking['total_amount'])) ?></strong></div>
        <p class="mt-3">Reservation status: <strong><?= e(ucfirst($booking['status'])) ?></strong> · Payment: <strong><?= e(ucfirst($booking['payment_status'])) ?></strong></p>
        <?php if ($pendingPayment && razorpay_is_configured()): ?>
          <div class="alert alert-info">Complete payment securely with Razorpay to confirm your reservation.</div>
          <button class="btn btn-gold btn-lg" id="pay-now" type="button">Pay <?= e(money($booking['total_amount'])) ?> with Razorpay</button>
          <input type="hidden" id="csrf-token" value="<?= e(csrf_token()) ?>">
          <div id="payment-error" class="alert alert-danger mt-3 d-none"></div>
          <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
          <script>
            document.getElementById('pay-now').addEventListener('click', function () {
              var checkout = new Razorpay({
                key: <?= json_encode(env('RAZORPAY_KEY_ID'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                order_id: <?= json_encode($pendingPayment['transaction_ref']) ?>,
                amount: <?= (int) round((float) $booking['total_amount'] * 100) ?>,
                currency: 'INR',
                name: 'SmartStay',
                description: <?= json_encode($booking['room_type_name'] . ' reservation', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                handler: function (response) {
                  var fields = new URLSearchParams({
                    csrf_token: document.getElementById('csrf-token').value,
                    razorpay_order_id: response.razorpay_order_id,
                    razorpay_payment_id: response.razorpay_payment_id,
                    razorpay_signature: response.razorpay_signature
                  });
                  fetch(<?= json_encode(url('payment_verify.php')) ?>, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: fields.toString()
                  }).then(function (res) { return res.json(); }).then(function (data) {
                    if (data.ok) {
                      window.location.href = <?= json_encode(url('customer/dashboard.php'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                      return;
                    }
                    var error = document.getElementById('payment-error');
                    error.textContent = data.error || 'Payment verification failed.';
                    error.classList.remove('d-none');
                  }).catch(function () {
                    var error = document.getElementById('payment-error');
                    error.textContent = 'Could not verify the payment. Contact the front desk before retrying.';
                    error.classList.remove('d-none');
                  });
                },
                prefill: {name: <?= json_encode($user['name'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, email: <?= json_encode($user['email'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>},
                theme: {color: '#172554'}
              });
              checkout.open();
            });
          </script>
        <?php elseif ($booking['payment_status'] === 'pending'): ?>
          <div class="alert alert-warning">Online payment is not configured. Your reservation is pending; the front desk can confirm it and record an in-person payment.</div>
        <?php endif; ?>
        <a class="btn btn-outline-secondary mt-3" href="<?= e(url('customer/dashboard.php')) ?>">View my stays</a>
      </div>
    </div></div>
  <?php elseif (!$room): ?>
    <div class="alert alert-danger">Room not found. <a href="<?= e(url('index.php#rooms')) ?>">Browse available rooms</a>.</div>
  <?php else: ?>
    <div class="row justify-content-center"><div class="col-lg-9">
      <div class="card p-4 p-md-5">
        <a class="small text-decoration-none mb-3" href="<?= e(url('index.php#rooms')) ?>"><i class="bi bi-arrow-left"></i> Back to rooms</a>
        <h1 class="h2">Reserve <?= e($room['room_type_name']) ?></h1>
        <p class="text-muted">Room <?= e($room['room_number']) ?> · Up to <?= (int) $room['capacity'] ?> guests</p>
        <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
        <?php if (!razorpay_is_configured()): ?><div class="alert alert-info">Razorpay test keys are not set. You can still request the reservation and pay at the hotel.</div><?php endif; ?>
        <form method="post" class="needs-validation" novalidate>
          <?= csrf_field() ?><input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">
          <div class="row g-3">
            <div class="col-md-4"><label class="form-label" for="check_in">Check-in</label><input class="form-control" type="date" id="check_in" name="check_in" min="<?= e(date('Y-m-d')) ?>" value="<?= e($checkIn) ?>" required></div>
            <div class="col-md-4"><label class="form-label" for="check_out">Check-out</label><input class="form-control" type="date" id="check_out" name="check_out" min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" value="<?= e($checkOut) ?>" required></div>
            <div class="col-md-4"><label class="form-label" for="guests">Guests</label><input class="form-control" type="number" id="guests" name="guests" min="1" max="<?= (int) $room['capacity'] ?>" value="<?= min($guests, (int) $room['capacity']) ?>" required></div>
          </div>
          <div class="d-flex justify-content-between border-top mt-4 pt-3"><span><?= $nights ?: '—' ?> night(s) × <?= e(money($room['price_per_night'])) ?></span><strong><?= $total ? e(money($total)) : 'Total shown after date selection' ?></strong></div>
          <button class="btn btn-gold btn-lg w-100 mt-4" type="submit">Request reservation</button>
        </form>
      </div>
    </div></div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
