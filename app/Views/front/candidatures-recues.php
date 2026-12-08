<?php
$pageTitle = 'Mahara | Candidatures reçues';
$currentPage = 'candidatures-recues';

$candidatures = $candidatures ?? [];
$message = $message ?? null;
$flash = $flash ?? null;

$labelsStatut = [
    'en_attente' => 'En attente',
    'acceptee' => 'Acceptée',
    'refusee' => 'Refusée',
    'livree' => 'Livrée',
    'annulee' => 'Annulée'
];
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
            <li>Candidatures reçues</li>
        </ol>

        <h1>Candidatures reçues</h1>
        <p>Consulte les propositions des étudiants et gère les candidatures.</p>
    </div>
</section>

<section class="section">
    <div class="container">

        <?php if ($message): ?>
            <div class="alert alert-info">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>

        <div class="stack">

            <?php if (empty($candidatures)): ?>

                <div class="card">
                    <p>Aucune candidature reçue pour le moment.</p>
                </div>

            <?php else: ?>

                <?php foreach ($candidatures as $c): ?>

                    <article class="card candidate-card">

                        <span class="avatar">
                            <?= e(mb_strtoupper(
                                mb_substr($c['prenom_etudiant'], 0, 1) .
                                mb_substr($c['nom_etudiant'], 0, 1)
                            )) ?>
                        </span>

                        <div class="candidate-body">

                            <details class="candidate-history">
                                <summary>Historique de la candidature</summary>
                                <?php if (!empty($historiques[$c['id_candidature']])): ?>
                                    <ol>
                                        <?php foreach ($historiques[$c['id_candidature']] as $evenement): ?>
                                            <li>
                                                <?= e($evenement['ancien_statut'] ?? 'Créée') ?> → <?= e($evenement['nouveau_statut']) ?>
                                                · <?= e(dateFr($evenement['date_action'], true)) ?>
                                                <?php if (!empty($evenement['prenom_acteur'])): ?> · <?= e($evenement['prenom_acteur'] . ' ' . $evenement['nom_acteur']) ?><?php endif; ?>
                                                <?php if (!empty($evenement['raison'])): ?> · <?= e($evenement['raison']) ?><?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ol>
                                <?php else: ?>
                                    <p>Aucun événement historique n'a été enregistré pour cette candidature.</p>
                                <?php endif; ?>
                            </details>

                            <div class="top">
                                <h3>
                                    <?= htmlspecialchars(
                                        $c['prenom_etudiant'] . ' ' . $c['nom_etudiant'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </h3>

<?php $profil = $profils[$c['id_etudiant']] ?? null; ?>
<?php if ($profil && $profil['verifie']): ?>
                                <span class="verified-tag" title="Carte étudiante vérifiée">✓ Étudiant vérifié</span>
<?php endif; ?>
<?php if ($profil): ?>
                                <span class="badge badge-outline" title="Niveau Mahara (<?= (int) $profil['points'] ?> points)"><?= e($profil['niveau']) ?> · <?= (int) $profil['points'] ?> pts</span>
<?php endif; ?>
                                <span class="badge">
                                    <?= htmlspecialchars(
                                        $labelsStatut[$c['statut']] ?? $c['statut'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </span>
                            </div>

                            <p class="text-muted">
                                <?= nl2br(htmlspecialchars(
                                    $c['message'] ?? 'Aucun message',
                                    ENT_QUOTES,
                                    'UTF-8'
                                )) ?>
                            </p>

                            <div class="meta">                                <a class="btn btn-outline btn-sm" href="index.php?page=comparer-candidats&amp;id_mission=<?= (int) $c['id_mission'] ?>">Comparer les candidats de cette mission</a>

                                <span>
                                    Mission :
                                    <strong>
                                        <?= htmlspecialchars(
                                            $c['mission'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </strong>
                                </span>

                                <span>
                                    Prix proposé :
                                    <strong>
                                        <?= number_format(
                                            (float) $c['prix_propose'],
                                            2,
                                            ',',
                                            ' '
                                        ) ?> TND
                                    </strong>
                                </span>

                                <span>
                                    <?= date(
                                        'd/m/Y',
                                        strtotime($c['date_candidature'])
                                    ) ?>
                                </span>

                                <?php if (!empty($c['id_commande'])): ?>
                                    <span>Commande : <strong><?= e(str_replace('_', ' ', $c['statut_commande'])) ?><?= !empty($c['mode_test']) ? ' (test, non payé)' : '' ?></strong> · échéance <strong><?= e(dateFr($c['date_limite'])) ?></strong><?php if(!empty($c['statut_escrow_test'])): ?><br><small>Escrow test : <?= e($escrowLabels[$c['statut_escrow_test']]??$c['statut_escrow_test']) ?> · aucun fonds réel</small><?php endif; ?></span>
                                <?php endif; ?>

                            </div>
                        </div>

                        <?php if ($c['statut'] === 'en_attente'): ?>

                            <div class="card-actions">

                                <form method="post"
                                      action="index.php?page=candidatures-recues">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">

                                    <input type="hidden"
                                           name="id_candidature"
                                           value="<?= (int) $c['id_candidature'] ?>">

                                    <input type="hidden"
                                           name="statut"
                                           value="acceptee">

                                    <button type="submit"
                                            name="changer_statut"
                                            class="btn btn-primary btn-sm">
                                        Accepter
                                    </button>
                                </form>

                                <form method="post"
                                      action="index.php?page=candidatures-recues">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">

                                    <input type="hidden"
                                           name="id_candidature"
                                           value="<?= (int) $c['id_candidature'] ?>">

                                    <input type="hidden"
                                           name="statut"
                                           value="refusee">

                                    <button type="submit"
                                            name="changer_statut"
                                            class="btn btn-outline btn-sm">
                                        Refuser
                                    </button>
                                </form>

                            </div>

                        <?php elseif ($c['statut'] === 'acceptee'): ?>

                            <div class="card-actions">
                                <?php if (empty($c['id_paiement'])): ?>
                                    <a href="index.php?page=payer&id_candidature=<?= (int) $c['id_candidature'] ?>" class="btn btn-primary btn-sm">Paiement de test</a>
                                <?php else: ?>
                                    <a href="index.php?page=facture&id=<?= (int) $c['id_paiement'] ?>" class="btn btn-outline btn-sm">Voir le récapitulatif<?= !empty($c['mode_test']) ? ' (test)' : '' ?></a>
                                <?php endif; ?>
                                <?php if (!empty($c['id_livrable'])): ?>
                                    <a href="index.php?page=commande-document&amp;id_livrable=<?= (int) $c['id_livrable'] ?>" class="btn btn-outline btn-sm">Télécharger le livrable</a>
                                <?php endif; ?>
                                <?php if (($c['statut_commande'] ?? '') === 'validation_client'): ?>
                                    <form method="post" action="index.php?page=commande-valider">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="id_commande" value="<?= (int) $c['id_commande'] ?>">
                                        <button type="submit" class="btn btn-primary btn-sm" data-confirm="Confirmer la livraison ? Cette action ne libère pas de fonds.">Valider la livraison</button>
                                    </form>
                                <?php elseif (($c['statut_commande'] ?? '') === 'livraison_validee'): ?>
                                    <span class="badge">Livraison validée<?= !empty($c['mode_test']) ? ' · test' : '' ?></span>
                                    <?php if (empty($c['id_evaluation'])): ?><form method="post" action="index.php?page=commande-noter"><input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>"><input type="hidden" name="id_commande" value="<?= (int)$c['id_commande'] ?>"><label>Note <select name="note" required><option value="">Choisir</option><?php for($n=5;$n>=1;$n--): ?><option value="<?= $n ?>"><?= $n ?>/5</option><?php endfor; ?></select></label><input name="commentaire" maxlength="1000" placeholder="Commentaire facultatif"><button class="btn btn-primary btn-sm">Évaluer</button></form><?php else: ?><span class="badge">Votre note : <?= (int)$c['note_client'] ?>/5</span><?php endif; ?>
                                <?php endif; ?>

                            </div>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>

</body>
</html>
