<?php
$pageTitle = 'Mahara | Paiement';
$currentPage = 'payer';

$candidature = $candidature ?? [];
$erreur = $erreur ?? null;
$info = $info ?? null;
$otpDisponible = $otpDisponible ?? false;
$bloqueJusqua = $bloqueJusqua ?? null;
$codeTest = $codeTest ?? null;
$modeChoisi = $modeChoisi ?? 'carte';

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

            <div class="card">
                <h3 style="margin-bottom:6px">Paiement sécurisé</h3>
                <p class="form-help" style="margin-bottom:18px">
                    ① Choisissez le mode de paiement · ② recevez un code à 6 chiffres par email · ③ saisissez-le pour confirmer.
                </p>

                <?php if ($erreur): ?>
                    <p role="alert"
                       style="background:#fdecec;color:#a61b1b;padding:12px;border-radius:10px;margin-bottom:16px">
                        <?= $e($erreur) ?>
                    </p>
                <?php endif; ?>
                <?php if ($info): ?>
                    <p role="status" class="alert alert-info" style="margin-bottom:16px"><?= $e($info) ?></p>
                <?php endif; ?>

<?php if (!$otpDisponible): ?>
                <p role="alert" class="alert alert-info">La vérification par code n'est pas encore installée sur ce site : un administrateur doit exécuter « Paiement sécurisé » dans la mise à jour de la base.</p>
<?php elseif ($bloqueJusqua): ?>
                <!-- Blocage temporaire après 2 codes faux -->
                <p role="alert" style="background:#fdecec;color:#a61b1b;padding:12px;border-radius:10px;margin-bottom:16px">
                    🔒 Deux codes incorrects ont été saisis : les paiements sont bloqués jusqu'à <strong><?= $e(date('H:i', strtotime($bloqueJusqua))) ?></strong>.
                    Si ce n'était pas vous, changez votre mot de passe.
                </p>
<?php else: ?>
<?php if ($codeTest): ?>
                <!-- Mode test : aucun serveur SMTP configuré (.env) -> le code est affiché pour la démonstration -->
                <div role="status" style="border:2px dashed #F3852C;background:#fff6ee;padding:12px 14px;border-radius:10px;margin-bottom:16px">
                    <strong>🧪 Mode test (email non configuré)</strong><br>
                    Votre code : <strong style="font-size:22px;letter-spacing:4px"><?= $e($codeTest) ?></strong>
                    <br><small class="text-muted">En production, ce code est envoyé uniquement par email. Configurez MAHARA_SMTP_* dans le fichier .env.</small>
                </div>
<?php endif; ?>
                <!-- Étape ② : demander un code (formulaire séparé : pas de Face ID ici) -->
                <form id="form-envoi-code" action="index.php?page=payer&amp;id_candidature=<?= (int) $candidature['id_candidature'] ?>" method="post" style="margin-bottom:22px">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                    <input type="hidden" name="action" value="envoyer_code">
                    <input type="hidden" name="mode_paiement" value="<?= e($modeChoisi) ?>">
                    <button type="submit" class="btn btn-outline">✉️ Recevoir un code par email</button>
                    <small class="form-help" style="display:block;margin-top:6px">
                        Code valable <?= (int) App\Models\PaiementOtp::VALIDITE_MINUTES ?> minutes, utilisable une fois.
                        Après <?= (int) App\Models\PaiementOtp::TENTATIVES_MAX ?> codes faux, les paiements sont bloqués <?= (int) App\Models\PaiementOtp::BLOCAGE_MINUTES ?> minutes.
                    </small>
                </form>
<?php endif; ?>

            <form id="form-paiement"
                  action="index.php?page=payer&amp;id_candidature=<?= (int) $candidature['id_candidature'] ?>"
                  method="post" novalidate<?php if (!empty($avecBiometrie)): ?>
                  data-biometrie="paiement-<?= (int) $candidature['id_candidature'] ?>" data-biometrie-mode="<?= e($modeBiometrie ?? 'cle') ?>" data-csrf="<?= e($csrfToken ?? '') ?>"<?php endif; ?>>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                    <!-- action en champ caché : la confirmation Face ID renvoie le formulaire par form.submit() (sans le nom du bouton) -->
                    <input type="hidden" name="action" value="payer">
                    <!-- Idempotence : le même formulaire envoyé deux fois (double clic, F5) ne crée qu'un seul paiement -->
                    <input type="hidden" name="jeton" value="<?= e($jeton) ?>">

                <h4 style="margin-bottom:12px">① Mode de paiement</h4>

                <div class="pay-options">
<?php foreach ([
    'carte'    => ['Carte bancaire (simulation)', 'Paiement de démonstration Mahara.'],
    'virement' => ['Virement', 'Simulation d\'un paiement par virement.'],
    'especes'  => ['Espèces', 'Simulation d\'un paiement en espèces.'],
] as $valeur => [$titreMode, $texteMode]): ?>
                    <label class="role-option<?= $modeChoisi === $valeur ? ' selected' : '' ?>">
                        <span class="top">
                            <strong><?= $e($titreMode) ?></strong>
                            <input type="radio" name="mode_paiement" value="<?= $e($valeur) ?>"<?= $modeChoisi === $valeur ? ' checked' : '' ?>>
                        </span>
                        <span><?= $e($texteMode) ?></span>
                    </label>
<?php endforeach; ?>
                </div>

                <!-- Étape ③ : code OTP reçu par email -->
                <div class="form-group" style="margin-top:20px">
                    <label for="code-otp"><strong>③ Code de confirmation reçu par email</strong></label>
                    <input id="code-otp" name="code_otp" class="form-control" inputmode="numeric" autocomplete="one-time-code"
                           maxlength="<?= (int) App\Models\PaiementOtp::LONGUEUR ?>" placeholder="123456"
                           style="max-width:200px;font-size:20px;letter-spacing:6px"<?= (!$otpDisponible || $bloqueJusqua) ? ' disabled' : '' ?>>
                    <small class="form-erreur" data-erreur="code_otp" role="alert"></small>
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
                    <button type="submit" class="btn btn-primary"<?= (!$otpDisponible || $bloqueJusqua) ? ' disabled' : '' ?>>
                        <?= !empty($avecBiometrie) ? '👆 ' : '🔐 ' ?>Confirmer le paiement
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
            </div>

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
