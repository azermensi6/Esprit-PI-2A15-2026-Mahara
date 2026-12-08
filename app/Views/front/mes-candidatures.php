<?php
$pageTitle = 'Mahara | Mes candidatures';
$currentPage = 'mes-candidatures';

$candidatures = $candidatures ?? [];
$historiques = $historiques ?? [];
$message = $message ?? null;
$flash = $flash ?? null;

$labelsStatut = [
    'en_attente' => 'En attente',
    'acceptee' => 'Acceptée',
    'refusee' => 'Refusée',
    'livree' => 'Livrée',
    'annulee' => 'Annulée'
];
$labelsHistorique = $labelsStatut + ['creation' => 'Création'];
$escrowLabels = ['paiement_test'=>'Intention de paiement test','livraison_soumise'=>'Livrable soumis','validation_client'=>'Validation client','liberation_simulee'=>'Libération simulée'];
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
        <p>Suis l'état de tes candidatures et de tes paiements.</p>
    </div>
</section>

<section class="section">
    <div class="container">

        <?php if ($message): ?>
            <div class="alert alert-info">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>

        <?php $revenus=$revenus??['verse'=>0,'attente'=>0,'commissions'=>0]; ?>
        <div class="card" style="margin-bottom:20px"><h2>Revenus et commissions réels</h2><div class="meta"><span>Versé par un prestataire : <strong><?= number_format((float)$revenus['verse'],2,',',' ') ?> TND</strong></span><span>Net en attente : <strong><?= number_format((float)$revenus['attente'],2,',',' ') ?> TND</strong></span><span>Commissions Mahara : <strong><?= number_format((float)$revenus['commissions'],2,',',' ') ?> TND</strong></span></div><small>Les opérations de test sont exclues. Aucun paiement fournisseur n’est actuellement configuré.</small></div>

        <div class="card table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mission</th>
                        <th>Client</th>
                        <th>Prix proposé</th>
                        <th>Date</th>
                        <th>Candidature</th>
                        <th>Commande / échéance</th>
                        <th>Paiement</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>

                <?php if (empty($candidatures)): ?>
                    <tr>
                        <td colspan="8">Tu n'as envoyé aucune candidature.</td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($candidatures as $c): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($c['mission']) ?></strong>
                            </td>

                            <td>
                                <?= htmlspecialchars($c['prenom_client'] . ' ' . $c['nom_client']) ?>
                            </td>

                            <td>
                                <?= number_format((float) $c['prix_propose'], 2) ?> TND
                            </td>

                            <td>
                                <?= date('d/m/Y', strtotime($c['date_candidature'])) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($labelsStatut[$c['statut']] ?? $c['statut']) ?>
                            </td>

                            <td>
                                <?php if (!empty($c['id_commande'])): ?>
                                    <?= e(str_replace('_', ' ', $c['statut_commande'])) ?><?= !empty($c['mode_test']) ? ' (test, non payé)' : '' ?><br>
                                    Échéance : <?= e(dateFr($c['date_limite'], true)) ?>
                                    <?php if (!empty($c['date_livraison'])): ?><br>Livrée : <?= e(dateFr($c['date_livraison'], true)) ?><?php endif; ?>
                                    <?php if (!empty($c['statut_escrow_test'])): ?><br><small>Escrow test : <?= e($escrowLabels[$c['statut_escrow_test']]??$c['statut_escrow_test']) ?> · aucun fonds réel</small><?php endif; ?>
                                <?php else: ?>—<?php endif; ?>
                            </td>

                            <td>
                                <?php if ($c['statut_paiement']): ?>
                                    <?= htmlspecialchars($c['statut_paiement']) ?>
                                    (<?= number_format((float) $c['montant'], 2) ?> TND)
                                    <?php if($c['montant_commission']!==null): ?><br><small><?= !empty($c['mode_test'])?'Prévision test':'Transaction' ?> · commission Mahara <?= number_format((float)$c['taux_commission'],2,',',' ') ?> % (<?= number_format((float)$c['montant_commission'],2,',',' ') ?> TND) · net étudiant <?= number_format((float)$c['montant_net_etudiant'],2,',',' ') ?> TND</small><?php endif; ?>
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
                                <?php else: ?>
                                    —
                        <?php endif; ?>
                    </td>
                    </tr>
                    <tr class="candidature-history-row">
                        <td colspan="8">
                            <details class="candidate-history">
                                <summary>Historique détaillé de la candidature</summary>
                                <?php if (!empty($historiques[$c['id_candidature']])): ?>
                                    <ol>
                                        <?php foreach ($historiques[$c['id_candidature']] as $evenement): ?>
                                            <li>
                                                <time datetime="<?= e(date('c', strtotime($evenement['date_action']))) ?>"><?= e(dateFr($evenement['date_action'], true)) ?></time>
                                                · <?= e($labelsHistorique[$evenement['ancien_statut']] ?? $evenement['ancien_statut'] ?? 'Création') ?>
                                                → <?= e($labelsHistorique[$evenement['nouveau_statut']] ?? $evenement['nouveau_statut']) ?>
                                                · <?= e(trim(($evenement['prenom_acteur'] ?? '') . ' ' . ($evenement['nom_acteur'] ?? '')) ?: 'Système') ?>
                                                <?php if (!empty($evenement['raison'])): ?> · <?= e($evenement['raison']) ?><?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ol>
                                <?php else: ?>
                                    <p>Aucun événement historique n'a été enregistré pour cette candidature.</p>
                                <?php endif; ?>
                            </details>
                        </td>
                    </tr>
                    <?php if (!empty($c['id_commande']) && in_array($c['statut_commande'], ['paiement_test','paiement_confirme','fonds_reserves','livraison_attente','validation_client'], true)): ?>
                        <p><a class="btn btn-outline btn-sm" href="index.php?page=messages-commande&amp;id=<?= (int) $c['id_commande'] ?>">Écrire au client</a></p>
                    <tr><td colspan="8">
                            <form method="post" enctype="multipart/form-data" action="index.php?page=commande-livrer">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                                <input type="hidden" name="id_commande" value="<?= (int) $c['id_commande'] ?>">
                                <label>Livrable<?= !empty($c['mode_test']) ? ' (commande de test)' : '' ?><input type="file" name="livrable" accept="application/pdf,application/zip,text/plain,image/jpeg,image/png" required></label>
                                <label>Description<textarea name="description" minlength="5" maxlength="1000" required></textarea></label>
                                <button type="submit" class="btn btn-primary btn-sm">Soumettre la livraison</button>
                            </form>
                    </td></tr>
                    <?php endif; ?>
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
