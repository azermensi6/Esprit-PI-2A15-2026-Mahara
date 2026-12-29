<?php
/**
 * Vue : « Mes paiements » du client (P4).
 * Reçoit : $paiements, $remboursements ([id_paiement => demande]), $disponible (table remboursement présente),
 *          $motifs, $erreur, $old, $flash, $csrfToken
 * Jointure du module : chaque paiement affiche sa candidature (étudiant) et sa mission.
 */
use App\Models\Paiement;
use App\Models\Remboursement;

$pageTitle   = 'Mahara | Mes paiements';
$currentPage = 'mes-paiements';

$paiements      = $paiements ?? [];
$remboursements = $remboursements ?? [];
$old            = $old ?? [];
$badges         = ['bloque' => 'badge-orange', 'libere' => 'badge-green', 'rembourse' => 'badge-red'];
$badgesR        = ['demande' => 'badge-orange', 'accepte' => 'badge-green', 'refuse' => 'badge-red'];

// Totaux : argent encore bloqué chez Mahara, versé aux étudiants, remboursé
$totaux = ['bloque' => 0.0, 'libere' => 0.0, 'rembourse' => 0.0];
foreach ($paiements as $p) {
    $totaux[$p['statut']] = ($totaux[$p['statut']] ?? 0) + (float) $p['montant'];
}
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
        <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li>Mes paiements</li></ol>
        <h1>Mes paiements</h1>
        <p>Retrouvez vos factures et suivez l'argent de chaque mission : bloqué chez Mahara, versé à l'étudiant ou remboursé.</p>
    </div>
</section>

<section class="section">
    <div class="container">

<?php if (!empty($flash)): ?>
        <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-danger' ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php if (!empty($erreur)): ?>
        <div class="alert alert-danger" role="alert"><?= e($erreur) ?></div>
<?php endif; ?>

        <div class="grid grid-3" style="margin-bottom:28px">
            <div class="card stat-card"><span>Bloqué chez Mahara</span><strong><?= prix($totaux['bloque'], 2) ?></strong></div>
            <div class="card stat-card"><span>Versé aux étudiants</span><strong><?= prix($totaux['libere'], 2) ?></strong></div>
            <div class="card stat-card"><span>Remboursé</span><strong><?= prix($totaux['rembourse'], 2) ?></strong></div>
        </div>

        <div class="stack">
<?php if ($paiements === []): ?>
            <div class="card">
                <p>Aucun paiement pour le moment. Acceptez une candidature dans <a href="index.php?page=candidatures-recues">Candidatures reçues</a>, puis payez la mission.</p>
            </div>
<?php endif; ?>

<?php foreach ($paiements as $p): ?>
<?php
    $demande    = $remboursements[(int) $p['id_paiement']] ?? null;
    $ouvert     = (int) ($old['id_paiement'] ?? 0) === (int) $p['id_paiement'];
    $reference  = $p['reference_transaction'] ?? ('MAH-' . str_pad((string) $p['id_paiement'], 6, '0', STR_PAD_LEFT));
?>
            <article class="card p4-paiement">
                <div class="p4-paiement-haut">
                    <div>
                        <h3><?= e($p['mission_titre']) ?></h3>
                        <p class="text-muted">Étudiant : <?= e($p['prenom_etudiant'] . ' ' . $p['nom_etudiant']) ?> · <?= e(dateFr($p['date_paiement'], true)) ?></p>
                    </div>
                    <div class="p4-paiement-montant">
                        <strong><?= prix($p['montant'], 2) ?></strong>
                        <span class="badge <?= $badges[$p['statut']] ?? '' ?>"><?= e(Paiement::STATUTS[$p['statut']] ?? $p['statut']) ?></span>
                    </div>
                </div>

                <div class="meta p4-paiement-meta">
                    <span>Référence : <code><?= e($reference) ?></code></span>
                    <span>Mode : <?= e(Paiement::MODES[$p['mode_paiement']] ?? $p['mode_paiement']) ?></span>
<?php if ((float) ($p['frais_urgence'] ?? 0) > 0): ?>
                    <span>Dont frais d'urgence : <?= prix($p['frais_urgence'], 2) ?></span>
<?php endif; ?>
                </div>

                <div class="card-actions">
                    <a href="index.php?page=facture&amp;id=<?= (int) $p['id_paiement'] ?>" class="btn btn-outline btn-sm">Facture</a>
                    <a href="index.php?page=facture-pdf&amp;id=<?= (int) $p['id_paiement'] ?>" class="btn btn-outline btn-sm" title="Télécharger la facture au format PDF">PDF</a>
                    <a href="index.php?page=conversation&amp;id=<?= (int) $p['id_candidature'] ?>" class="btn btn-outline btn-sm">💬 Discuter avec l'étudiant</a>
                </div>

<?php if ($demande): ?>
                <!-- Demande de remboursement déjà envoyée : son suivi -->
                <div class="p4-remboursement">
                    <strong>Remboursement : <span class="badge <?= $badgesR[$demande['statut']] ?? '' ?>"><?= e(Remboursement::STATUTS[$demande['statut']] ?? $demande['statut']) ?></span></strong>
                    <p class="text-muted">Demandé le <?= e(dateFr($demande['date_demande'], true)) ?> · <?= e(Remboursement::MOTIFS[$demande['motif']] ?? $demande['motif']) ?></p>
<?php if ($demande['reponse_admin'] !== null): ?>
                    <p>Réponse de Mahara (<?= e(dateFr($demande['date_traitement'], true)) ?>) : <?= e($demande['reponse_admin']) ?></p>
<?php endif; ?>
                </div>
<?php elseif ($p['statut'] === 'bloque' && $disponible): ?>
                <!-- Tant que l'argent est bloqué chez Mahara, le client peut demander à être remboursé -->
                <details class="p4-details p4-remboursement"<?= $ouvert ? ' open' : '' ?>>
                    <summary>Demander un remboursement</summary>
                    <form method="post" action="index.php?page=mes-paiements" class="js-form-remboursement" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                        <input type="hidden" name="id_paiement" value="<?= (int) $p['id_paiement'] ?>">
                        <div class="form-group">
                            <label for="motif-<?= (int) $p['id_paiement'] ?>">Motif</label>
                            <select id="motif-<?= (int) $p['id_paiement'] ?>" name="motif" class="form-control">
                                <option value="">Choisir un motif</option>
<?php foreach ($motifs as $cle => $libelle): ?>
                                <option value="<?= e($cle) ?>"<?= $ouvert && ($old['motif'] ?? '') === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option>
<?php endforeach; ?>
                            </select>
                            <small class="form-erreur" data-erreur="motif" role="alert"></small>
                        </div>
                        <div class="form-group">
                            <label for="explication-<?= (int) $p['id_paiement'] ?>">Explication</label>
                            <textarea id="explication-<?= (int) $p['id_paiement'] ?>" name="explication" class="form-control" rows="3" maxlength="2000" placeholder="Expliquez ce qui s'est passé (20 caractères minimum)"><?= $ouvert ? e($old['explication'] ?? '') : '' ?></textarea>
                            <small class="form-erreur" data-erreur="explication" role="alert"></small>
                        </div>
                        <p class="text-muted" style="font-size:14px">Un administrateur examine chaque demande. Si elle est acceptée, le paiement est remboursé et la mission annulée.</p>
                        <button type="submit" name="demander_remboursement" class="btn btn-primary btn-sm" data-confirm="Envoyer cette demande de remboursement ? Vous ne pourrez en faire qu'une pour ce paiement.">Envoyer la demande</button>
                    </form>
                </details>
<?php endif; ?>
            </article>
<?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
