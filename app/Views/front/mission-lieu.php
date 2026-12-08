<?php
/**
 * Vue : lieu d'une mission sur Google Maps (métier avancé).
 * Reçoit : $mission, $point (lat, lng, exact), $cle
 */
$pageTitle   = 'Mahara | Lieu de la mission';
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

    <!-- ========== Contenu spécifique de la page : début ========== -->
    <section class="page-header">
        <div class="container">
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li><a href="index.php?page=missions">Missions</a></li><li>Lieu</li></ol>
            <h1>📍 <?= e($mission['titre']) ?></h1>
            <p><?= e($mission['categorie'] ?? '') ?><?= $mission['ville'] ? ' · ' . e($mission['ville']) : '' ?></p>
        </div>
    </section>

    <section class="section">
        <div class="container" style="max-width:960px">
            <div class="card">
<?php $titreCarte = $mission['titre']; $adresseCarte = $point['exact'] ? $mission['adresse'] : null; require __DIR__ . '/includes/carte-mission.php'; ?>
                <div class="form-actions" style="margin-top:18px">
<?php $role = currentUser()['role'] ?? ''; $retour = $role === 'client' ? 'mes-missions' : ($role === 'etudiant' && $point['exact'] ? 'mes-candidatures' : 'missions'); ?>
                    <a href="index.php?page=<?= $retour ?>" class="btn btn-outline">← Retour</a>
<?php if ($mission['statut'] === 'ouverte' && (currentUser()['role'] ?? '') === 'etudiant'): ?>
                    <a href="index.php?page=postuler&amp;id_mission=<?= (int) $mission['id_mission'] ?>" class="btn btn-primary">Postuler</a>
<?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
    <script src="app/Views/front/assets/js/carte-google.js"></script>
</body>

</html>
