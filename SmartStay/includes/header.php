<?php
/** Public/auth layout header. Set $pageTitle and optional $bodyClass before including. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
$pageTitle = $pageTitle ?? APP_NAME;
$bodyClass = $bodyClass ?? '';
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | <?= APP_NAME ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="<?= e(asset('css/style.css')) ?>" rel="stylesheet">
</head>
<body class="<?= e($bodyClass) ?>">
<?php if ($bodyClass !== 'auth'): ?>
<nav class="navbar navbar-expand-lg navbar-dark site-nav">
  <div class="container">
    <a class="navbar-brand brand" href="<?= e(url('index.php')) ?>"><i class="bi bi-building"></i> SmartStay</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <div class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
        <a class="nav-link" href="<?= e(url('index.php#rooms')) ?>">Rooms</a>
        <a class="nav-link" href="<?= e(url('food.php')) ?>">Food menu</a>
        <a class="nav-link" href="<?= e(url('help.php')) ?>">Help</a>
        <?php if ($user && $user['role'] === 'customer'): ?>
          <a class="nav-link" href="<?= e(url('customer/dashboard.php')) ?>">My stays</a>
        <?php elseif ($user && $user['role'] === 'staff'): ?>
          <a class="nav-link" href="<?= e(url('staff/dashboard.php')) ?>">Front desk</a>
          <a class="nav-link" href="<?= e(url('food_orders.php')) ?>">Food orders</a>
        <?php elseif ($user && $user['role'] === 'admin'): ?>
          <a class="nav-link" href="<?= e(url('admin/dashboard.php')) ?>">Management</a>
          <a class="nav-link" href="<?= e(url('food_orders.php')) ?>">Food orders</a>
        <?php endif; ?>
        <?php if ($user): ?>
          <form method="post" action="<?= e(url('logout.php')) ?>" class="m-0">
            <?= csrf_field() ?><button class="btn btn-sm btn-outline-light" type="submit">Log out</button>
          </form>
        <?php else: ?>
          <a class="nav-link" href="<?= e(url('login.php?portal=staff')) ?>">Staff access</a>
          <a class="nav-link" href="<?= e(url('login.php')) ?>">Guest login</a>
          <a class="btn btn-sm btn-gold" href="<?= e(url('register.php')) ?>">Create account</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
<?php endif; ?>
