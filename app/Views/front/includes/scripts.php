    <!-- JavaScript Libraries -->
    <!-- (ajoutez ici les bibliothèques de lib/ si besoin) -->

    <!-- Template Javascript -->
    <script src="app/Views/front/assets/js/commun.js"></script>
    <script src="app/Views/front/assets/js/main.js?v=<?= @filemtime(__DIR__.'/../assets/js/main.js') ?>"></script>
    <script src="app/Views/front/assets/js/validation.js"></script>
    <!-- Métiers avancés : captcha, confirmations, copier -->
    <script src="app/Views/front/assets/js/metiers.js"></script>
    <!-- Mahara Pass (démo) -->
    <script src="app/Views/front/assets/js/mahara-pass.js?v=<?= @filemtime(__DIR__.'/../assets/js/mahara-pass.js') ?>"></script>
<?php if (isLoggedIn()): ?>
    <!-- Notifications en temps réel (cloche de la navbar) -->
    <script src="app/Views/front/assets/js/notifications.js"></script>
<?php endif; ?>
<?php require __DIR__ . '/cookies.php'; ?>
<?php require __DIR__ . '/assistant.php'; ?>
