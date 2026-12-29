<?php
/**
 * Vue : candidatures reçues par le client (P4).
 * Reçoit : $candidatures, $profils (niveau P1), $message, $confiance (note de confiance), $matching (score + distance), $idClient, $csrfToken
 *          $historiques (P4 · historique de chaque candidature), $livrables (P4 · preuve de livraison)
 */
use App\Models\Confiance;

$pageTitle = 'Mahara | Candidatures reçues';
$currentPage = 'candidatures-recues';

$candidatures = $candidatures ?? [];
$message = $message ?? null;
$historiques = $historiques ?? [];
$livrables = $livrables ?? [];
$comparables = $comparables ?? [];   // P4 · nombre de candidats comparables par mission

$labelsStatut = [
    'en_attente' => 'En attente',
    'acceptee' => 'Acceptée',
    'refusee' => 'Refusée',
    'livree' => 'Livrée'
];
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
        <p>Comparez les candidats (note de confiance, adéquation, distance), discutez avec eux, puis suivez la mission jusqu'au paiement.</p>
    </div>
</section>

<section class="section">
    <div class="container">

        <?php if ($message): ?>
            <div class="alert alert-<?= !empty($succes) ? 'success' : 'danger' ?>" role="status"><?= e($message) ?></div>
        <?php endif; ?>

        <div class="stack">

            <?php if (empty($candidatures)): ?>

                <div class="card">
                    <p>Aucune candidature reçue pour le moment.</p>
                </div>

            <?php else: ?>

                <?php foreach ($candidatures as $c): ?>
<?php
    $profil    = $profils[$c['id_etudiant']] ?? null;
    $conf      = $confiance[$c['id_etudiant']] ?? null;
    $match     = $matching[$c['id_candidature']] ?? null;
    $citoyenne = ($c['type_mission'] ?? 'standard') === 'citoyenne';
    $enRetard  = !empty($c['date_limite']) && $c['statut'] === 'acceptee' && strtotime($c['date_limite']) < time();
?>
                    <article class="card candidate-card">

                        <?= avatar((int) $c['id_etudiant'], $c['prenom_etudiant'], $c['nom_etudiant']) ?>

                        <div class="candidate-body">

                            <div class="top">
                                <h3><a href="index.php?page=profil-etudiant&amp;id=<?= (int) $c['id_etudiant'] ?>" style="color:inherit"><?= e($c['prenom_etudiant'] . ' ' . $c['nom_etudiant']) ?></a></h3>
<?php if ($profil && $profil['verifie']): ?>
                                <span class="verified-tag" title="Carte étudiante vérifiée">✓ Étudiant vérifié</span>
<?php endif; ?>
<?php if ($profil): ?>
                                <span class="badge badge-outline" title="Niveau Mahara (<?= (int) $profil['points'] ?> points)"><?= e($profil['niveau']) ?> · <?= (int) $profil['points'] ?> pts</span>
<?php endif; ?>
                                <span class="badge"><?= e($labelsStatut[$c['statut']] ?? $c['statut']) ?></span>
<?php if ($c['statut_paiement']): ?>
                                <span class="badge <?= $c['statut_paiement'] === 'libere' ? 'badge-green' : 'badge-orange' ?>">Paiement <?= $c['statut_paiement'] === 'bloque' ? 'bloqué chez Mahara' : e($c['statut_paiement']) ?></span>
<?php endif; ?>
                            </div>

                            <!-- Métiers avancés : note de confiance + adéquation à la mission + distance -->
                            <div style="display:flex;gap:10px;flex-wrap:wrap;margin:10px 0">
<?php if ($conf): ?>
                                <span class="confiance" title="<?= e(implode(' · ', array_map(fn($k, $v) => $k . ' ' . $v, array_keys($conf['detail']), $conf['detail']))) ?>">
                                    <strong class="niveau-<?= $conf['niveau'] ?>"><?= (int) $conf['score'] ?></strong>
                                    <span><small>Note de confiance</small><br><?= Confiance::etoiles($conf['moyenne']) ?> <small><?= (int) $conf['nb_avis'] ?> avis · <?= (int) $conf['reussies'] ?> mission(s)</small></span>
                                </span>
