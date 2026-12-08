<?php
/**
 * Vue : panneau Paramètres (métier avancé). Ouvert aux visiteurs (préférences d'affichage)
 * et complété pour les membres (ville, mot de passe, double authentification, Face ID, organisme).
 * Reçoit : $user, $infos, $erreurs, $succes, $secret2fa, $lien2fa, $villes, $mdpMin, $langue, $csrfToken
 */
use App\Models\Totp;

$pageTitle   = 'Mahara | ' . t('param.titre');
$currentPage = 'parametres';
$villeActuelle = $infos ? \App\Models\Tunisie::cle($infos['ville'] ?? '') : '';
?>
<!DOCTYPE html>
<html lang="<?= e($langue) ?>">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <section class="section section-alt">
        <div class="container">
            <div class="section-head">
                <div>
                    <h1 style="font-size:clamp(32px,4vw,44px)"><?= e(t('param.titre')) ?></h1>
                    <p><?= e(t('param.sous_titre')) ?></p>
                </div>
            </div>

<?php if ($succes): ?>
            <div class="alert alert-success" role="status"><?= e($succes) ?></div>
<?php endif; ?>
<?php foreach ($erreurs as $erreur): ?>
            <div class="alert alert-danger" role="alert"><?= e($erreur) ?></div>
<?php endforeach; ?>

            <div class="param-grille">
                <!-- Apparence -->
                <div class="card param-carte">
                    <h2><?= e(t('param.apparence')) ?></h2>
                    <p><?= e(t('param.enregistre')) ?></p>
                    <div class="param-ligne">
                        <span class="param-libelle" id="lbl-theme"><?= e(t('param.theme')) ?></span>
                        <div class="param-choix" role="radiogroup" aria-labelledby="lbl-theme">
                            <input type="radio" name="theme" id="theme-clair" value="clair" data-pref="theme"><label for="theme-clair">☀️ <?= e(t('param.clair')) ?></label>
                            <input type="radio" name="theme" id="theme-sombre" value="sombre" data-pref="theme"><label for="theme-sombre">🌙 <?= e(t('param.sombre')) ?></label>
                            <input type="radio" name="theme" id="theme-systeme" value="systeme" data-pref="theme"><label for="theme-systeme">💻 <?= e(t('param.systeme')) ?></label>
                        </div>
                    </div>
                    <div class="param-ligne">
                        <span class="param-libelle" id="lbl-langue"><?= e(t('param.langue')) ?></span>
                        <div class="param-choix" aria-labelledby="lbl-langue">
                            <a class="btn btn-sm <?= $langue === 'fr' ? 'btn-dark' : 'btn-outline' ?>" href="index.php?page=langue&amp;l=fr&amp;retour=parametres" lang="fr" <?= $langue === 'fr' ? 'aria-current="true"' : '' ?>>Français</a>
                            <a class="btn btn-sm <?= $langue === 'en' ? 'btn-dark' : 'btn-outline' ?>" href="index.php?page=langue&amp;l=en&amp;retour=parametres" lang="en" <?= $langue === 'en' ? 'aria-current="true"' : '' ?>>English</a>
                        </div>
                    </div>
                    <div class="param-ligne">
                        <label for="pref-devise"><?= e(t('param.devise')) ?><small><?= e(t('param.devise_aide')) ?></small></label>
                        <select id="pref-devise" class="form-control" style="width:auto" data-pref="devise">
                            <option value="TND">Dinar (TND)</option>
                            <option value="EUR">Euro (€)</option>
                            <option value="USD">Dollar ($)</option>
                        </select>
                    </div>
                    <div class="param-ligne">
                        <span class="param-libelle">Exemple</span>
                        <strong><?= prix(150) ?></strong>
                    </div>
                </div>

                <!-- Accessibilité -->
                <div class="card param-carte">
                    <h2><?= e(t('param.accessibilite')) ?></h2>
                    <p><?= e(t('param.enregistre')) ?></p>
                    <div class="param-ligne">
                        <label for="pref-taille"><?= e(t('param.taille')) ?> : <span data-pref-sortie="taille">100 %</span></label>
                        <input id="pref-taille" type="range" min="90" max="130" step="10" data-pref="taille" style="width:160px">
                    </div>
<?php foreach (['contraste' => 'param.contraste', 'animations' => 'param.animations', 'dys' => 'param.dys', 'liens' => 'param.liens'] as $cle => $libelle): ?>
                    <div class="param-ligne">
                        <label for="pref-<?= $cle ?>"><?= e(t($libelle)) ?></label>
                        <span class="interrupteur"><input id="pref-<?= $cle ?>" type="checkbox" role="switch" data-pref="<?= $cle ?>"><span></span></span>
                    </div>
<?php endforeach; ?>
                </div>

<?php if ($user === null): ?>
                <div class="card param-carte">
                    <h2><?= e(t('param.securite')) ?></h2>
                    <p>Connecte-toi pour modifier ton mot de passe, activer la double authentification ou Face ID.</p>
                    <a class="btn btn-primary" href="index.php?page=connexion&amp;redirect=parametres"><?= e(t('nav.connexion')) ?></a>
                </div>
