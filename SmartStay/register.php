<?php
$pageTitle = 'Register'; $bodyClass = 'auth';
require __DIR__ . '/includes/header.php';

if (is_logged_in()) { redirect(role_home($user['role'])); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $name    = post_str('name');
    $email   = strtolower(post_str('email'));
    $phone   = post_str('phone');
    $address = post_str('address');
    $pass    = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Name must be 2–100 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors[] = 'Enter a valid email address.';
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) $errors[] = 'Enter a valid phone number.';
    if (mb_strlen($address) > 255) $errors[] = 'Address is too long.';
    if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) $errors[] = 'Password must be at least 8 characters with letters and numbers.';
    if ($pass !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $pdo = db();
        $st = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetchColumn()) {
            $errors[] = 'An account with this email already exists.';
        } else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,"customer")')
                    ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
                $uid = (int) $pdo->lastInsertId();
                $pdo->prepare('INSERT INTO customers (user_id, phone, address) VALUES (?,?,?)')
                    ->execute([$uid, $phone, $address !== '' ? $address : null]);
                $pdo->commit();
                flash('success', 'Account created! Please log in.');
                redirect('login.php');
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Register failed: ' . $e->getMessage());
                $errors[] = 'Could not create your account. Please try again.';
            }
        }
    }
}
?>
<div class="auth-wrap">
  <div class="card auth-card" style="max-width:520px">
    <div class="text-center mb-4">
      <div class="brand"><i class="bi bi-building"></i> SmartStay</div>
      <p class="text-muted mb-0">Create your guest account</p>
    </div>
    <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="name">Full name</label>
        <input class="form-control" id="name" name="name" value="<?= old('name') ?>" minlength="2" maxlength="100" required></div>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label" for="email">Email</label>
          <input type="email" class="form-control" id="email" name="email" value="<?= old('email') ?>" required></div>
        <div class="col-md-6"><label class="form-label" for="phone">Phone</label>
          <input class="form-control" id="phone" name="phone" value="<?= old('phone') ?>" pattern="[0-9+\-\s]{7,20}" required></div>
      </div>
      <div class="mb-3"><label class="form-label" for="address">Address <span class="text-muted">(optional)</span></label>
        <input class="form-control" id="address" name="address" value="<?= old('address') ?>" maxlength="255"></div>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label" for="password">Password</label>
          <div class="input-group"><input type="password" class="form-control" id="password" name="password" minlength="8" required>
          <span class="input-group-text pw-toggle" data-toggle-password="#password"><i class="bi bi-eye"></i></span></div></div>
        <div class="col-md-6"><label class="form-label" for="confirm_password">Confirm</label>
          <div class="input-group"><input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" required>
          <span class="input-group-text pw-toggle" data-toggle-password="#confirm_password"><i class="bi bi-eye"></i></span></div></div>
      </div>
      <button class="btn btn-gold w-100 py-2" type="submit">Create account</button>
    </form>
    <p class="text-center mt-3 mb-0">Already registered? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
