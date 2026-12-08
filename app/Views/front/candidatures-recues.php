<?php
$pageTitle   = 'Mahara | Candidatures reçues';
$currentPage = 'candidatures-recues';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <!-- ========== Contenu spécifique de la page : début ========== -->

    <!-- Header Start -->
    <section class="page-header">
        <div class="container">
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li><a href="index.php?page=mes-missions">Mes missions</a></li><li>Candidatures reçues</li></ol>
            <h1>Candidatures reçues</h1>
            <p>Mission : Créer la page Facebook d'une pâtisserie · budget 120 TND</p>
        </div>
    </section>
    <!-- Header End -->


    <!-- List Start -->
<section class="section">
    <div class="container" style="max-width:920px">

        <div class="result-bar">
            <span>
                <?= count($candidatures) ?> candidature(s) reçue(s)
            </span>
        </div>

        <div class="stack">

            <?php if (empty($candidatures)): ?>

                <div class="card">
                    <p>Aucune candidature reçue pour le moment.</p>
                </div>

            <?php else: ?>

                <?php foreach ($candidatures as $candidature): ?>

                    <?php
                    $initiales = strtoupper(
                        substr($candidature['prenom'], 0, 1) .
                        substr($candidature['nom'], 0, 1)
                    );

                    $statuts = [
                        'en_attente' => 'En attente',
                        'acceptee' => 'Acceptée',
                        'refusee' => 'Refusée',
                        'livree' => 'Livrée'
                    ];

                    $statut = $candidature['statut_candidature'];
                    ?>

                    <article class="card candidate-card">

                        <span class="avatar">
                            <?= htmlspecialchars($initiales, ENT_QUOTES, 'UTF-8') ?>
                        </span>

                        <div class="candidate-body">

                            <div class="top">
                                <h3>
                                    <?= htmlspecialchars(
                                        $candidature['prenom'] . ' ' . $candidature['nom'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </h3>

                                <span class="badge">
                                    <?= htmlspecialchars(
                                        $statuts[$statut] ?? $statut,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </span>
                            </div>

                            <p>
                                <strong>Mission :</strong>
                                <?= htmlspecialchars($candidature['titre_mission'], ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <p class="text-muted">
                                « <?= nl2br(htmlspecialchars(
                                    $candidature['message'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                )) ?> »
                            </p>

                            <div class="meta">
                                <span>
                                    Prix proposé :
                                    <strong>
                                        <?= number_format((float) $candidature['prix_propose'], 2) ?> TND
                                    </strong>
                                </span>

                                <span>
                                    <?= htmlspecialchars(
                                        $candidature['date_candidature'] ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </span>
                            </div>
                            <?php if ($statut === 'en_attente'): ?>
                                <?php endif; ?>

<div class="candidate-actions">
<?php if ($candidature['statut_candidature'] === 'acceptee'): ?>
    <?php $progression = (int) ($candidature['progression'] ?? 0); ?>

    <div class="mt-3">
        <label>Progression : <?= $progression ?>%</label>

        <div class="progress mb-3">
            <div class="progress-bar"
                 role="progressbar"
                 style="width: <?= $progression ?>%;"
                 aria-valuenow="<?= $progression ?>"
                 aria-valuemin="0"
                 aria-valuemax="100">
            </div>
        </div>

        <form action="index.php?page=suivre-mission" method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <input type="hidden" name="id_mission"
                   value="<?= (int) $candidature['id_mission'] ?>">

            <label>Mettre à jour la progression</label>
            <input type="number" name="progression"
                   min="0" max="100"
                   value="<?= $progression ?>"
                   required>

            <button type="submit" class="btn btn-primary">
                Mettre à jour
            </button>
        </form>
    </div>
<?php endif; ?>

    <form action="index.php?page=accepter-candidature" method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <input type="hidden" name="id_candidature"
               value="<?= (int) $candidature['id_candidature'] ?>">

        <button type="submit" class="btn btn-primary">
            Accepter et payer
        </button>
    </form>

    <form action="index.php?page=refuser-candidature" method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <input type="hidden" name="id_candidature"
               value="<?= (int) $candidature['id_candidature'] ?>">

        <button type="submit" class="btn btn-outline-danger">
            Refuser
        </button>
    </form>

</div>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>
    </div>
</section>
<!-- List End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>

</html>
