<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin']);
$pdo = db();
$stats = [
    'rooms' => (int) $pdo->query("SELECT COUNT(*) FROM rooms WHERE status='available'")->fetchColumn(),
    'bookings' => (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status IN ('pending','confirmed','checked_in')")->fetchColumn(),
    'guests' => (int) $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn(),
    'staff' => (int) $pdo->query("SELECT COUNT(*) FROM staff s JOIN users u ON u.id=s.user_id WHERE u.status='active'")->fetchColumn(),
];
$st = $pdo->query(
    'SELECT b.id, b.check_in, b.check_out, b.total_amount, b.status, u.name AS guest_name,
            r.room_number, rt.name AS room_type_name
     FROM bookings b JOIN customers c ON c.id=b.customer_id
     JOIN users u ON u.id=c.user_id JOIN rooms r ON r.id=b.room_id
     JOIN room_types rt ON rt.id=r.room_type_id
     ORDER BY b.created_at DESC LIMIT 8'
);
$recent = $st->fetchAll();
$pageTitle = 'Management dashboard';
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><span class="eyebrow text-gold">Hotel operations</span><h1 class="h2 mt-2 mb-0">Welcome, <?= e($user['name']) ?></h1></div>
    <a class="btn btn-gold" href="<?= e(url('index.php')) ?>">View hotel website</a>
  </div>
  <?= flash_render() ?>
  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="card stat-card p-4"><span class="text-muted">Available rooms</span><strong><?= $stats['rooms'] ?></strong></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card p-4"><span class="text-muted">Active reservations</span><strong><?= $stats['bookings'] ?></strong></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card p-4"><span class="text-muted">Guests</span><strong><?= $stats['guests'] ?></strong></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card p-4"><span class="text-muted">Active staff</span><strong><?= $stats['staff'] ?></strong></div></div>
  </div>
  <div class="row g-3 mb-5">
    <div class="col-md-4"><a class="card action-card p-4 h-100" href="<?= e(url('admin/rooms.php')) ?>"><i class="bi bi-door-open"></i><h2 class="h5 mt-3">Rooms</h2><p class="text-muted mb-0">Add, edit, and update room availability.</p></a></div>
    <div class="col-md-4"><a class="card action-card p-4 h-100" href="<?= e(url('admin/bookings.php')) ?>"><i class="bi bi-calendar-check"></i><h2 class="h5 mt-3">Reservations</h2><p class="text-muted mb-0">Confirm stays, record payments, and manage check-in/out.</p></a></div>
    <div class="col-md-4"><a class="card action-card p-4 h-100" href="<?= e(url('admin/staff.php')) ?>"><i class="bi bi-people"></i><h2 class="h5 mt-3">Staff</h2><p class="text-muted mb-0">Create front-desk accounts and manage access.</p></a></div>
  </div>
  <h2 class="h4 mb-3">Recent reservations</h2>
  <?php if (!$recent): ?><div class="card p-4 text-muted">Reservations will appear here when guests book a stay.</div>
  <?php else: ?>
    <div class="table-responsive card"><table class="table align-middle mb-0">
      <thead><tr><th>Guest</th><th>Room</th><th>Dates</th><th>Total</th><th>Status</th></tr></thead>
      <tbody><?php foreach ($recent as $row): ?><tr>
        <td><?= e($row['guest_name']) ?></td><td><?= e($row['room_type_name']) ?> · <?= e($row['room_number']) ?></td>
        <td><?= e($row['check_in']) ?> – <?= e($row['check_out']) ?></td><td><?= e(money($row['total_amount'])) ?></td>
        <td><span class="badge status-<?= e($row['status']) ?>"><?= e(ucfirst(str_replace('_', ' ', $row['status']))) ?></span></td>
      </tr><?php endforeach; ?></tbody>
    </table></div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
