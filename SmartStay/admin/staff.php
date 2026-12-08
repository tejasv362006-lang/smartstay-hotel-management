<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';
$user = require_role(['admin']);
$pdo = db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = post_str('action');
    if ($action === 'toggle') {
        $staffId = filter_var($_POST['staff_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
        $st = $pdo->prepare(
            "UPDATE users u JOIN staff s ON s.user_id=u.id
             SET u.status=IF(u.status='active','disabled','active') WHERE s.id=?"
        );
        $st->execute([$staffId]);
        flash($st->rowCount() ? 'success' : 'warning', $st->rowCount() ? 'Staff access updated.' : 'Staff member not found.');
        redirect('admin/staff.php');
    }

    $name = post_str('name');
    $email = strtolower(post_str('email'));
    $password = (string) ($_POST['password'] ?? '');
    $position = post_str('position') ?: 'Front Desk';
    $phone = post_str('phone');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Name must be 2–100 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) $errors[] = 'Password must be at least 8 characters with letters and numbers.';
    if (mb_strlen($position) > 80 || mb_strlen($phone) > 20) $errors[] = 'Position or phone number is too long.';
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare("INSERT INTO users (name,email,password_hash,role) VALUES (?, ?, ?, 'staff')");
            $st->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $staffUserId = (int) $pdo->lastInsertId();
            $st = $pdo->prepare('INSERT INTO staff (user_id, position, phone, hired_on) VALUES (?, ?, ?, CURDATE())');
            $st->execute([$staffUserId, $position, $phone ?: null]);
            $pdo->commit();
            flash('success', 'Staff account created.');
            redirect('admin/staff.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Staff account create failed: ' . $e->getMessage());
            $errors[] = 'Could not create account. The email may already be registered.';
        }
    }
}

$staff = $pdo->query(
    'SELECT s.id, s.position, s.phone, s.hired_on, u.name, u.email, u.status
     FROM staff s JOIN users u ON u.id=s.user_id ORDER BY u.name'
)->fetchAll();
$pageTitle = 'Manage staff';
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4"><div><span class="eyebrow text-gold">Hotel operations</span><h1 class="h2 mt-2 mb-0">Manage staff</h1></div><a class="btn btn-outline-secondary" href="<?= e(url('admin/dashboard.php')) ?>">Dashboard</a></div>
  <?= flash_render() ?>
  <div class="row g-4">
    <div class="col-lg-5"><div class="card p-4">
      <h2 class="h4">Add staff member</h2>
      <?php foreach ($errors as $error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endforeach; ?>
      <form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="create">
        <div class="mb-3"><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" maxlength="100" required></div>
        <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" type="email" name="email" maxlength="150" required></div>
        <div class="mb-3"><label class="form-label" for="password">Temporary password</label><input class="form-control" id="password" type="password" name="password" minlength="8" required><div class="form-text">At least 8 characters, including letters and numbers.</div></div>
        <div class="row g-3"><div class="col-md-6"><label class="form-label" for="position">Position</label><input class="form-control" id="position" name="position" maxlength="80" value="Front Desk"></div><div class="col-md-6"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" maxlength="20"></div></div>
        <button class="btn btn-gold w-100 mt-4">Create staff account</button>
      </form>
    </div></div>
    <div class="col-lg-7"><div class="card p-4"><h2 class="h4 mb-3">Staff accounts</h2>
      <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Name</th><th>Role</th><th>Status</th><th></th></tr></thead><tbody>
      <?php foreach ($staff as $member): ?><tr>
        <td><?= e($member['name']) ?><div class="small text-muted"><?= e($member['email']) ?><?= $member['position'] ? ' · ' . e($member['position']) : '' ?></div></td>
        <td>Front desk</td><td><?= e(ucfirst($member['status'])) ?></td>
        <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="staff_id" value="<?= (int) $member['id'] ?>"><button class="btn btn-sm btn-outline-<?= $member['status'] === 'active' ? 'danger' : 'success' ?>"><?= $member['status'] === 'active' ? 'Disable' : 'Enable' ?></button></form></td>
      </tr><?php endforeach; ?>
      <?php if (!$staff): ?><tr><td colspan="4" class="text-muted">No staff accounts yet.</td></tr><?php endif; ?>
      </tbody></table></div>
    </div></div>
  </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
