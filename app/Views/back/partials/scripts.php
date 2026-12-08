    <!-- ========= All Javascript files linkup ======== -->
    <script src="app/Views/back/assets/js/main.js"></script>
    <script src="app/Views/back/assets/js/validation.js"></script>
    <script src="app/Views/front/assets/js/notifications.js" defer></script>

    <?php if (!empty($extraScripts)): ?>
      <?= $extraScripts ?>
    <?php endif; ?>
  </body>
</html>
