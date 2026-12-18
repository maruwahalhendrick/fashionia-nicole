</main>
<footer class="store-footer">
  <p class="store-footer-links">
    <a href="index.php"><?= e(t('catalog.all_products')) ?></a>
    <span aria-hidden="true">·</span>
    <a href="track_order.php"><?= e(t('nav.track_order')) ?></a>
  </p>
  <p><?= e(t('footer.copyright', [':year' => date('Y')])) ?></p>
</footer>
<script src="assets/js/vendor/qrcode.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
