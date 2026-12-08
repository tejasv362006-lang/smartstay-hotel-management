<?php
declare(strict_types=1);

function booking_action(PDO $pdo, int $bookingId, int $actorId, string $action, string $method = '', float $amount = 0): ?string
{
    $methods = ['cash', 'upi', 'card', 'bank_transfer'];
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare(
            'SELECT b.*, r.status AS room_status FROM bookings b
             JOIN rooms r ON r.id=b.room_id WHERE b.id=? FOR UPDATE'
        );
        $st->execute([$bookingId]);
        $booking = $st->fetch();
        if (!$booking) {
            $pdo->rollBack();
            return 'Reservation not found.';
        }

        if ($action === 'confirm') {
            if ($booking['status'] !== 'pending') {
                $pdo->rollBack();
                return 'Only pending reservations can be confirmed.';
            }
            $pdo->prepare("UPDATE bookings SET status='confirmed' WHERE id=?")->execute([$bookingId]);
        } elseif ($action === 'cancel') {
            if (!in_array($booking['status'], ['pending', 'confirmed'], true) || $booking['payment_status'] === 'paid') {
                $pdo->rollBack();
                return 'This reservation cannot be cancelled here. Paid bookings require a refund.';
            }
            $st = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE booking_id=? AND status='pending'");
            $st->execute([$bookingId]);
            if ((int) $st->fetchColumn() > 0) {
                $pdo->rollBack();
                return 'An online payment is still pending. Complete or resolve it before cancelling.';
            }
            $pdo->prepare("UPDATE bookings SET status='cancelled' WHERE id=?")->execute([$bookingId]);
        } elseif ($action === 'checkin') {
            if ($booking['status'] !== 'confirmed' || $booking['check_in'] > date('Y-m-d')) {
                $pdo->rollBack();
                return 'Only confirmed reservations due today or earlier can check in.';
            }
            if ($booking['room_status'] !== 'available') {
                $pdo->rollBack();
                return 'The room is not available for check-in.';
            }
            $pdo->prepare("UPDATE bookings SET status='checked_in' WHERE id=?")->execute([$bookingId]);
            $pdo->prepare('INSERT INTO checkins (booking_id, checked_in_at, handled_by) VALUES (?, NOW(), ?)')
                ->execute([$bookingId, $actorId]);
            $pdo->prepare("UPDATE rooms SET status='occupied' WHERE id=?")->execute([$booking['room_id']]);
        } elseif ($action === 'checkout') {
            if ($booking['status'] !== 'checked_in') {
                $pdo->rollBack();
                return 'Only checked-in guests can check out.';
            }
            $st = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE booking_id=? AND status='paid'");
            $st->execute([$bookingId]);
            $paid = (float) $st->fetchColumn();
            $balance = max(0, round((float) $booking['total_amount'] - $paid, 2));
            $pdo->prepare(
                'INSERT INTO checkouts (booking_id, checked_out_at, final_amount, balance_due, handled_by)
                 VALUES (?, NOW(), ?, ?, ?)'
            )->execute([$bookingId, $booking['total_amount'], $balance, $actorId]);
            $pdo->prepare("UPDATE bookings SET status='checked_out' WHERE id=?")->execute([$bookingId]);
            $pdo->prepare("UPDATE rooms SET status='available' WHERE id=? AND status='occupied'")->execute([$booking['room_id']]);
        } elseif ($action === 'payment') {
            if (!in_array($method, $methods, true)) {
                $pdo->rollBack();
                return 'Choose a supported payment method.';
            }
            if ($booking['status'] === 'cancelled') {
                $pdo->rollBack();
                return 'Payments cannot be added to cancelled reservations.';
            }
            $st = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE booking_id=? AND status='pending'");
            $st->execute([$bookingId]);
            if ((int) $st->fetchColumn() > 0) {
                $pdo->rollBack();
                return 'An online payment is still pending. Complete or resolve it before recording another payment.';
            }
            $amount = round($amount, 2);
            if ($amount <= 0) {
                $pdo->rollBack();
                return 'Enter a payment amount greater than zero.';
            }
            $st = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE booking_id=? AND status='paid'");
            $st->execute([$bookingId]);
            $paid = (float) $st->fetchColumn();
            $remaining = round((float) $booking['total_amount'] - $paid, 2);
            if ($amount > $remaining) {
                $pdo->rollBack();
                return 'Payment cannot exceed the remaining balance of ' . money($remaining) . '.';
            }
            $pdo->prepare(
                "INSERT INTO payments (booking_id, customer_id, amount, method, status, paid_at)
                 VALUES (?, ?, ?, ?, 'paid', NOW())"
            )->execute([$bookingId, $booking['customer_id'], $amount, $method]);
            $newPaid = round($paid + $amount, 2);
            if ($newPaid >= (float) $booking['total_amount']) {
                $pdo->prepare("UPDATE bookings SET payment_status='paid' WHERE id=?")->execute([$bookingId]);
            }
            if ($booking['status'] === 'checked_out') {
                $pdo->prepare('UPDATE checkouts SET balance_due=? WHERE booking_id=?')
                    ->execute([max(0, round((float) $booking['total_amount'] - $newPaid, 2)), $bookingId]);
            }
        } else {
            $pdo->rollBack();
            return 'Unsupported reservation action.';
        }
        $pdo->commit();
        return null;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Reservation operation failed: ' . $e->getMessage());
        return 'The operation could not be completed. Check the reservation and try again.';
    }
}
