  <?php if (!isset($bodyClass) || $bodyClass !== 'auth'): ?>
  <footer class="site-footer py-4 mt-5"><div class="container d-flex flex-wrap justify-content-between gap-2"><span><strong>SmartStay</strong> · Thoughtful stays, made simple.</span><span class="text-muted">© <?= date('Y') ?> SmartStay</span></div></footer>
  <?php endif; ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?= e(asset('js/script.js')) ?>"></script>
</body>
</html>
