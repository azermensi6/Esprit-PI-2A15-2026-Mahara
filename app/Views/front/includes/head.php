    <meta charset="utf-8">
    <title><?= htmlspecialchars($pageTitle ?? 'Mahara') ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Mahara, la plateforme freelance des étudiants tunisiens.">

    <!-- Favicon -->
    <link href="app/Views/front/assets/img/favicon.png" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@700;800&family=Nunito:wght@500;600;700;800&display=swap" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="app/Views/front/assets/css/style.css?v=<?= @filemtime(__DIR__.'/../assets/css/style.css') ?>" rel="stylesheet">
    <!-- Métiers avancés : cloche, messagerie, forum, badges, cartes… -->
    <link href="app/Views/front/assets/css/metiers.css?v=<?= @filemtime(__DIR__.'/../assets/css/metiers.css') ?>" rel="stylesheet">

    <!-- Commun au site et au back office : confirmations, messages, photo de profil, badge « Nouveau » -->
    <link href="app/Views/front/assets/css/commun.css?v=<?= @filemtime(__DIR__.'/../assets/css/commun.css') ?>" rel="stylesheet">

    <!-- Cookies et confidentialité -->
    <link href="app/Views/front/assets/css/cookies.css?v=<?= @filemtime(__DIR__.'/../assets/css/cookies.css') ?>" rel="stylesheet">

    <!-- Mode sombre (toutes les pages du front office) -->
    <link href="app/Views/front/assets/css/theme-sombre.css?v=<?= @filemtime(__DIR__.'/../assets/css/theme-sombre.css') ?>" rel="stylesheet">
    <script src="app/Views/front/assets/js/theme-sombre.js"></script>
    <!-- Fenêtre de réglages par-dessus la page -->
    <link href="app/Views/front/assets/css/reglages-fenetre.css" rel="stylesheet">
    <script src="app/Views/front/assets/js/reglages-fenetre.js" defer></script>

    <!-- Mahara Pass (démo) : chapeau de la barre et passeport -->
    <link href="app/Views/front/assets/css/mahara-pass.css?v=<?= @filemtime(__DIR__.'/../assets/css/mahara-pass.css') ?>" rel="stylesheet">

    <!-- Paramètres d'affichage (thème, taille du texte, accessibilité, devise) appliqués AVANT l'affichage de la page -->
    <link href="app/Views/front/assets/css/parametres.css?v=<?= @filemtime(__DIR__.'/../assets/css/parametres.css') ?>" rel="stylesheet">
    <script src="app/Views/front/assets/js/parametres.js"></script>