<?php elseif ($infos !== null): ?>
                <!-- Ville + mot de passe -->
                <div class="card param-carte">
                    <h2><?= e(t('param.securite')) ?></h2>
                    <p>Connecté en tant que <strong><?= e($user['email']) ?></strong></p>

                    <form method="post" action="index.php?page=parametres" class="param-ligne" style="flex-wrap:wrap">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="ville">
                        <label for="ville" style="flex:1;min-width:200px"><?= e(t('param.ville')) ?><small><?= e(t('param.ville_aide')) ?></small></label>
                        <div style="display:flex;gap:8px">
                            <select id="ville" name="ville" class="form-control" style="width:auto">
                                <option value="">—</option>
<?php foreach ($villes as $cle => $nom): ?>
                                <option value="<?= e($cle) ?>" <?= $cle === $villeActuelle ? 'selected' : '' ?>><?= e($nom) ?></option>
<?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-outline btn-sm">OK</button>
                        </div>
                    </form>

                    <form method="post" action="index.php?page=parametres" style="border-top:1px solid var(--border);padding-top:14px;margin-top:4px">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="mot_de_passe">
                        <h3 style="font-size:17px;margin-bottom:10px"><?= e(t('param.mdp')) ?></h3>
                        <div class="form-group" style="margin-bottom:10px"><label for="mdp_actuel"><?= e(t('param.mdp_actuel')) ?></label><input id="mdp_actuel" name="mdp_actuel" type="password" class="form-control" autocomplete="current-password" required></div>
                        <div class="form-group" style="margin-bottom:10px"><label for="mdp_nouveau"><?= e(t('param.mdp_nouveau')) ?> (<?= (int) $mdpMin ?>+)</label><input id="mdp_nouveau" name="mdp_nouveau" type="password" class="form-control" autocomplete="new-password" minlength="<?= (int) $mdpMin ?>" required></div>
                        <div class="form-group" style="margin-bottom:14px"><label for="mdp_confirmation"><?= e(t('param.mdp_confirmation')) ?></label><input id="mdp_confirmation" name="mdp_confirmation" type="password" class="form-control" autocomplete="new-password" required></div>
                        <button type="submit" class="btn btn-primary btn-sm"><?= e(t('param.mdp_bouton')) ?></button>
                    </form>
                </div>

                <!-- Double authentification + Face ID -->
                <div class="card param-carte">
                    <h2>🔐 <?= e(t('param.2fa')) ?></h2>
<?php if ((int) $infos['totp_actif'] === 1): ?>
                    <p><span class="badge badge-green">Activée</span> Un code Google Authenticator est demandé à chaque connexion.</p>
                    <form method="post" action="index.php?page=parametres" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="2fa_desactiver">
                        <div class="form-group" style="flex:1;min-width:160px"><label for="code-off">Code actuel pour désactiver</label><input id="code-off" name="code" class="form-control" inputmode="numeric" maxlength="7" autocomplete="one-time-code" required></div>
                        <button type="submit" class="btn btn-outline btn-sm">Désactiver</button>
                    </form>
<?php elseif ($secret2fa): ?>
                    <p>1. Dans <strong>Google Authenticator</strong> (ou Microsoft Authenticator), ajoute un compte avec cette clé :</p>
                    <p class="code-secret" id="secret-2fa"><?= e(Totp::formater($secret2fa)) ?></p>
                    <p style="display:flex;gap:8px;flex-wrap:wrap;margin:8px 0 14px">
                        <button type="button" class="btn btn-outline btn-sm" data-copier="#secret-2fa">Copier la clé</button>
                        <a class="btn btn-outline btn-sm" href="<?= e($lien2fa) ?>">Ouvrir l'application (sur téléphone)</a>
                    </p>
                    <form method="post" action="index.php?page=parametres" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="2fa_activer">
                        <div class="form-group" style="flex:1;min-width:160px"><label for="code-on">2. Code affiché par l'application</label><input id="code-on" name="code" class="form-control" inputmode="numeric" maxlength="7" autocomplete="one-time-code" required></div>
                        <button type="submit" class="btn btn-primary btn-sm">Activer</button>
                    </form>
                    <form method="post" action="index.php?page=parametres" style="margin-top:8px">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="2fa_annuler">
                        <button type="submit" class="btn btn-sm" style="background:none;border:0;color:var(--muted);padding:0">Annuler</button>
                    </form>
<?php else: ?>
                    <p>Protège ton compte : même avec ton mot de passe, personne ne peut se connecter sans le code de ton téléphone.</p>
                    <form method="post" action="index.php?page=parametres">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="2fa_preparer">
                        <button type="submit" class="btn btn-primary btn-sm">Activer la double authentification</button>
                    </form>
<?php endif; ?>

                    <h2 style="margin-top:24px">👆 <?= e(t('param.cles')) ?></h2>
                    <p>Confirme tes paiements avec le visage ou l'empreinte de ton appareil. Ton visage ne quitte jamais l'appareil : Mahara ne reçoit qu'une signature.</p>