<?php endif; ?>
<?php if ($match): ?>
                                <span class="confiance" title="<?= e(implode(' · ', $match['raisons'])) ?>">
                                    <span class="score-match"><span class="jauge"><i style="width:<?= (int) $match['score'] ?>%"></i></span><?= (int) $match['score'] ?> %</span>
                                    <small>adapté à votre mission<?= $match['distance'] !== null ? '<br>📍 ' . e($c['ville_etudiant']) . ' · ' . (int) $match['distance'] . ' km' : ($c['ville_etudiant'] ? '<br>📍 ' . e($c['ville_etudiant']) : '') ?></small>
                                </span>
<?php endif; ?>
                            </div>

                            <p class="text-muted"><?= nl2br(e($c['message'] ?? 'Aucun message')) ?></p>

<?php $livrable = $livrables[(int) $c['id_candidature']] ?? null; ?>
<?php if ($livrable): ?>
                            <!-- P4 · preuve de livraison déposée par l'étudiant : à vérifier avant de confirmer -->
                            <div class="p4-livrable">
                                <strong>📦 Livraison du <?= e(dateFr($livrable['date_depot'], true)) ?></strong>
                                <p><?= nl2br(e($livrable['description'])) ?></p>
<?php if ($livrable['fichier']): ?>
                                <a href="index.php?page=livrable&amp;id=<?= (int) $livrable['id_livrable'] ?>" class="btn btn-outline btn-sm">Télécharger « <?= e($livrable['nom_original']) ?> »<?php $taille = App\Models\Livrable::taille($livrable['fichier']); ?><?= $taille !== '' ? ' · ' . e($taille) : '' ?></a>
<?php endif; ?>
                            </div>
<?php endif; ?>

                            <div class="meta">
                                <span>Mission : <strong><?= e($c['mission']) ?></strong><?= $citoyenne ? ' <span class="badge badge-citoyen">🏛️ Citoyenne</span>' : '' ?></span>
<?php if (!$citoyenne): ?>
                                <span>Prix proposé : <strong><?= prix($c['prix_propose'], 2) ?></strong></span>
<?php endif; ?>
                                <span><?= e(dateFr($c['date_candidature'])) ?></span>
<?php if (!empty($c['date_limite']) && $c['statut'] === 'acceptee'): ?>
                                <!-- P4 · date limite de livraison (paiement + délai de la mission) -->
                                <span<?= $enRetard ? ' style="color:#a61b1b;font-weight:700"' : '' ?>><?= $enRetard ? '⚠️ En retard depuis le ' : '⏳ À livrer avant le ' ?><?= e(dateFr($c['date_limite'], true)) ?></span>
<?php endif; ?>
<?php if (($comparables[$c['id_mission']] ?? 0) >= 2): ?>
                                <a href="index.php?page=comparer-candidats&amp;id_mission=<?= (int) $c['id_mission'] ?>">⚖️ Comparer les <?= (int) $comparables[$c['id_mission']] ?> candidats</a>
<?php endif; ?>
                            </div>
<?php $historique = $historiques[(int) $c['id_candidature']] ?? []; ?>
<?php if ($historique !== []): ?>
                            <?php require __DIR__ . '/includes/historique-candidature.php'; ?>
<?php endif; ?>
                        </div>

                        <div class="card-actions">
                            <a href="index.php?page=conversation&amp;id=<?= (int) $c['id_candidature'] ?>" class="btn btn-outline btn-sm">💬 Discuter<?= (int) $c['messages_non_lus'] > 0 ? ' (' . (int) $c['messages_non_lus'] . ')' : '' ?></a>
<?php if ($c['statut'] === 'en_attente'): ?>
                            <form method="post" action="index.php?page=candidatures-recues">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                                <input type="hidden" name="id_candidature" value="<?= (int) $c['id_candidature'] ?>">
                                <input type="hidden" name="statut" value="acceptee">
                                <button type="submit" name="changer_statut" class="btn btn-primary btn-sm">Accepter</button>
                            </form>
                            <!-- P4 · refus avec un motif facultatif (envoyé à l'étudiant et gardé dans l'historique) -->
                            <details class="p4-details p4-refus">
                                <summary class="btn btn-outline btn-sm">Refuser</summary>
                                <form method="post" action="index.php?page=candidatures-recues" class="js-form-refus" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                                    <input type="hidden" name="id_candidature" value="<?= (int) $c['id_candidature'] ?>">
                                    <input type="hidden" name="statut" value="refusee">
                                    <label for="motif-<?= (int) $c['id_candidature'] ?>">Motif (facultatif)</label>
                                    <textarea id="motif-<?= (int) $c['id_candidature'] ?>" name="motif" class="form-control" rows="2" maxlength="500" placeholder="Ex : budget trop élevé, profil retenu plus proche…"></textarea>
                                    <small class="form-erreur" data-erreur="motif" role="alert"></small>
                                    <button type="submit" name="changer_statut" class="btn btn-outline btn-sm" data-confirm="Refuser cette candidature ?">Confirmer le refus</button>
                                </form>
                            </details>
