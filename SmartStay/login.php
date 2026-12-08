<?php
$pageTitle = 'Login'; $bodyClass = 'auth';
require __DIR__ . '/includes/header.php';

if (is_logged_in()) { redirect(role_home($user['role'])); }

$staffPortal = ($_POST['portal'] ?? $_GET['portal'] ?? '') === 'staff';
$next = trim((string) ($_POST['next'] ?? $_GET['next'] ?? ''));
if (!preg_match('/^book\.php\?room=\d+(?:&check_in=\d{4}-\d{2}-\d{2}&check_out=\d{4}-\d{2}-\d{2})?&guests=\d+$/', $next)) {
    $next = '';
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $email = strtolower(post_str('email'));
    $pass  = (string) ($_POST['password'] ?? '');
    $attempts = $_SESSION['login_attempts'] ?? ['n' => 0, 'since' => time()];
    if (time() - $attempts['since'] > 600) { $attempts = ['n' => 0, 'since' => time()]; }

    if ($attempts['n'] >= 5) {
        $errors[] = 'Too many failed attempts. Please wait 10 minutes and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
        $errors[] = 'Enter a valid email and password.';
    } else {
        $st = db()->prepare('SELECT id, name, email, password_hash, role, status FROM users WHERE email = ?');
        $st->execute([$email]);
        $row = $st->fetch();
        // Always run a hash check to keep timing similar whether or not the user exists
        $hash = $row['password_hash'] ?? password_hash('dummy', PASSWORD_DEFAULT);
        if ($row && password_verify($pass, $hash) && $row['status'] === 'active') {
            if ($staffPortal && $row['role'] !== 'staff') {
                $errors[] = 'This sign-in is for staff accounts. Contact an administrator if you need access.';
            } else {
                if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
                    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                        ->execute([password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
                }
                login_user($row);
                redirect($row['role'] === 'customer' && $next !== '' ? $next : role_home($row['role']));
            }
        } else {
            $attempts['n']++;
            $_SESSION['login_attempts'] = $attempts;
            $errors[] = 'Incorrect email or password.';
        }
    }
}
?>
<div class="auth-wrap">
  <div class="card auth-card">
    <div class="text-center mb-4">
      <div class="brand"><i class="bi bi-building"></i> SmartStay</div>
      <p class="text-muted mb-0"><?= $staffPortal ? 'Staff front-desk access' : 'Sign in to your account' ?></p>
    </div>
    <?= flash_render() ?>
    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <?php if ($staffPortal): ?><input type="hidden" name="portal" value="staff"><?php endif; ?>
      <?php if ($next !== ''): ?><input type="hidden" name="next" value="<?= e($next) ?>"><?php endif; ?>
      <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input type="email" class="form-control" id="email" name="email" value="<?= old('email') ?>" required autofocus>
        <div class="invalid-feedback">Please enter a valid email.</div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="password">Password</label>
        <div class="input-group">
          <input type="password" class="form-control" id="password" name="password" required>
          <span class="input-group-text pw-toggle" data-toggle-password="#password"><i class="bi bi-eye"></i></span>
          <div class="invalid-feedback">Password is required.</div>
        </div>
      </div>
      <button class="btn btn-gold w-100 py-2" type="submit">Log in</button>
    </form>
    <?php if ($staffPortal): ?>
      <p class="text-center text-muted mt-3 mb-0">Staff accounts are created by a hotel administrator. <a href="<?= e(url('login.php')) ?>">Guest login</a> · <a href="<?= e(url('help.php')) ?>">Help</a></p>
    <?php else: ?>
      <p class="text-center mt-3 mb-0">New guest? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
      <p class="text-center mt-2 mb-0"><a href="<?= e(url('login.php?portal=staff')) ?>">Staff login</a> · <a href="<?= e(url('help.php')) ?>">Help</a></p>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
