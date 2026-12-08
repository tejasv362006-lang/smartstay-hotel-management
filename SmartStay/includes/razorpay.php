<?php
declare(strict_types=1);

require_once __DIR__ . '/booking.php';

function razorpay_request(string $method, string $path, ?array $payload = null): array
{
    $key = env('RAZORPAY_KEY_ID');
    $secret = env('RAZORPAY_KEY_SECRET');
    if (!$key || !$secret) {
        throw new RuntimeException('Online payments are not configured. Add Razorpay test keys to .env.');
    }

    $headers = [
        'Authorization: Basic ' . base64_encode($key . ':' . $secret),
        'Accept: application/json',
    ];
    $options = [
        'method' => strtoupper($method),
        'header' => implode("\r\n", $headers),
        'timeout' => 20,
        'ignore_errors' => true,
    ];
    if ($payload !== null) {
        $options['header'] .= "\r\nContent-Type: application/json";
        $options['content'] = json_encode($payload, JSON_THROW_ON_ERROR);
    }

    $context = stream_context_create(['http' => $options]);
    $response = @file_get_contents('https://api.razorpay.com/v1/' . ltrim($path, '/'), false, $context);
    if ($response === false) {
        $error = error_get_last();
        error_log('Razorpay request failed: ' . ($error['message'] ?? 'network error'));
        throw new RuntimeException('Razorpay could not be reached. Check the network and try again.');
    }

    $status = 0;
    foreach ($http_response_header ?? [] as $header) {
        if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $match)) {
            $status = (int) $match[1];
        }
    }
    try {
        $data = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        error_log('Razorpay returned invalid JSON.');
        throw new RuntimeException('Razorpay returned an invalid response.');
    }
    if ($status < 200 || $status >= 300 || !is_array($data)) {
        error_log('Razorpay API error: ' . ($data['error']['description'] ?? 'HTTP ' . $status));
        throw new RuntimeException('Razorpay could not process the request. Check the test keys and try again.');
    }
    return $data;
}

function razorpay_create_order(float $amount, string $receipt, array $notes = []): array
{
    $paise = (int) round($amount * 100);
    if ($paise < 100) {
        throw new InvalidArgumentException('Payment amount must be at least ₹1.');
    }
    return razorpay_request('POST', 'orders', [
        'amount' => $paise,
        'currency' => 'INR',
        'receipt' => $receipt,
        'notes' => $notes,
    ]);
}

function razorpay_signature_valid(string $orderId, string $paymentId, string $signature): bool
{
    $secret = env('RAZORPAY_KEY_SECRET');
    if (!$secret || $orderId === '' || $paymentId === '' || $signature === '') {
        return false;
    }
    $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);
    return hash_equals($expected, $signature);
}

function razorpay_get_payment(string $paymentId): array
{
    return razorpay_request('GET', 'payments/' . rawurlencode($paymentId));
}

function razorpay_capture_payment(string $paymentId, int $amountPaise): array
{
    return razorpay_request('POST', 'payments/' . rawurlencode($paymentId) . '/capture', [
        'amount' => $amountPaise,
        'currency' => 'INR',
    ]);
}
