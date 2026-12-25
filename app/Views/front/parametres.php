<?php
/**
 * Vue : page « Paramètres » (front office, visiteurs et membres connectés).
 * Reçoit : $themes, $tailles, $options, $devises, $langues, $langue (réglages d'affichage)
 *          $user, $infos, $erreurs, $succes, $secret2fa, $lien2fa, $villes, $mdpMin (sécurité du compte), $csrfToken
 *  - Apparence, devise, accessibilité : le formulaire n'est pas envoyé au serveur, assets/js/parametres.js
 *    applique et enregistre chaque choix dans le navigateur dès qu'il change (même réglage dans le back office).
 *  - Langue : liens vers index.php?page=langue (cookie lu par le serveur, textes dans app/lang).
 *  - Sécurité du compte (membre connecté) : ville, mot de passe, double authentification, clés d'accès,
 *    Face ID par caméra, statut organisme : formulaires envoyés à ParametresController (jeton CSRF).
 */
use App\Models\Totp;

$pageTitle   = 'Mahara | ' . t('param.titre');
$currentPage = 'parametres';
$villeActuelle = $infos ? \App\Models\Tunisie::cle($infos['ville'] ?? '') : '';
$icones = [
    'clair'  => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    'sombre' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
    'auto'   => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8"/><path d="M12 16v4"/>',
];
?>
<!DOCTYPE html>
<html lang="<?= e($langue) ?>">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body>
<?php if (!empty($_GET['embed'])): /* Fenêtre de réglages (overlay) : apparence seule, sans barre de navigation */ ?>
<?php $fr = langue() === 'fr'; ?>
<main class="rf-contenu">
    <form id="form-parametres" class="rf-form" action="index.php?page=parametres" method="post" novalidate>
        <h2 class="rf-titre"><?= e(t('param.apparence')) ?></h2>
        <fieldset class="rf-groupe">
            <legend><?= e(t('param.theme')) ?></legend>
<?php foreach ($themes as $valeur => [$libelle, $description]): ?>
            <label class="rf-option">
                <input type="radio" name="theme" value="<?= e($valeur) ?>"<?= $valeur === 'clair' ? ' checked' : '' ?>>
                <span class="rf-option-titre"><?= e($libelle) ?></span>
                <span class="rf-option-desc"><?= e($description) ?></span>
            </label>
<?php endforeach; ?>
        </fieldset>
        <a class="rf-lien" href="index.php?page=parametres" target="_top"><?= $fr ? 'Tous les comptes et la sécurité' : 'All accounts and security' ?></a>
    </form>
</main>
</body>
</html>
<?php return; ?>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <!-- ========== Contenu spécifique de la page : début ========== -->

    <!-- Header Start -->
    <section class="page-header">
        <div class="container">
            <ol class="breadcrumb"><li><a href="index.php?page=accueil"><?= e(t('nav.accueil')) ?></a></li><li><?= e(t('param.titre')) ?></li></ol>
            <h1><?= e(t('param.titre')) ?></h1>
            <p><?= e(t('param.sous_titre')) ?></p>
        </div>
    </section>
    <!-- Header End -->


    <!-- Paramètres Start -->
    <section class="section">
        <div class="container">
            <noscript><p class="alert alert-danger"><?= e(t('param.noscript')) ?></p></noscript>
<?php if ($succes): ?>
            <div class="alert alert-success" role="status"><?= e($succes) ?></div>
<?php endif; ?>
<?php foreach ($erreurs as $erreur): ?>
            <div class="alert alert-danger" role="alert"><?= e($erreur) ?></div>
<?php endforeach; ?>

            <div class="param-disposition">
                <form id="form-parametres" class="card" action="index.php?page=parametres" method="post" novalidate
                      data-msg-enregistre="<?= e(t('param.msg_enregistre')) ?>" data-msg-defaut="<?= e(t('param.msg_defaut')) ?>"
                      data-msg-sombre="<?= e(t('param.msg_appareil_sombre')) ?>" data-msg-clair="<?= e(t('param.msg_appareil_clair')) ?>">

                    <!-- ---------- Apparence ---------- -->
                    <div class="param-bloc">
                        <h3><?= e(t('param.apparence')) ?></h3>
                        <p><?= e(t('param.apparence_texte')) ?></p>

                        <fieldset class="param-groupe">
                            <legend><?= e(t('param.theme')) ?></legend>
                            <div class="param-tuiles">
