<?php
$pageTitle = 'Mahara | Mes candidatures';
$currentPage = 'mes-candidatures';

$candidatures = $candidatures ?? [];
$message = $message ?? null;
$historiques = $historiques ?? [];   // P4 · historique de chaque candidature
$livrables = $livrables ?? [];       // P4 · preuve de livraison

$labelsStatut = App\Models\Candidature::STATUTS;
$labelsPaiement = App\Models\Paiement::STATUTS;   // jointure candidature -> paiement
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
            <li>Mes candidatures</li>
        </ol>
        <h1>Mes candidatures</h1>
        <p>Suivez l'état de vos candidatures et de vos paiements.</p>
    </div>
</section>

<section class="section">
    <div class="container">

        <?php if ($message): ?>
            <div class="alert alert-<?= !empty($succes) ? 'success' : 'danger' ?>" role="status">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="card table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mission</th>
                        <th>Client</th>
                        <th>Prix proposé</th>
                        <th>Date</th>
                        <th>Candidature</th>
                        <th>Paiement</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>

                <?php if (empty($candidatures)): ?>
                    <tr>
                        <td colspan="7">Vous n'avez envoyé aucune candidature.</td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($candidatures as $c): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($c['mission']) ?></strong>
<?php if (!empty($c['date_limite']) && $c['statut'] === 'acceptee' && $c['statut_paiement'] !== 'rembourse'): ?>
<?php $retard = strtotime($c['date_limite']) < time(); $bientot = !$retard && strtotime($c['date_limite']) - time() < 86400; ?>
                                <!-- P4 · date limite de livraison : rappel 24 h avant, réclamation automatique après -->
                                <br><small style="<?= $retard || $bientot ? 'color:#a61b1b;font-weight:700' : '' ?>"><?= $retard ? '⚠️ Date limite dépassée : ' : ($bientot ? '⏳ Moins de 24 h : à livrer avant le ' : '⏳ À livrer avant le ') ?><?= e(dateFr($c['date_limite'], true)) ?></small>
<?php endif; ?>
<?php $historique = $historiques[(int) $c['id_candidature']] ?? []; ?>
<?php if ($historique !== []): ?>
                                <?php require __DIR__ . '/includes/historique-candidature.php'; ?>
