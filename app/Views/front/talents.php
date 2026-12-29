<?php
/**
 * Vue : annuaire des talents (étudiants) trié par note de confiance. Reçoit : $talents, $competences, $villes, $filtres
 */
use App\Models\Confiance;

$pageTitle   = 'Mahara | Talents';
$currentPage = 'talents';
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
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li>Talents</li></ol>
            <h1>Talents étudiants</h1>
            <p>Classés par <strong>note de confiance</strong> : avis des clients après paiement, missions réussies, carte étudiante vérifiée, absence de réclamation.</p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <form class="card inline-form" action="index.php" method="get" style="margin-bottom:20px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
                <input type="hidden" name="page" value="talents">
                <div class="form-group"><label for="t-comp">Compétence</label>
                    <select id="t-comp" name="competence" class="form-control"><option value="0">Toutes</option>
<?php foreach ($competences as $c): ?>
                        <option value="<?= (int) $c['id_competence'] ?>" <?= (int) $c['id_competence'] === $filtres['competence'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
<?php endforeach; ?>
                    </select></div>
                <div class="form-group"><label for="t-ville">Ville</label>
                    <select id="t-ville" name="ville" class="form-control"><option value="">Toutes</option>
<?php foreach ($villes as $cle => $nom): ?>
                        <option value="<?= e($cle) ?>" <?= $cle === $filtres['ville'] ? 'selected' : '' ?>><?= e($nom) ?></option>
<?php endforeach; ?>
                    </select></div>
                <button type="submit" class="btn btn-dark">Filtrer</button>
            </form>

<?php if ($talents === []): ?>
            <div class="card empty-state"><h3>Aucun étudiant ne correspond</h3><p class="text-muted">Essayez une autre compétence ou ville.</p></div>
<?php else: ?>
            <div class="grid grid-3">
<?php foreach ($talents as $t): $c = $t['confiance']; ?>
                <a class="card" href="index.php?page=profil-etudiant&amp;id=<?= (int) $t['id_utilisateur'] ?>" style="text-decoration:none;color:inherit;display:flex;flex-direction:column;gap:10px">
                    <div style="display:flex;justify-content:space-between;gap:10px;align-items:center">
                        <?= avatar((int) $t['id_utilisateur'], $t['prenom'], $t['nom']) ?>
                        <strong style="font-size:18px;flex:1"><?= e($t['prenom'] . ' ' . mb_substr($t['nom'], 0, 1) . '.') ?></strong>
                        <span class="confiance"><strong class="niveau-<?= $c['niveau'] ?>"><?= (int) $c['score'] ?></strong><small>/100</small></span>
                    </div>
                    <div><?= Confiance::etoiles($c['moyenne']) ?> <small class="text-muted"><?= (int) $c['nb_avis'] ?> avis · <?= (int) $c['reussies'] ?> mission(s)</small></div>
                    <small class="text-muted"><?= $c['verifie'] ? '✓ Étudiant vérifié · ' : '' ?><?= e($t['ville'] ?: 'Ville non précisée') ?></small>
                    <small><?= e($t['competences'] ?: 'Portfolio en construction') ?></small>
                </a>
<?php endforeach; ?>
            </div>
<?php endif; ?>
        </div>
    </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>

</html>