<?php foreach ($themes as $valeur => [$libelle, $description]): ?>
                                <label class="param-tuile">
                                    <input type="radio" name="theme" value="<?= e($valeur) ?>"<?= $valeur === 'clair' ? ' checked' : '' ?>>
                                    <span class="param-tuile-corps">
                                        <span class="param-mini param-mini-<?= e($valeur) ?>" aria-hidden="true"><span></span><span></span><span></span></span>
                                        <span class="param-tuile-titre"><span style="display:flex;align-items:center;gap:6px"><svg class="icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" style="width:18px;height:18px"><?= $icones[$valeur] ?></svg><?= e($libelle) ?></span><span class="param-coche" aria-hidden="true">&#10003;</span></span>
                                        <span class="param-tuile-desc"><?= e($description) ?></span>
                                    </span>
                                </label>
<?php endforeach; ?>
                            </div>
                            <small class="param-theme-actuel" data-theme-actuel aria-live="polite"></small>
                        </fieldset>

                        <fieldset class="param-groupe">
                            <legend><?= e(t('param.taille')) ?></legend>
                            <div class="param-tuiles">
<?php foreach ($tailles as $valeur => [$libelle, $pourcentage]): ?>
                                <label class="param-tuile">
                                    <input type="radio" name="texte" value="<?= e($valeur) ?>"<?= $valeur === 'normal' ? ' checked' : '' ?>>
                                    <span class="param-tuile-corps">
                                        <span class="param-taille-exemple param-taille-<?= e($valeur) ?>" aria-hidden="true">Aa</span>
                                        <span class="param-tuile-titre"><?= e($libelle) ?><span class="param-coche" aria-hidden="true">&#10003;</span></span>
                                        <span class="param-tuile-desc"><?= e($pourcentage) ?></span>
                                    </span>
                                </label>
<?php endforeach; ?>
                            </div>
                        </fieldset>
                    </div>

                    <!-- ---------- Langue et devise ---------- -->
                    <div class="param-bloc">
                        <h3><?= e(t('param.langue_devise')) ?></h3>

                        <div class="param-groupe" role="group" aria-labelledby="titre-langue">
                            <span class="param-legende" id="titre-langue"><?= e(t('param.langue')) ?></span>
                            <div class="param-langues">
<?php foreach ($langues as $code => $nom): ?>
                                <a href="index.php?page=langue&amp;l=<?= e($code) ?>&amp;retour=parametres" class="param-langue" lang="<?= e($code) ?>"<?= $code === $langue ? ' aria-current="true"' : '' ?>>
                                    <span class="param-langue-code" aria-hidden="true"><?= e(strtoupper($code)) ?></span><?= e($nom) ?><span class="param-coche" aria-hidden="true">&#10003;</span>
                                </a>
<?php endforeach; ?>
                            </div>
                            <small class="param-aide"><?= e(t('param.langue_aide')) ?></small>
                        </div>

                        <fieldset class="param-groupe">
                            <legend><?= e(t('param.devise')) ?></legend>
                            <div class="param-tuiles">
<?php foreach ($devises as $code => $symbole): ?>
                                <label class="param-tuile">
                                    <input type="radio" name="devise" value="<?= e($code) ?>"<?= $code === 'TND' ? ' checked' : '' ?>>
                                    <span class="param-tuile-corps">
                                        <span class="param-taille-exemple" aria-hidden="true"><?= e($symbole) ?></span>
                                        <span class="param-tuile-titre"><?= e($code) ?><span class="param-coche" aria-hidden="true">&#10003;</span></span>
                                        <span class="param-tuile-desc"><?= e(t('param.devise.' . $code)) ?></span>
                                    </span>
                                </label>
<?php endforeach; ?>
                            </div>
                            <small class="param-aide"><?= e(t('param.devise_exemple')) ?> <strong><?= prix(150) ?></strong>. <?= e(t('param.devise_aide')) ?></small>
                        </fieldset>
                    </div>

                    <!-- ---------- Accessibilité ---------- -->
                    <div class="param-bloc">
                        <h3><?= e(t('param.accessibilite')) ?></h3>
                        <p><?= e(t('param.accessibilite_texte')) ?></p>
                        <div class="param-options">
<?php foreach ($options as $nom => [$valeur, $libelle, $description]): ?>
                            <label class="param-option" for="param-<?= e($nom) ?>">
                                <span><strong><?= e($libelle) ?></strong><small id="param-<?= e($nom) ?>-aide"><?= e($description) ?></small></span>
                                <input id="param-<?= e($nom) ?>" class="param-interrupteur" type="checkbox" role="switch" name="<?= e($nom) ?>" value="<?= e($valeur) ?>" aria-describedby="param-<?= e($nom) ?>-aide">
                            </label>
