<?php
$pageTitle = 'Mahara | Paiement';
$currentPage = 'payer';

$candidature = $candidature ?? [];
$erreur = $erreur ?? null;

$e = fn($value) => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$montant = (float) ($detail['total'] ?? $candidature['prix_propose'] ?? 0);   // total payé par le client (prix + frais d'urgence)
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
            <li>Paiement</li>
        </ol>
        <h1>Payer la mission</h1>
        <p>
            Le paiement sera enregistré comme bloqué jusqu'à la livraison
            de la mission.
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="detail-grid">

            <form class="card"
                  action="index.php?page=payer&amp;id_candidature=<?= (int) $candidature['id_candidature'] ?>"
                  method="post"<?php if (!empty($avecBiometrie)): ?>
                  data-biometrie="paiement-<?= (int) $candidature['id_candidature'] ?>" data-biometrie-mode="<?= e($modeBiometrie ?? 'cle') ?>" data-csrf="<?= e($csrfToken ?? '') ?>"<?php endif; ?>>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">

                <h3 style="margin-bottom:20px">Mode de paiement</h3>

                <?php if ($erreur): ?>
                    <p role="alert"
                       style="background:#fdecec;color:#a61b1b;padding:12px;border-radius:10px;margin-bottom:16px">
                        <?= $e($erreur) ?>
                    </p>
                <?php endif; ?>

                <div class="pay-options">
                    <label class="role-option selected">
                        <span class="top">
                            <strong>Carte bancaire (simulation)</strong>
                            <input type="radio" name="mode_paiement"
                                   value="carte" checked>
                        </span>
                        <span>Paiement de démonstration Mahara.</span>
                    </label>

                    <label class="role-option">
                        <span class="top">
                            <strong>Virement</strong>
                            <input type="radio" name="mode_paiement"
                                   value="virement">
                        </span>
                        <span>Simulation d'un paiement par virement.</span>
                    </label>

                    <label class="role-option">
                        <span class="top">
                            <strong>Espèces</strong>
                            <input type="radio" name="mode_paiement"
                                   value="especes">
                        </span>
                        <span>Simulation d'un paiement en espèces.</span>
                    </label>
                </div>

<?php if (!empty($avecBiometrie)): ?>
<?php if (($modeBiometrie ?? '') === 'visage'): ?>
                <p class="alert alert-info" style="margin-top:20px">🙂 <strong>Paiement sécurisé par Face ID</strong> : la caméra va vérifier votre visage : regardez-la simplement de face, une seconde suffit. La vidéo reste sur votre ordinateur.</p>
<?php else: ?>
                <p class="alert alert-info" style="margin-top:20px">👆 <strong>Paiement sécurisé par Face ID / empreinte</strong> : votre appareil vous demandera votre visage ou votre empreinte. Mahara ne reçoit qu'une signature, jamais votre biométrie.</p>
<?php endif; ?>
                <p class="text-muted" data-biometrie-statut role="status" style="font-size:14px"></p>
<?php else: ?>
                <p class="form-help" style="margin-top:16px">Astuce : activez <a href="index.php?page=parametres#face-id">Face ID avec votre caméra</a> dans vos paramètres pour sécuriser vos paiements.</p>
<?php endif; ?>
                <div class="form-actions" style="margin-top:24px">
                    <button type="submit" class="btn btn-primary">
                        <?= !empty($avecBiometrie) ? '👆 ' : '' ?>Confirmer le paiement
                        <?= number_format($montant, 2, ',', ' ') ?> TND
                    </button>

                    <a href="index.php?page=candidatures-recues"
                       class="btn btn-outline">
                        Annuler
                    </a>
                </div>

                <p class="form-help" style="margin-top:16px">
                    Ceci est une simulation destinée aux tests du projet.
                    Aucune carte bancaire n'est débitée.
                </p>
            </form>

            <aside class="card">
                <h3 style="margin-bottom:14px">Récapitulatif</h3>

                <div class="info-row">
                    <span>Mission</span>
                    <strong><?= $e($candidature['mission_titre']) ?></strong>
                </div>

                <div class="info-row">
                    <span>Étudiant</span>
                    <strong>
                        <?= $e(
                            ($candidature['prenom_etudiant'] ?? '') . ' ' .
                            ($candidature['nom_etudiant'] ?? '')
                        ) ?>
                    </strong>
                </div>

                <div class="info-row">
                    <span>Prix proposé</span>
                    <strong>
                        <?= number_format((float) $detail['prix'], 2, ',', ' ') ?> TND
                    </strong>
                </div>

<?php if ($detail['frais_urgence'] > 0): ?>
                <div class="info-row">
                    <span>🔥 Frais d'urgence (<?= (int) \App\Models\Paiement::TAUX_URGENCE ?> %)</span>
                    <strong><?= number_format((float) $detail['frais_urgence'], 2, ',', ' ') ?> TND</strong>
                </div>
<?php endif; ?>
                <div class="info-row">
                    <span>Frais Mahara pour vous</span>
                    <strong>0,00 TND</strong>
                </div>

                <div class="info-row total">
                    <span>Total</span>
                    <strong>
                        <?= number_format($montant, 2, ',', ' ') ?> TND
                    </strong>
                </div>

                <p class="form-help" style="margin-top:16px">
                    Le paiement sera bloqué par Mahara jusqu'à la livraison, puis versé à l'étudiant quand vous confirmez.
                    L'étudiant reçoit <?= number_format((float) $detail['net_etudiant'], 2, ',', ' ') ?> TND
                    (commission Mahara de <?= (int) $detail['taux_commission'] ?> % prélevée sur sa part).
                </p>
            </aside>

        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
<?php if (!empty($avecBiometrie)): ?>
<script src="app/Views/front/assets/js/webauthn.js"></script>
<script src="app/Views/front/assets/js/visage.js"></script>
<?php endif; ?>
</body>
</html>
