<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin']);
$pdo = db();
$errors = [];
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = post_str('action');
    $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    if ($action === 'delete') {
        try {
            $st = $pdo->prepare('DELETE FROM rooms WHERE id=?');
            $st->execute([$id]);
            flash($st->rowCount() ? 'success' : 'warning', $st->rowCount() ? 'Room deleted.' : 'Room not found.');
        } catch (PDOException $e) {
            error_log('Room delete failed: ' . $e->getMessage());
            flash('warning', 'This room has reservation history and cannot be deleted. Set it to maintenance instead.');
        }
        redirect('admin/rooms.php');
    }

    $number = post_str('room_number');
    $typeId = filter_var($_POST['room_type_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $price = filter_var($_POST['price_per_night'] ?? null, FILTER_VALIDATE_FLOAT);
    $capacity = filter_var($_POST['capacity'] ?? null, FILTER_VALIDATE_INT);
    $description = post_str('description');
    $facilities = post_str('facilities');
    $status = post_str('status');
    if ($number === '' || strlen($number) > 10) $errors[] = 'Room number is required and must be 10 characters or fewer.';
    if ($typeId < 1) $errors[] = 'Choose a room type.';
    if ($price === false || $price <= 0 || $price > 10000000) $errors[] = 'Enter a valid nightly price.';
    if ($capacity === false || $capacity < 1 || $capacity > 255) $errors[] = 'Capacity must be between 1 and 255.';
    if (!in_array($status, ['available','occupied','maintenance'], true)) $errors[] = 'Choose a valid room status.';
    if (strlen($description) > 5000 || strlen($facilities) > 255) $errors[] = 'Description or facilities text is too long.';
    if (!$errors) {
        try {
            if ($action === 'save' && $id > 0) {
                $st = $pdo->prepare('UPDATE rooms SET room_number=?, room_type_id=?, price_per_night=?, capacity=?, description=?, facilities=?, status=? WHERE id=?');
                $st->execute([$number, $typeId, $price, $capacity, $description, $facilities ?: null, $status, $id]);
                flash('success', 'Room updated.');
            } elseif ($action === 'save') {
                $st = $pdo->prepare('INSERT INTO rooms (room_number, room_type_id, price_per_night, capacity, description, facilities, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $st->execute([$number, $typeId, $price, $capacity, $description, $facilities ?: null, $status]);
                flash('success', 'Room created.');
            }
            redirect('admin/rooms.php');
        } catch (PDOException $e) {
            error_log('Room save failed: ' . $e->getMessage());
            $errors[] = 'Could not save room. Check that the room number is unique and the room type exists.';
        }
    }
    $editing = ['id' => $id, 'room_number' => $number, 'room_type_id' => $typeId, 'price_per_night' => $price, 'capacity' => $capacity, 'description' => $description, 'facilities' => $facilities, 'status' => $status];
} elseif (isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT) ?: 0;
    $st = $pdo->prepare('SELECT * FROM rooms WHERE id=?');
    $st->execute([$editId]);
    $editing = $st->fetch() ?: null;
}

$types = $pdo->query('SELECT id, name FROM room_types ORDER BY name')->fetchAll();
$rooms = $pdo->query('SELECT r.*, rt.name AS room_type_name FROM rooms r JOIN room_types rt ON rt.id=r.room_type_id ORDER BY r.room_number')->fetchAll();
$pageTitle = 'Manage rooms';
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4"><div><span class="eyebrow text-gold">Hotel operations</span><h1 class="h2 mt-2 mb-0">Manage rooms</h1></div><a class="btn btn-outline-secondary" href="<?= e(url('admin/dashboard.php')) ?>">Dashboard</a></div>
  <?= flash_render() ?>
  <div class="row g-4">
    <div class="col-lg-5"><div class="card p-4">
      <h2 class="h4"><?= $editing ? 'Edit room' : 'Add a room' ?></h2>
      <?php foreach ($errors as $error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endforeach; ?>
      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
        <div class="mb-3"><label class="form-label" for="room_number">Room number</label><input class="form-control" id="room_number" name="room_number" maxlength="10" value="<?= e($editing['room_number'] ?? '') ?>" required></div>
        <div class="row g-3">
          <div class="col-md-7"><label class="form-label" for="room_type_id">Room type</label><select class="form-select" id="room_type_id" name="room_type_id" required><option value="">Select type</option><?php foreach ($types as $type): ?><option value="<?= (int) $type['id'] ?>" <?= (int) ($editing['room_type_id'] ?? 0) === (int) $type['id'] ? 'selected' : '' ?>><?= e($type['name']) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-5"><label class="form-label" for="capacity">Capacity</label><input class="form-control" id="capacity" type="number" min="1" max="255" name="capacity" value="<?= e((string) ($editing['capacity'] ?? 2)) ?>" required></div>
        </div>
        <div class="row g-3 mt-0">
          <div class="col-md-6"><label class="form-label" for="price_per_night">Price per night (₹)</label><input class="form-control" id="price_per_night" type="number" min="1" step="0.01" name="price_per_night" value="<?= e((string) ($editing['price_per_night'] ?? '')) ?>" required></div>
          <div class="col-md-6"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><?php foreach (['available','occupied','maintenance'] as $s): ?><option value="<?= e($s) ?>" <?= ($editing['status'] ?? 'available') === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="mt-3"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3" maxlength="5000"><?= e($editing['description'] ?? '') ?></textarea></div>
        <div class="mt-3"><label class="form-label" for="facilities">Facilities (comma separated)</label><input class="form-control" id="facilities" name="facilities" maxlength="255" value="<?= e($editing['facilities'] ?? '') ?>"></div>
        <div class="d-flex gap-2 mt-4"><button class="btn btn-gold"><?= $editing ? 'Save changes' : 'Add room' ?></button><?php if ($editing): ?><a class="btn btn-outline-secondary" href="<?= e(url('admin/rooms.php')) ?>">Cancel</a><?php endif; ?></div>
      </form>
    </div></div>
    <div class="col-lg-7"><div class="card p-4">
      <h2 class="h4 mb-3">Room inventory</h2>
      <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Room</th><th>Type</th><th>Rate</th><th>Status</th><th></th></tr></thead><tbody>
      <?php foreach ($rooms as $r): ?><tr>
        <td><?= e($r['room_number']) ?></td><td><?= e($r['room_type_name']) ?></td><td><?= e(money($r['price_per_night'])) ?></td><td><?= e(ucfirst($r['status'])) ?></td>
        <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/rooms.php?edit=' . (int) $r['id'])) ?>">Edit</a>
          <form method="post" class="d-inline" onsubmit="return confirm('Delete this room? Rooms with booking history cannot be deleted.');"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td>
      </tr><?php endforeach; ?>
      </tbody></table></div>
    </div></div>
  </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
