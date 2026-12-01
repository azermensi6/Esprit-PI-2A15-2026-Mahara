
<?php
if (!isset($missions)) {
    $missions = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des missions - Mahara</title>
    <link rel="stylesheet" href="/mahara/assets/css/style.css">
</head>

<body>

    <h1>Les missions disponibles</h1>

    <form method="GET" action="">
        <input
            type="text"
            name="recherche"
            placeholder="Rechercher une mission..."
        >
        <button type="submit">Rechercher</button>
    </form>

    <div class="missions-container">

        <?php if (empty($missions)): ?>

            <p>Aucune mission disponible pour le moment.</p>

        <?php else: ?>

            <?php foreach ($missions as $mission): ?>

                <div class="mission-card">

                    <h2>
                        <?= htmlspecialchars($mission['titre']) ?>
                    </h2>

                    <p>
                        <?= htmlspecialchars($mission['description']) ?>
                    </p>

                    <p>
                        Budget :
                        <?= htmlspecialchars($mission['budget']) ?>
                    </p>

                    <p>
                        Ville :
                        <?= htmlspecialchars($mission['ville']) ?>
                    </p>

                    <p>
                        Délai :
                        <?= htmlspecialchars($mission['delai_jours']) ?> jours
                    </p>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</body>
</html>
