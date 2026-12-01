
<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/controllers/MissionController.php';

$controller = new MissionController($pdo);

// Récupérer les missions ou effectuer une recherche
if (isset($_GET['recherche']) && !empty(trim($_GET['recherche']))) {
    $missions = $controller->search(trim($_GET['recherche']));
} else {
    $missions = $controller->index();
}

// Charger la page d'affichage
require_once __DIR__ . '/views/missions/index.php';

?>
