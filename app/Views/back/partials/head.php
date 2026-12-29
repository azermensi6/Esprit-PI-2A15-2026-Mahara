<!DOCTYPE html>
<html lang="fr">
  <head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="shortcut icon" href="app/Views/back/assets/images/favicon.png" type="image/png" />
    <title><?= htmlspecialchars($title ?? 'Mahara Admin') ?></title>

    <!-- ========== All CSS files linkup ========= -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@700;800&family=Nunito:wght@500;600;700;800&display=swap" />
    <link rel="stylesheet" href="app/Views/back/assets/css/main.css" />
    <link rel="stylesheet" href="app/Views/back/assets/css/en-tete.css" />

    <link rel="stylesheet" href="app/Views/front/assets/css/commun.css?v=<?= @filemtime(__DIR__ . '/../../front/assets/css/commun.css') ?>" />

    <!-- Mode sombre (même choix que le front office) -->
    <link rel="stylesheet" href="app/Views/back/assets/css/theme-sombre.css" />
    <script src="app/Views/back/assets/js/theme-sombre.js"></script>

    <!-- Paramètres d'affichage : mêmes fichiers que le front office (réglages partagés) -->
    <link rel="stylesheet" href="app/Views/front/assets/css/parametres.css" />
    <script src="app/Views/front/assets/js/parametres.js"></script>
  </head>
  <body>
    <!-- ======== Preloader =========== -->
    <div id="preloader">
      <div class="spinner"></div>
    </div>
    <!-- ======== Preloader =========== -->
