<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/razorpay.php';

header('Content-Type: application/json; charset=utf-8');
function payment_json_error(string $message, int $status = 400): never
{
    http_response_code($status);
    echo json_encode(['ok' => false, 'error' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    payment_json_error('Method not allowed.', 405);
}
csrf_require();
$user = require_login();
if ($user['role'] !== 'customer' || !razorpay_is_configured()) {
    payment_json_error('Payment verification is unavailable.', 403);
}

$orderId = post_str('razorpay_order_id');
$paymentId = post_str('razorpay_payment_id');
$signature = post_str('razorpay_signature');
if (!razorpay_signature_valid($orderId, $paymentId, $signature)) {
    payment_json_error('Payment signature is invalid.');
}

$customerId = current_customer_id();
if (!$customerId) {
    payment_json_error('Guest profile not found.', 403);
}
$pdo = db();
$st = $pdo->prepare(
    'SELECT p.id, p.booking_id, p.amount, p.status, p.transaction_ref, b.total_amount, b.status AS booking_status
     FROM payments p JOIN bookings b ON b.id=p.booking_id
     WHERE p.customer_id=? AND b.customer_id=? AND p.transaction_ref IN (?, ?)'
);
$st->execute([$customerId, $customerId, $orderId, $paymentId]);
$payment = $st->fetch();
if (!$payment) {
    payment_json_error('Payment order was not found for this account.', 404);
}
if ($payment['status'] === 'paid' && $payment['transaction_ref'] === $paymentId) {
    echo json_encode(['ok' => true]);
    exit;
}
if ($payment['transaction_ref'] !== $orderId) {
    payment_json_error('Payment order does not match this reservation.');
}
if ($payment['status'] !== 'pending' || $payment['booking_status'] === 'cancelled') {
    payment_json_error('This reservation is no longer payable.');
}

try {
    $gatewayPayment = razorpay_get_payment($paymentId);
    $expectedPaise = (int) round((float) $payment['total_amount'] * 100);
    if (($gatewayPayment['order_id'] ?? '') !== $orderId
        || ($gatewayPayment['currency'] ?? '') !== 'INR'
        || (int) ($gatewayPayment['amount'] ?? 0) !== $expectedPaise) {
        payment_json_error('Payment amount or order does not match the reservation.');
    }
    if (($gatewayPayment['status'] ?? '') === 'authorized') {
        $gatewayPayment = razorpay_capture_payment($paymentId, $expectedPaise);
    }
    if (($gatewayPayment['status'] ?? '') !== 'captured') {
        payment_json_error('Razorpay has not captured this payment yet.');
    }

    $pdo->beginTransaction();
    $lock = $pdo->prepare('SELECT status, booking_id FROM payments WHERE id=? FOR UPDATE');
    $lock->execute([$payment['id']]);
    $locked = $lock->fetch();
    if (!$locked || $locked['status'] !== 'pending') {
        $pdo->rollBack();
        payment_json_error('This payment has already been processed.');
    }
    $pdo->prepare("UPDATE payments SET status='paid', transaction_ref=?, paid_at=NOW() WHERE id=?")
        ->execute([$paymentId, $payment['id']]);
    $pdo->prepare("UPDATE bookings SET payment_status='paid', status='confirmed' WHERE id=? AND customer_id=?")
        ->execute([$payment['booking_id'], $customerId]);
    $pdo->commit();
    echo json_encode(['ok' => true]);
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Payment verification failed: ' . $e->getMessage());
    payment_json_error($e->getMessage(), 502);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Payment database update failed: ' . $e->getMessage());
    payment_json_error('Payment was verified but could not be saved. Contact the front desk.', 500);
}
