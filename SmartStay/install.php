<?php
/**
 * One-time installer: creates the first admin (and, locally, demo staff/customer)
 * with password_hash(). Refuses to run once an admin exists.
 * DELETE THIS FILE after use, especially on public hosting.
 */
$pageTitle = 'Install'; $bodyClass = 'auth';
require __DIR__ . '/includes/header.php';

$pdo = db();
try {
    $adminExists = (bool) $pdo->query("SELECT 1 FROM users WHERE role='admin' LIMIT 1")->fetchColumn();
} catch (PDOException $e) {
    error_log($e->getMessage());
    exit('Database tables not found. Import database/database.sql first.');
}

$errors = []; $done = false;
if (!$adminExists && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $name  = post_str('name') ?: 'Hotel Admin';
    $email = strtolower(post_str('email'));
    $pass  = (string) ($_POST['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $ins = $pdo->prepare('INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,?)');
            $ins->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), 'admin']);
            if (APP_ENV === 'local' && isset($_POST['demo'])) {
                $ins->execute(['Demo Staff', 'staff@smartstay.test', password_hash('Staff@123', PASSWORD_DEFAULT), 'staff']);
                $sid = (int) $pdo->lastInsertId();
                $pdo->prepare('INSERT INTO staff (user_id, position, phone, hired_on) VALUES (?,?,?,CURDATE())')
                    ->execute([$sid, 'Front Desk', '9000000001']);
                $ins->execute(['Demo Guest', 'guest@smartstay.test', password_hash('Guest@123', PASSWORD_DEFAULT), 'customer']);
                $cid = (int) $pdo->lastInsertId();
                $pdo->prepare('INSERT INTO customers (user_id, phone, address) VALUES (?,?,?)')
                    ->execute([$cid, '9000000002', 'Bengaluru']);
            }
            $pdo->commit();
            $done = true;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
            $errors[] = 'Installation failed (email may already be in use).';
        }
    }
}
?>
<div class="auth-wrap"><div class="card auth-card">
  <h3 class="mb-3">SmartStay installer</h3>
  <?php if ($adminExists && !$done): ?>
    <div class="alert alert-warning">An admin already exists. Delete <code>install.php</code> from the server.</div>
    <a class="btn btn-navy" href="<?= e(url('login.php')) ?>">Go to login</a>
  <?php elseif ($done): ?>
    <div class="alert alert-success">Admin created<?= (APP_ENV === 'local' && isset($_POST['demo'])) ? ' with demo staff and guest' : '' ?>. <strong>Now delete install.php.</strong></div>
    <a class="btn btn-gold" href="<?= e(url('login.php')) ?>">Go to login</a>
  <?php else: ?>
    <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post"><?= csrf_field() ?>
      <div class="mb-3"><label class="form-label">Admin name</label><input class="form-control" name="name" value="<?= old('name','Hotel Admin') ?>"></div>
      <div class="mb-3"><label class="form-label">Admin email</label><input type="email" class="form-control" name="email" value="<?= old('email') ?>" required></div>
      <div class="mb-3"><label class="form-label">Admin password (min 8)</label><input type="password" class="form-control" name="password" minlength="8" required></div>
      <?php if (APP_ENV === 'local'): ?>
      <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="demo" id="demo" checked>
        <label class="form-check-label" for="demo">Also create demo staff and guest (local only)</label></div>
      <?php endif; ?>
      <button class="btn btn-gold w-100">Create admin</button>
    </form>
  <?php endif; ?>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
