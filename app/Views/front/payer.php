<?php
$pageTitle = 'Mahara | Paiement';
$currentPage = 'payer';

$candidature = $candidature ?? [];
$erreur = $erreur ?? null;
$otpRequired = $otpRequired ?? false;
$securityEventId = $securityEventId ?? null;
$paymentAlreadyExists = $paymentAlreadyExists ?? false;
$existingPayment = $existingPayment ?? [];
$otpTtl = $otpTtl ?? 5;

$e = static fn($value) => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$montant = (float) ($candidature['prix_propose'] ?? 0);

$prix = $prix ?? [
    'prix_etudiant' => $montant,
    'taux_commission' => 0,
    'montant_commission' => '0.00',
    'montant_final' => number_format($montant, 2, '.', '')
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
            <li><a href="index.php?page=candidatures-recues">Candidatures recues</a></li>
            <li>Paiement</li>
        </ol>

        <h1>Payer la mission</h1>
        <p>
            Paiement de demonstration Mahara.
            Aucun paiement bancaire reel n'est effectue.
        </p>
    </div>
</section>

<section class="section">
    <div class="container">

        <div class="detail-grid">

            <form class="card"
                  action="index.php?page=payer&id_candidature=<?= (int) ($candidature['id_candidature'] ?? 0) ?>"
                  method="post">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= $e($csrfToken ?? '') ?>"
                >

                <h3 style="margin-bottom:20px">
                    Mode de paiement
                </h3>

                <?php if ($erreur): ?>
                    <p role="alert"
                       style="background:#fdecec;color:#a61b1b;padding:12px;border-radius:10px;margin-bottom:16px">
                        <?= $e($erreur) ?>
                    </p>
                <?php endif; ?>

                <?php if ($paymentAlreadyExists): ?>
                    <p role="status">Un paiement existe déjà pour cette commande. Aucun nouveau paiement ne sera créé.</p>
                    <p>État : <?= $e($existingPayment['statut'] ?? 'enregistré') ?><?= !empty($existingPayment['mode_test']) ? ' · test' : '' ?></p>
                    <a class="btn btn-outline" href="index.php?page=facture&amp;id=<?= (int) ($existingPayment['id_paiement'] ?? 0) ?>">Consulter le paiement existant</a>
                <?php else: ?>
                <?php if (!$otpRequired): ?>

                    <div class="pay-options">

                        <label class="role-option selected">
                            <span class="top">
                                <strong>Carte bancaire (simulation)</strong>
                                <input type="radio"
                                       name="mode_paiement"
                                       value="carte"
                                       checked>
                            </span>
                            <span>Paiement de demonstration Mahara.</span>
                        </label>

                        <label class="role-option">
                            <span class="top">
                                <strong>Virement</strong>
                                <input type="radio"
                                       name="mode_paiement"
                                       value="virement">
                            </span>
                            <span>Simulation d'un paiement par virement.</span>
                        </label>

                        <label class="role-option">
                            <span class="top">
                                <strong>Especes</strong>
                                <input type="radio"
                                       name="mode_paiement"
                                       value="especes">
                            </span>
                            <span>Simulation d'un paiement en especes.</span>
                        </label>

                    </div>

                <?php else: ?>

                    <h3>Verification par courriel</h3>

                    <p>
                        Un code a 6 chiffres a ete envoye a votre adresse
                        email verifiee. Il expire apres
                        <?= (int) $otpTtl ?> minute(s).
                    </p>

                    <label for="otp">Code confidentiel</label>

                    <input
                        id="otp"
                        type="text"
                        name="code_otp"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        autocomplete="one-time-code"
                        required
                    >

                <?php endif; ?>
                <?php endif; ?>

                <section class="card" style="margin-top:18px" aria-labelledby="camera-alert-title">
                    <h3 id="camera-alert-title">Caméra de sécurité</h3>
                    <?php if ($securityEventId): ?>
                        <p>Cette capture facultative sera associée à l'alerte OTP #<?= (int) $securityEventId ?>. Elle ne sert pas à vérifier votre identité.</p>
                    <?php else: ?>
                        <p>La caméra est facultative. Sans alerte OTP réelle, vous pouvez tester l'aperçu local, mais l'envoi à l'administration reste indisponible.</p>
                    <?php endif; ?>
                    <label for="camera-consent">
                        <input type="checkbox" id="camera-consent">
                        Je consens explicitement à activer la caméra et à capturer une image. L'envoi n'est possible que si une alerte OTP réelle est associée.
                    </label>
                    <video id="security-video" playsinline hidden style="max-width:100%;width:100%;margin-top:12px"></video>
                    <canvas id="security-canvas" hidden></canvas>
                    <div class="form-actions" style="margin-top:12px">
                        <button type="button" id="camera-start" class="btn btn-outline" disabled>Démarrer la caméra</button>
                        <button type="button" id="camera-capture" class="btn btn-outline" disabled>Capturer une image</button>
                    </div>
                    <p id="camera-message" role="status" aria-live="polite"></p>
                    <div id="camera-upload" hidden>
                        <input type="hidden" id="security-event-id" value="<?= (int) ($securityEventId ?? 0) ?>">
                        <button class="btn btn-primary" type="button" id="camera-send" <?= $securityEventId ? '' : 'disabled' ?>>Envoyer à l'administration</button>
                    </div>
                </section>

                <div class="form-actions" style="margin-top:24px">

                    <?php if ($paymentAlreadyExists): ?>
                        <a href="index.php?page=mes-commandes" class="btn btn-outline">Retour aux commandes</a>
                    <?php elseif ($otpRequired): ?>

                        <button type="submit" class="btn btn-primary">
                            Verifier le code et creer l'intention de test
                        </button>

                        <button
                            type="submit"
                            class="btn btn-outline"
                            name="renvoyer_otp"
                            value="1"
                            formnovalidate
                        >
                            Renvoyer le code
                        </button>

                    <?php else: ?>

                        <button type="submit" class="btn btn-primary">
                            Creer une intention de test
                            <?= number_format((float) $prix['montant_final'], 2, ',', ' ') ?>
                            TND
                        </button>

                    <?php endif; ?>

                    <a
                        href="index.php?page=candidatures-recues"
                        class="btn btn-outline"
                    >
                        Annuler
                    </a>

                </div>

                <p class="form-help" style="margin-top:16px">
                    Aucun montant encaisse et aucun fonds reserve.
                    Intention de test uniquement.
                </p>

            </form>

            <aside class="card">

                <h3 style="margin-bottom:14px">
                    Recapitulatif
                </h3>

                <div class="info-row">
                    <span>Mission</span>
                    <strong>
                        <?= $e($candidature['mission_titre'] ?? '') ?>
                    </strong>
                </div>

                <div class="info-row">
                    <span>Etudiant</span>
                    <strong>
                        <?= $e(
                            ($candidature['prenom_etudiant'] ?? '') . ' ' .
                            ($candidature['nom_etudiant'] ?? '')
                        ) ?>
                    </strong>
                </div>

                <div class="info-row">
                    <span>Prix propose</span>
                    <strong>
                        <?= number_format($montant, 2, ',', ' ') ?> TND
                    </strong>
                </div>

                <div class="info-row">
                    <span>
                        Commission Mahara
                        (<?= number_format((float) $prix['taux_commission'], 2, ',', ' ') ?> %)
                    </span>

                    <strong>
                        <?= number_format((float) $prix['montant_commission'], 2, ',', ' ') ?>
                        TND
                    </strong>
                </div>

                <div class="info-row total">
                    <span>Total</span>

                    <strong>
                        <?= number_format((float) $prix['montant_final'], 2, ',', ' ') ?>
                        TND
                    </strong>
                </div>

                <p class="form-help" style="margin-top:16px">
                    Aucun paiement reel n'est effectue.
                    Intention de test uniquement.
                </p>

            </aside>

        </div>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php require_once __DIR__ . '/includes/scripts.php'; ?>

<script src="app/Views/front/assets/js/payer-security-camera.js" defer></script>

</body>
</html>