<?php elseif ($c['statut'] === 'acceptee' && $citoyenne): ?>
                            <form method="post" action="index.php?page=candidatures-recues">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                                <input type="hidden" name="id_candidature" value="<?= (int) $c['id_candidature'] ?>">
                                <button type="submit" name="action_avancee" value="participation" class="btn btn-primary btn-sm">Valider la participation (+<?= (int) $c['points'] ?> pts)</button>
                            </form>
<?php elseif ($c['statut'] === 'acceptee' && !$c['id_paiement']): ?>
                            <a href="index.php?page=payer&amp;id_candidature=<?= (int) $c['id_candidature'] ?>" class="btn btn-primary btn-sm">Payer</a>
<?php elseif ($c['statut'] === 'acceptee'): ?>
                            <span class="text-muted" style="font-size:13px">En attente de la livraison</span>
<?php elseif ($c['statut'] === 'livree' && $c['statut_paiement'] === 'bloque'): ?>
                            <form method="post" action="index.php?page=candidatures-recues">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                                <input type="hidden" name="id_candidature" value="<?= (int) $c['id_candidature'] ?>">
                                <button type="submit" name="action_avancee" value="confirmer" class="btn btn-primary btn-sm" data-confirm="Confirmer la livraison et verser le paiement à l'étudiant ?">Confirmer la livraison</button>
                            </form>
<?php endif; ?>
<?php if ($c['id_paiement']): ?>
                            <a href="index.php?page=facture&amp;id=<?= (int) $c['id_paiement'] ?>" class="btn btn-outline btn-sm">Facture</a>
<?php endif; ?>
<?php if ($c['statut_paiement'] === 'bloque' && in_array($c['statut'], ['acceptee', 'livree'], true)): ?>
                            <a href="index.php?page=reclamation-form" class="btn btn-outline btn-sm">Signaler un problème</a>
<?php endif; ?>
                        </div>

<?php if (Confiance::peutNoter($c + ['id_client' => $idClient], $idClient)): ?>
                        <!-- Métier avancé : avis du client (une seule fois, après le paiement libéré) -->
                        <form method="post" action="index.php?page=candidatures-recues" style="flex-basis:100%;border-top:1px solid var(--border);padding-top:14px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                            <input type="hidden" name="id_candidature" value="<?= (int) $c['id_candidature'] ?>">
                            <div class="form-group">
                                <label for="note-<?= (int) $c['id_candidature'] ?>">Votre note</label>
                                <select id="note-<?= (int) $c['id_candidature'] ?>" name="note" class="form-control" required>
                                    <option value="5">★★★★★ Excellent</option>
                                    <option value="4">★★★★☆ Très bien</option>
                                    <option value="3">★★★☆☆ Correct</option>
                                    <option value="2">★★☆☆☆ Décevant</option>
                                    <option value="1">★☆☆☆☆ Mauvais</option>
                                </select>
                            </div>
                            <div class="form-group" style="flex:1;min-width:220px">
                                <label for="com-<?= (int) $c['id_candidature'] ?>">Commentaire (facultatif)</label>
                                <input id="com-<?= (int) $c['id_candidature'] ?>" name="commentaire" class="form-control" maxlength="500" placeholder="Qualité, respect des délais, communication…">
                            </div>
                            <button type="submit" name="action_avancee" value="avis" class="btn btn-dark btn-sm">Publier mon avis</button>
                        </form>
<?php elseif (!empty($c['note_avis'])): ?>
                        <p style="flex-basis:100%;font-size:14px" class="text-muted">Votre avis : <?= Confiance::etoiles((float) $c['note_avis']) ?></p>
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
