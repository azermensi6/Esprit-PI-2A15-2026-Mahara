<?php
$pageTitle   = 'Mahara | Mes candidatures';
$currentPage = 'mes-candidatures';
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
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li>Mes candidatures</li></ol>
            <h1>Mes candidatures</h1>
            <p>Suis l'état de tes candidatures et de tes paiements.</p>
        </div>
    </section>
    <!-- Header End -->


    <!-- Table Start -->
    <section class="section">
        <div class="container">
            <div class="grid grid-4" style="margin-bottom:28px">
                <div class="card stat-card"><span>Envoyées</span><strong>3</strong></div>
                <div class="card stat-card"><span>Acceptées</span><strong>1</strong></div>
                <div class="card stat-card"><span>Paiement bloqué</span><strong>120 TND</strong></div>
                <div class="card stat-card"><span>Déjà reçu</span><strong class="text-blue">90 TND</strong></div>
            </div>
            <div class="card table-card">
                <table class="data-table">
                    <thead><tr><th>Mission</th><th>Prix proposé</th><th>Date</th><th>Candidature</th><th>Paiement</th><th></th></tr></thead>
                    <tbody>
<?php if (!empty($candidatures)): ?>
    <?php foreach ($candidatures as $candidature): ?>
        <?php
        $statut = $candidature['statut_candidature'];
        $progression = (int) ($candidature['progression'] ?? 0);
        ?>

        <tr>
            <td>
                <strong>
                    <?= htmlspecialchars($candidature['titre'], ENT_QUOTES, 'UTF-8') ?>
                </strong>
                <small>
                    <?= htmlspecialchars(
                        ($candidature['prenom_client'] ?? '') . ' ' . ($candidature['nom_client'] ?? ''),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                    ·
                    <?= htmlspecialchars($candidature['ville'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </small>
            </td>

            <td>
                <?= number_format((float) $candidature['prix_propose'], 2) ?> TND
            </td>

            <td>
                <?= htmlspecialchars($candidature['date_candidature'], ENT_QUOTES, 'UTF-8') ?>
            </td>

            <td>
                <?= htmlspecialchars($statut, ENT_QUOTES, 'UTF-8') ?>
            </td>

            <td>—</td>

            <td>
                <?php if ($statut === 'acceptee'): ?>

    <strong>Progression : <?= $progression ?>%</strong>

    <?php
    if ($progression <= 30) {
        $couleur = 'red';
    } elseif ($progression <= 70) {
        $couleur = 'yellow';
    } else {
        $couleur = 'green';
    }
    ?>

    <!-- Barre de progression -->
    <div style="width:100%; height:18px; background:#ddd; border-radius:10px; overflow:hidden; margin:10px 0;">
        <div style="width:<?= $progression ?>%; height:100%; background:<?= $couleur ?>; border-radius:10px;"></div>
    </div>

    <!-- Formulaire de mise à jour -->
    <form action="index.php?page=suivre-mission" method="POST">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <input type="hidden" name="id_mission"
               value="<?= (int) $candidature['id_mission'] ?>">

        <input type="number" name="progression"
               min="0" max="100"
               value="<?= $progression ?>" required>

        <button type="submit" class="btn btn-primary">
            Mettre à jour
        </button>

    </form>

<?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr>
        <td colspan="6">Tu n'as pas encore envoyé de candidature.</td>
    </tr>
<?php endif; ?>
</tbody>
                </table>
            </div>
        </div>
    </section>
    <!-- Table End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>

</html>
