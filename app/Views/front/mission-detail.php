<?php
$pageTitle = 'Mahara | Détail de la mission';
$currentPage = 'missions';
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
                <li><a href="index.php?page=missions">Missions</a></li>
                <li>Détail</li>
            </ol>
            <h1><?= htmlspecialchars($mission['titre'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p>Détails de la mission publiée sur Mahara.</p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="card">
                <h3>Description</h3>
                <p><?= nl2br(htmlspecialchars($mission['description'], ENT_QUOTES, 'UTF-8')) ?></p>

                <hr>

                <p><strong>Catégorie :</strong>
                    <?= htmlspecialchars($mission['nom_categorie'] ?? 'Non précisée', ENT_QUOTES, 'UTF-8') ?>
                </p>

                <p><strong>Ville :</strong>
                    <?= htmlspecialchars($mission['ville'] ?? 'Non précisée', ENT_QUOTES, 'UTF-8') ?>
                </p>

                <p><strong>Budget :</strong>
                    <?= htmlspecialchars((string) $mission['budget'], ENT_QUOTES, 'UTF-8') ?> TND
                </p>

                <p><strong>Délai :</strong>
                    <?= (int) $mission['delai_jours'] ?> jours
                </p>

                <p><strong>Date de publication :</strong>
                    <?= htmlspecialchars($mission['date_publication'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </p>

<?php if (($_SESSION['role'] ?? '') === 'etudiant'): ?>
    <hr>

    <h3>Postuler à cette mission</h3>

    <form action="index.php?page=postuler-mission" method="POST">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        >

        <input
            type="hidden"
            name="id_mission"
            value="<?= (int) $mission['id_mission'] ?>"
        >

        <div class="form-group">
            <label for="message">Votre message</label>
            <textarea
                name="message"
                id="message"
                class="form-control"
                rows="4"
                required
            ></textarea>
        </div>

        <div class="form-group">
            <label for="prix_propose">Votre prix proposé (TND)</label>
            <input
                type="number"
                name="prix_propose"
                id="prix_propose"
                class="form-control"
                min="0.01"
                step="0.01"
                required
            >
        </div>

        <button type="submit" class="btn btn-primary">
            Envoyer ma candidature
        </button>
    </form>
<?php endif; ?>

                <a href="index.php?page=missions" class="btn btn-outline">
                    Retour aux missions
                </a>
            </div>
        </div>
    </section>

    <?php require_once __DIR__ . '/includes/footer.php'; ?>
    <?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
