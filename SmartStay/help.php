<?php
$pageTitle = 'Help';
require __DIR__ . '/includes/header.php';
?>
<main class="container py-5">
  <div class="mb-4"><span class="eyebrow text-gold">SmartStay support</span><h1 class="h2 mt-2">How can we help?</h1><p class="text-muted">Quick links and answers for guests and hotel staff.</p></div>
  <div class="row g-3 mb-5">
    <div class="col-md-6"><article class="card h-100 p-4"><i class="bi bi-person-circle fs-3 text-gold"></i><h2 class="h5 mt-3">Guest access</h2><p class="text-muted">Sign in to manage your stays, or create an account to book a room.</p><div class="d-flex flex-wrap gap-2"><a class="btn btn-navy" href="<?= e(url('login.php')) ?>">Guest login</a><a class="btn btn-outline-secondary" href="<?= e(url('register.php')) ?>">Create account</a></div></article></div>
    <div class="col-md-6"><article class="card h-100 p-4"><i class="bi bi-person-badge fs-3 text-gold"></i><h2 class="h5 mt-3">Staff access</h2><p class="text-muted">Staff need an active account created by a hotel administrator. Ask your admin for your email and temporary password.</p><a class="btn btn-navy mt-auto align-self-start" href="<?= e(url('login.php?portal=staff')) ?>">Staff login</a></article></div>
  </div>
  <h2 class="h4 mb-3">Frequently asked questions</h2>
  <div class="accordion" id="helpQuestions">
    <div class="accordion-item">
      <h3 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#help-booking" aria-expanded="true" aria-controls="help-booking">How do I find and book a room?</button></h3>
      <div id="help-booking" class="accordion-collapse collapse show" data-bs-parent="#helpQuestions"><div class="accordion-body">Search available rooms by check-in date, check-out date and guest count. Choose a room, sign in or create a guest account, then follow the booking steps.</div></div>
    </div>
    <div class="accordion-item">
      <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help-food" aria-expanded="false" aria-controls="help-food">Who can order room service?</button></h3>
      <div id="help-food" class="accordion-collapse collapse" data-bs-parent="#helpQuestions"><div class="accordion-body">Guests can browse the <a href="<?= e(url('food.php')) ?>">food menu</a>. Ordering is enabled only for guest accounts with an active checked-in stay. Hotel staff can browse the menu but cannot place a guest order; sign out of the staff/admin account and use a checked-in guest account.</div></div>
    </div>
    <div class="accordion-item">
      <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help-payment" aria-expanded="false" aria-controls="help-payment">How do I pay for food orders?</button></h3>
      <div id="help-payment" class="accordion-collapse collapse" data-bs-parent="#helpQuestions"><div class="accordion-body">Pay separately with hotel staff by cash, UPI, card or bank transfer. Staff record the payment on the food order; it is not added to the room bill.</div></div>
    </div>
    <div class="accordion-item">
      <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help-staff" aria-expanded="false" aria-controls="help-staff">How does a staff member get access?</button></h3>
      <div id="help-staff" class="accordion-collapse collapse" data-bs-parent="#helpQuestions"><div class="accordion-body">A hotel administrator creates or enables the staff account in Management → Staff. Staff sign in using that email and temporary password on the <a href="<?= e(url('login.php?portal=staff')) ?>">staff login page</a>. Disabled accounts cannot sign in.</div></div>
    </div>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
