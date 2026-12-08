<?php
declare(strict_types=1);

/** HTML-escape for output (XSS protection). */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_render(): string
{
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $cls = in_array($f['type'], ['success', 'danger', 'warning', 'info'], true) ? $f['type'] : 'info';
        $out .= '<div class="alert alert-' . $cls . ' alert-dismissible fade show" role="alert">'
              . e($f['message'])
              . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

function money(float|int|string $amount): string
{
    return CURRENCY . number_format((float) $amount, 2);
}

function post_str(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

/** Valid Y-m-d date check. */
function valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

/** Nights between two Y-m-d dates (0 if invalid/non-positive). */
function nights_between(string $in, string $out): int
{
    if (!valid_date($in) || !valid_date($out)) {
        return 0;
    }
    $diff = (new DateTime($in))->diff(new DateTime($out));
    return $diff->invert ? 0 : (int) $diff->days;
}

/**
 * Secure image upload. Returns stored filename or throws RuntimeException.
 * Validates size, extension, real MIME type and that it decodes as an image.
 */
function upload_image(array $file, string $prefix = 'room'): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed. Please try again.');
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('Image must be 2 MB or smaller.');
    }
    $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!isset($allowed[$ext])) {
        throw new RuntimeException('Only JPG, PNG or WEBP images are allowed.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if ($mime !== $allowed[$ext] || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('The file is not a valid image.');
    }
    $name = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        throw new RuntimeException('Could not save the uploaded image.');
    }
    return $name;
}
