<?php
declare(strict_types=1);

function valid_booking_dates(string $checkIn, string $checkOut): bool
{
    return valid_date($checkIn)
        && valid_date($checkOut)
        && $checkIn >= date('Y-m-d')
        && $checkOut > $checkIn
        && nights_between($checkIn, $checkOut) <= 365;
}

function room_is_available(PDO $pdo, int $roomId, string $checkIn, string $checkOut): bool
{
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM bookings
         WHERE room_id = ?
           AND status IN ('pending', 'confirmed', 'checked_in')
           AND check_in < ? AND check_out > ?"
    );
    $st->execute([$roomId, $checkOut, $checkIn]);
    return (int) $st->fetchColumn() === 0;
}

function room_catalog(?string $checkIn = null, ?string $checkOut = null, int $guests = 1): array
{
    $pdo = db();
    $hasDates = $checkIn !== null && $checkOut !== null && valid_booking_dates($checkIn, $checkOut);
    $sql = 'SELECT r.*, rt.name AS room_type_name
            FROM rooms r JOIN room_types rt ON rt.id = r.room_type_id
            WHERE r.status = "available" AND r.capacity >= ?';
    $params = [max(1, $guests)];
    if ($hasDates) {
        $sql .= " AND NOT EXISTS (
            SELECT 1 FROM bookings b
            WHERE b.room_id = r.id
              AND b.status IN ('pending', 'confirmed', 'checked_in')
              AND b.check_in < ? AND b.check_out > ?
        )";
        $params[] = $checkOut;
        $params[] = $checkIn;
    }
    $sql .= ' ORDER BY r.price_per_night, r.room_number';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function razorpay_is_configured(): bool
{
    return (bool) (env('RAZORPAY_KEY_ID') && env('RAZORPAY_KEY_SECRET'));
}