<?php foreach ($infos['cles'] as $cle): ?>
                    <form method="post" action="index.php?page=parametres" class="param-ligne">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="cle_supprimer">
                        <input type="hidden" name="id_cle" value="<?= (int) $cle['id_cle'] ?>">
                        <span>🔑 <strong><?= e($cle['nom']) ?></strong><small>Ajoutée le <?= e(dateFr($cle['date_creation'])) ?></small></span>
                        <button type="submit" class="btn btn-outline btn-sm" data-confirm="Supprimer cette clé d'accès ?">Supprimer</button>
                    </form>
<?php endforeach; ?>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;margin-top:10px">
                        <div class="form-group" style="flex:1;min-width:160px"><label for="nom-cle">Nom de l'appareil</label><input id="nom-cle" class="form-control" maxlength="60" value="Mon ordinateur"></div>
                        <button type="button" class="btn btn-primary btn-sm" data-webauthn-ajouter data-csrf="<?= e($csrfToken) ?>">Ajouter cet appareil</button>
                    </div>
                    <p class="text-muted" data-webauthn-statut role="status" style="margin-top:8px;font-size:14px"></p>

                    <!-- Métier avancé : Face ID par caméra (sans Windows Hello) -->
                    <h2 style="margin-top:24px" id="face-id">🙂 Face ID par caméra</h2>
                    <p>Connecte-toi et confirme tes paiements avec ton visage, grâce à la webcam (pas besoin de Windows Hello). La vidéo reste sur ton ordinateur : Mahara garde seulement une empreinte de 128 nombres, jamais de photo. Ton mot de passe reste toujours utilisable.</p>
<?php if (!empty($infos['visage'])): ?>
                    <form method="post" action="index.php?page=parametres" class="param-ligne">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="visage_supprimer">
                        <span>✅ <strong>Face ID activé</strong><small>Depuis le <?= e(dateFr($infos['visage']['date_creation'])) ?><?= $infos['visage']['derniere_utilisation'] ? ' · dernière utilisation le ' . e(dateFr($infos['visage']['derniere_utilisation'])) : '' ?></small></span>
                        <button type="submit" class="btn btn-outline btn-sm" data-confirm="Supprimer ton visage de Mahara ?">Supprimer</button>
                    </form>
<?php endif; ?>
                    <div class="form-group" style="margin-top:10px">
                        <label for="visage-mdp">Mot de passe actuel</label>
                        <input id="visage-mdp" type="password" class="form-control" autocomplete="current-password" style="max-width:320px">
                    </div>
                    <label class="check" style="font-weight:600;margin:8px 0 12px"><input type="checkbox" id="visage-consentement"> J'accepte que Mahara enregistre une empreinte numérique de mon visage pour m'identifier. Je peux la supprimer à tout moment.</label>
                    <button type="button" class="btn btn-primary btn-sm" data-visage-activer data-csrf="<?= e($csrfToken) ?>"><?= !empty($infos['visage']) ? 'Réenregistrer mon visage' : 'Activer Face ID avec la caméra' ?></button>
                    <p class="text-muted" data-visage-statut role="status" style="margin-top:8px;font-size:14px"></p>
                </div>

<?php if ($user['role'] === 'client'): ?>
                <!-- Statut organisme (missions citoyennes) -->
                <div class="card param-carte">
                    <h2>🏛️ Municipalité ou association</h2>
                    <p>Un organisme vérifié peut publier des <strong>missions citoyennes</strong> bénévoles, qui rapportent des points et le badge « Citoyen engagé » aux étudiants.</p>
<?php if ($infos['organisme'] === 'verifie'): ?>
                    <p><span class="badge badge-green">Organisme vérifié</span> <?= e($infos['nom_organisme']) ?></p>
<?php elseif ($infos['organisme'] === 'demande'): ?>
                    <p><span class="badge badge-orange">Demande en cours</span> <?= e($infos['nom_organisme']) ?></p>
<?php else: ?>
<?php if ($infos['organisme'] === 'refuse'): ?>
                    <p><span class="badge badge-red">Demande refusée</span> Tu peux refaire une demande avec plus de précisions.</p>
<?php endif; ?>
                    <form method="post" action="index.php?page=parametres" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="organisme">
                        <div class="form-group" style="flex:1;min-width:200px"><label for="nom_organisme">Nom officiel</label><input id="nom_organisme" name="nom_organisme" class="form-control" maxlength="120" placeholder="Ex. Municipalité de Bizerte" required></div>
                        <button type="submit" class="btn btn-primary btn-sm">Demander la vérification</button>
                    </form>
<?php endif; ?>
                </div>
<?php endif; ?>
<?php endif; ?>
            </div>
        </div>
    </section>
    <p class="param-ok" data-pref-ok hidden role="status">✓ <?= e(t('param.enregistre')) ?></p>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
    <script src="app/Views/front/assets/js/webauthn.js"></script>
    <script src="app/Views/front/assets/js/visage.js"></script>
</body>

</html>
