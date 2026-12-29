    <!-- ========= All Javascript files linkup ======== -->
    <script src="app/Views/front/assets/js/commun.js"></script>
    <script src="app/Views/back/assets/js/main.js?v=<?= @filemtime(__DIR__.'/../assets/js/main.js') ?>"></script>
    <script src="app/Views/back/assets/js/en-tete.js"></script>
    <script src="app/Views/back/assets/js/validation.js"></script>

    <?php if (!empty($extraScripts)): ?>
      <?= $extraScripts ?>
    <?php endif; ?>
  </body>
</html>
