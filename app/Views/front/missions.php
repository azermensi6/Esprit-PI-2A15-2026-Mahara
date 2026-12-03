<?php
$pageTitle   = 'Mahara | Missions';
$currentPage = 'missions';

$missions = $missions ?? [];
$categories = $categories ?? [];
$keyword = $keyword ?? '';

?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<section class="page-header">
    <div class="container">
        <ol class="breadcrumb">
            <li><a href="index.php?page=accueil">Accueil</a></li>
            <li>Missions</li>
        </ol>
        <h1>Missions disponibles</h1>
        <p>Trouve une mission qui correspond à tes compétences et à ta ville.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="listing">

            <aside class="card filters">
                <h3>Filtrer</h3>

                <form method="GET" action="index.php">
                    <input type="hidden" name="page" value="mission-recherche">

                    <div class="form-group">
                        <label for="f-q">Mot-clé</label>
                        <input
                            id="f-q"
                            name="keyword"
                            type="search"
                            class="form-control"
                            placeholder="Ex. logo"
                            value="<?= e($keyword) ?>"
                        >
                    </div>

                    <div class="form-group">
                        <span style="font-weight:800;font-size:14px">Catégories disponibles</span>

                        <?php if (!empty($categories)): ?>
                            <?php foreach ($categories as $categorie): ?>
                                <label class="check">
                                    <?= e($categorie['nom']) ?>
                                </label>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>Aucune catégorie disponible.</p>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-dark btn-block">
                        Rechercher
                    </button>

                    <a href="index.php?page=missions" class="btn btn-block">
                        Réinitialiser
                    </a>
                </form>
            </aside>

            <div>
                <div class="result-bar">
                    <span>
                        <?= count($missions) ?>
                        mission(s) trouvée(s)
                    </span>
                </div>

                <div class="grid grid-2">

                    <?php if (!empty($missions)): ?>

                        <?php foreach ($missions as $mission): ?>
                            <article class="card mission-card">

                                <div class="top">
                                    <span class="badge">
                                        <?= e($mission['nom_categorie'] ?? 'Sans catégorie') ?>
                                    </span>

                                    <span class="price">
                                        <?= e(number_format((float) $mission['budget'], 2, ',', ' ')) ?> TND
                                    </span>
                                </div>

                                <h3><?= e($mission['titre']) ?></h3>

                                <p>
                                    <?= e(mb_strimwidth(
                                        (string) ($mission['description'] ?? ''),
                                        0,
                                        120,
                                        '...'
                                    )) ?>
                                </p>

                                <div class="meta">
                                    <span><?= e($mission['ville'] ?? 'Ville non précisée') ?></span>
                                    <span><?= e($mission['delai_jours']) ?> jours</span>
                                    <span><?= e($mission['statut'] ?? 'ouverte') ?></span>
                                </div>

                                <a
                                    href="index.php?page=mission-detail&id=<?= (int) $mission['id_mission'] ?>"
                                    class="btn btn-blue btn-sm"
                                    style="align-self:flex-start"
                                >
                                    Voir les détails
                                </a>

                            </article>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <p>Aucune mission disponible pour le moment.</p>

                    <?php endif; ?>

                </div>
            </div>

        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