<?php endforeach; ?>
                        </div>
                    </div>

                    <div class="param-actions">
                        <button type="button" class="btn btn-outline btn-sm" data-reinitialiser><?= e(t('param.reinitialiser')) ?></button>
                        <span id="parametres-statut" class="param-statut" role="status" aria-live="polite"></span>
                        <p class="param-note"><?= e(t('param.note_auto')) ?></p>
                    </div>
                </form>

                <!-- ---------- Aperçu : change en direct avec les réglages ---------- -->
                <aside class="card param-apercu" aria-labelledby="titre-apercu">
                    <h3 id="titre-apercu"><?= e(t('param.apercu')) ?></h3>
                    <p><?= e(t('param.apercu_texte')) ?></p>
                    <div class="param-apercu-carte">
                        <h4><?= e(t('param.apercu_poste')) ?></h4>
                        <p><?= e(t('param.apercu_desc')) ?> <a href="index.php?page=offres"><?= e(t('param.apercu_voir')) ?></a></p>
                        <p class="param-apercu-discret"><?= str_replace('{prix}', prix(1200), e(t('param.apercu_meta'))) ?></p>
                        <div class="param-apercu-boutons">
                            <span class="btn btn-primary btn-sm" aria-hidden="true"><?= e(t('param.apercu_postuler')) ?></span>
                            <a href="index.php?page=accueil" class="btn btn-outline btn-sm"><?= e(t('param.apercu_retour')) ?></a>
                        </div>
                    </div>
                </aside>
            </div>

            <!-- ---------- Sécurité du compte (cartes de la version intégrée, styles dans metiers.css) ---------- -->
            <div id="securite" class="param-securite">
                <h2><?= e(t('param.securite')) ?></h2>
                <p><?= e(t('param.securite_texte')) ?></p>
                <div class="param-grille">
<?php if ($user === null): ?>
                <div class="card param-carte">
                    <p><?= e(t('param.securite_visiteur')) ?></p>
                    <a class="btn btn-primary" href="index.php?page=connexion&amp;redirect=parametres"><?= e(t('nav.connexion')) ?></a>
                </div>
<?php elseif ($infos !== null): ?>
                <!-- Ville + mot de passe -->
                <div class="card param-carte">
                    <h2>🔑 <?= e(t('param.compte')) ?></h2>
                    <p><?= e(t('param.connecte_en_tant')) ?> <strong><?= e($user['email']) ?></strong></p>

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
                    <p>1. Dans <strong>Google Authenticator</strong> (ou Microsoft Authenticator), ajoutez un compte avec cette clé :</p>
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
                    <p>Protégez votre compte : même avec votre mot de passe, personne ne peut se connecter sans le code de votre téléphone.</p>
                    <form method="post" action="index.php?page=parametres">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="2fa_preparer">
                        <button type="submit" class="btn btn-primary btn-sm">Activer la double authentification</button>
                    </form>
<?php endif; ?>

                    <h2 style="margin-top:24px">👆 <?= e(t('param.cles')) ?></h2>
                    <p>Confirmez vos paiements avec le visage ou l'empreinte de votre appareil. Votre visage ne quitte jamais l'appareil : Mahara ne reçoit qu'une signature.</p>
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
                    <p>Connectez-vous et confirmez vos paiements avec votre visage, grâce à la webcam (pas besoin de Windows Hello). La vidéo reste sur votre ordinateur : Mahara garde seulement une empreinte de 128 nombres, jamais de photo. Votre mot de passe reste toujours utilisable.</p>
<?php if (!empty($infos['visage'])): ?>
                    <form method="post" action="index.php?page=parametres" class="param-ligne">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="visage_supprimer">
                        <span>✅ <strong>Face ID activé</strong><small>Depuis le <?= e(dateFr($infos['visage']['date_creation'])) ?><?= $infos['visage']['derniere_utilisation'] ? ' · dernière utilisation le ' . e(dateFr($infos['visage']['derniere_utilisation'])) : '' ?></small></span>
                        <button type="submit" class="btn btn-outline btn-sm" data-confirm="Supprimer votre visage de Mahara ?">Supprimer</button>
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
                    <p><span class="badge badge-red">Demande refusée</span> Vous pouvez refaire une demande avec plus de précisions.</p>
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
        </div>
    </section>
    <!-- Paramètres End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
    <script src="app/Views/front/assets/js/webauthn.js"></script>
    <script src="app/Views/front/assets/js/visage.js"></script>
</body>

</html>