<?php endif; ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($c['prenom_client'] . ' ' . $c['nom_client']) ?>
                            </td>

                            <td>
                                <?= ($c['type_mission'] ?? '') === 'citoyenne' ? '🏛️ Bénévole (+' . (int) $c['points'] . ' pts)' : prix($c['prix_propose'], 2) ?>
                            </td>

                            <td>
                                <?= date('d/m/Y', strtotime($c['date_candidature'])) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($labelsStatut[$c['statut']] ?? $c['statut']) ?>
                            </td>

                            <td>
                                <?php if ($c['statut_paiement']): ?>
                                    <span class="badge <?= $c['statut_paiement'] === 'libere' ? 'badge-green' : ($c['statut_paiement'] === 'rembourse' ? 'badge-red' : 'badge-orange') ?>"><?= e($labelsPaiement[$c['statut_paiement']] ?? $c['statut_paiement']) ?></span>
                                    <br><small class="text-muted"><?php if ($c['statut_paiement'] === 'rembourse'): ?>Le client a été remboursé : rien ne vous sera versé.<?php else: ?><?= $c['statut_paiement'] === 'libere' ? 'Vous avez reçu' : 'Vous recevrez' ?> <?= prix((float) $c['prix_propose'] - (float) $c['commission'], 2) ?> (commission Mahara : <?= e(number_format((float) $c['commission'], 2, ',', ' ')) ?> TND)<?php endif; ?></small>
                                <?php elseif ($c['statut'] === 'acceptee'): ?>
                                    <span class="text-muted">En attente du paiement du client</span>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($c['statut'] === 'en_attente'): ?>
                                    <form method="post"
                                          action="index.php?page=mes-candidatures">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                                        <input type="hidden"
                                               name="id_candidature"
                                               value="<?= (int) $c['id_candidature'] ?>">
                                        <button type="submit"
                                                name="retirer"
                                                data-confirm="Retirer cette candidature ?"
                                                class="btn btn-outline btn-sm">
                                            Retirer
                                        </button>
                                    </form>
                                <?php elseif ($c['statut'] === 'acceptee' && $c['statut_paiement'] === 'bloque'): ?>
                                    <!-- P4 · livraison avec preuve : description obligatoire + fichier facultatif -->
                                    <details class="p4-details p4-livraison">
                                        <summary class="btn btn-primary btn-sm">J'ai livré</summary>
                                        <form method="post" action="index.php?page=mes-candidatures" enctype="multipart/form-data" class="js-form-livraison" novalidate>
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                                            <input type="hidden" name="id_candidature" value="<?= (int) $c['id_candidature'] ?>">
                                            <div class="form-group">
                                                <label for="liv-desc-<?= (int) $c['id_candidature'] ?>">Ce que vous avez livré</label>
                                                <textarea id="liv-desc-<?= (int) $c['id_candidature'] ?>" name="description_livraison" class="form-control" rows="3" maxlength="1000" placeholder="Ex : 3 propositions de logo en PNG + lien Drive des fichiers sources"></textarea>
                                                <small class="form-erreur" data-erreur="description_livraison" role="alert"></small>
                                            </div>
                                            <div class="form-group">
                                                <label for="liv-fichier-<?= (int) $c['id_candidature'] ?>">Fichier (facultatif)</label>
                                                <input id="liv-fichier-<?= (int) $c['id_candidature'] ?>" type="file" name="fichier_livraison" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp,.zip" data-taille-max="<?= (int) App\Models\Livrable::TAILLE_MAX ?>">
                                                <small class="text-muted">PDF, image ou ZIP · 4 Mo maximum</small>
                                                <small class="form-erreur" data-erreur="fichier_livraison" role="alert"></small>
                                            </div>
                                            <button type="submit" name="livrer" data-confirm="Déclarer la mission livrée ? Le client devra confirmer pour libérer votre paiement." class="btn btn-primary btn-sm">Envoyer la livraison</button>
                                        </form>
                                    </details>
                                <?php elseif ($c['statut'] === 'acceptee' && !$c['statut_paiement'] && ($c['type_mission'] ?? '') !== 'citoyenne'): ?>
                                    <small class="text-muted">En attente du paiement du client</small>
                                <?php elseif ($c['statut'] === 'livree' && $c['statut_paiement'] === 'bloque'): ?>
                                    <small class="text-muted">En attente de la confirmation du client</small>
                                    <br><a href="index.php?page=reclamation-form" class="btn btn-outline btn-sm" style="margin-top:6px">Signaler un problème</a>
                                <?php elseif ($c['statut_paiement'] === 'rembourse'): ?>
                                    —
                                <?php else: ?>
                                    —
                                <?php endif; ?>
<?php $livrable = $livrables[(int) $c['id_candidature']] ?? null; ?>
<?php if ($livrable): ?>
                                    <p class="p4-livrable-mini">📦 Livré le <?= e(dateFr($livrable['date_depot'], true)) ?>
<?php if ($livrable['fichier']): ?>
                                        · <a href="index.php?page=livrable&amp;id=<?= (int) $livrable['id_livrable'] ?>"><?= e($livrable['nom_original']) ?></a>
<?php endif; ?>
                                    </p>
<?php endif; ?>
                                <?php if (in_array($c['statut'], ['acceptee', 'livree'], true) && !empty($c['latitude'])): ?>
                                    <a href="index.php?page=mission-lieu&amp;id_mission=<?= (int) $c['id_mission'] ?>" class="btn btn-outline btn-sm" style="margin-top:6px" title="Lieu exact et itinéraire">📍 Lieu</a>
                                <?php endif; ?>
                                <?php if ($c['statut'] !== 'refusee'): ?>
                                    <a href="index.php?page=conversation&amp;id=<?= (int) $c['id_candidature'] ?>" class="btn btn-outline btn-sm" style="margin-top:6px">Messages<?= (int) $c['messages_non_lus'] > 0 ? ' (' . (int) $c['messages_non_lus'] . ')' : '' ?></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>
            </table>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>