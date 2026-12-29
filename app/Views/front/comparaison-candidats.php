<?php
/**
 * Vue : comparaison automatique des candidats d'une mission (P4).
 * Reçoit : $mission (première candidature : titre, budget…), $classement (ComparaisonCandidats::comparer),
 *          $poids, $criteres, $erreurPoids, $csrfToken
 */
use App\Models\ComparaisonCandidats;

$pageTitle   = 'Mahara | Comparer les candidats';
$currentPage = 'candidatures-recues';
$labelsStatut = App\Models\Candidature::STATUTS;
$meilleur = $classement[0] ?? null;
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
            <li><a href="index.php?page=candidatures-recues">Candidatures reçues</a></li>
            <li>Comparer</li>
        </ol>
        <h1>Comparer les candidats</h1>
        <p>Mission « <?= e($mission['mission']) ?> » · budget <?= prix($mission['budget'], 2) ?> · <?= count($classement) ?> candidat(s).
           Le score vous aide à choisir : la décision reste la vôtre.</p>
    </div>
</section>

<section class="section">
    <div class="container stack">

<?php if ($meilleur && count($classement) > 1): ?>
        <div class="alert alert-info" role="status">
            🏆 <strong><?= e($meilleur['prenom_etudiant'] . ' ' . $meilleur['nom_etudiant']) ?></strong> obtient le meilleur score
            (<?= e(number_format($meilleur['total'], 1, ',', '')) ?>/100), surtout grâce à : <?= e(mb_strtolower(ComparaisonCandidats::pointFort($meilleur))) ?>.
        </div>
<?php endif; ?>

        <!-- Critères pondérés : le client choisit l'importance de chaque critère -->
        <form id="form-poids" class="card" method="get" action="index.php" novalidate>
            <input type="hidden" name="page" value="comparer-candidats">
            <input type="hidden" name="id_mission" value="<?= (int) $mission['id_mission'] ?>">
            <h3 style="margin-bottom:6px">Importance des critères</h3>
            <p class="form-help" style="margin-bottom:14px">Score = moyenne des notes (0 à 100) pondérée par ces poids. Mettez 0 pour ignorer un critère.</p>
<?php if ($erreurPoids): ?>
            <p role="alert" style="background:#fdecec;color:#a61b1b;padding:10px;border-radius:10px"><?= e($erreurPoids) ?></p>
<?php endif; ?>
            <div style="display:flex;gap:14px;flex-wrap:wrap;align-items:flex-end">
<?php foreach ($criteres as $cle => [$libelle, , $explication]): ?>
                <div class="form-group" style="min-width:160px">
                    <label for="poids-<?= e($cle) ?>" title="<?= e($explication) ?>"><?= e($libelle) ?></label>
                    <input id="poids-<?= e($cle) ?>" name="poids_<?= e($cle) ?>" class="form-control" inputmode="numeric" maxlength="3"
                           value="<?= (int) $poids[$cle] ?>" style="max-width:110px">
                </div>
<?php endforeach; ?>
                <button type="submit" class="btn btn-primary btn-sm">Recalculer</button>
                <a href="index.php?page=comparer-candidats&amp;id_mission=<?= (int) $mission['id_mission'] ?>&amp;reinitialiser=1" class="btn btn-outline btn-sm">Poids par défaut</a>
            </div>
            <small class="form-erreur" data-erreur="poids" role="alert"></small>
        </form>

        <!-- Tableau comparatif -->
        <div class="card table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Rang</th>
                        <th>Candidat</th>
<?php foreach ($criteres as $cle => [$libelle]): ?>
                        <th title="<?= e($criteres[$cle][2]) ?>"><?= e($libelle) ?><br><small class="text-muted">poids <?= (int) $poids[$cle] ?></small></th>
<?php endforeach; ?>
                        <th>Score global</th>
                        <th>Décision</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($classement as $c): ?>
                    <tr<?= $c['rang'] === 1 && count($classement) > 1 ? ' style="background:#fff6ee"' : '' ?>>
                        <td><strong><?= $c['rang'] === 1 && count($classement) > 1 ? '🏆 1' : (int) $c['rang'] ?></strong></td>
                        <td>
                            <a href="index.php?page=profil-etudiant&amp;id=<?= (int) $c['id_etudiant'] ?>"><strong><?= e($c['prenom_etudiant'] . ' ' . $c['nom_etudiant']) ?></strong></a>
                            <br><small class="text-muted"><?= e($labelsStatut[$c['statut']] ?? $c['statut']) ?> · <?= e(dateFr($c['date_candidature'])) ?><?= $c['ville_etudiant'] ? ' · 📍 ' . e($c['ville_etudiant']) : '' ?></small>
                        </td>
<?php foreach (array_keys($criteres) as $cle): ?>
                        <td title="<?= e($c['raisons'][$cle]) ?>">
                            <span class="score-match"><span class="jauge"><i style="width:<?= (int) $c['notes'][$cle] ?>%"></i></span><?= (int) $c['notes'][$cle] ?></span>
                            <br><small class="text-muted"><?= e(mb_strimwidth($c['raisons'][$cle], 0, 70, '…')) ?></small>
                        </td>
<?php endforeach; ?>
                        <td><strong style="font-size:20px"><?= e(number_format($c['total'], 1, ',', '')) ?></strong><small>/100</small></td>
                        <td>
<?php if ($c['statut'] === 'en_attente'): ?>
                            <form method="post" action="index.php?page=candidatures-recues">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                                <input type="hidden" name="id_candidature" value="<?= (int) $c['id_candidature'] ?>">
                                <input type="hidden" name="statut" value="acceptee">
                                <button type="submit" name="changer_statut" class="btn btn-primary btn-sm"
                                        data-confirm="Accepter la candidature de <?= e($c['prenom_etudiant']) ?> ?">Accepter</button>
                            </form>
<?php else: ?>
                            <span class="text-muted"><?= e($labelsStatut[$c['statut']] ?? $c['statut']) ?></span>
<?php endif; ?>
                            <a href="index.php?page=conversation&amp;id=<?= (int) $c['id_candidature'] ?>" class="btn btn-outline btn-sm" style="margin-top:6px">💬</a>
                        </td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p class="form-help">Survolez une note pour voir son explication complète. Les candidatures refusées ne sont pas comparées.
            <a href="index.php?page=candidatures-recues">← Retour aux candidatures reçues</a></p>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
