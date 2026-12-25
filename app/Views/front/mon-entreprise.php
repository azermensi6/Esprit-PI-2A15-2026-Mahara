<?php
/**
 * Vue : l'entreprise du recruteur connecté et ses offres (front office, module P3).
 * Reçoit : $entreprise (?Entreprise), $offres (OffreEmploi[]), $etapes (EntrepriseController::etapesRecruteur),
 *          $old, $errors, $statuts, $types, $flash, $csrfToken
 * Validation JavaScript : assets/js/validation.js (formulaire #form-entreprise).
 */
$pageTitle   = 'Mahara | Mon entreprise';
$currentPage = 'mon-entreprise';
$badges = ['en_attente' => 'badge-orange', 'verifiee' => 'badge-green', 'refusee' => 'badge-red'];
$err    = fn(string $champ) => '<small data-erreur="' . $champ . '" style="color:#a61b1b;font-weight:600">'
    . (isset($errors[$champ]) ? e($errors[$champ]) : '') . '</small>';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
<link rel="stylesheet" href="app/Views/front/assets/css/recrutement.css">
</head>

<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <!-- ========== Contenu spécifique de la page : début ========== -->

    <!-- Header Start -->
    <?php if ($entreprise === null): ?>
    <section class="page-header">
        <div class="container">
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li>Mon entreprise</li></ol>
            <h1>Mon entreprise</h1>
            <p>Les informations de votre entreprise, affichées sur chacune de vos offres.</p>
        </div>
    </section>
    <?php else: ?>
    <!-- Bandeau profil : mêmes couleurs que la fiche publique de l'entreprise (entreprise.php) -->
    <section class="page-header bandeau-entreprise">
        <div class="container">
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li>Mon entreprise</li></ol>
            <div class="entete-entreprise">
                <?php $logoNom = $entreprise->getNom(); $logoFichier = $entreprise->getLogo(); $logoTaille = 104; require __DIR__ . '/logo-entreprise.php'; ?>
                <div>
                    <span class="surtitre">Mon entreprise</span>
                    <h1><?= e($entreprise->getNom()) ?></h1>
                    <p><?= e($entreprise->getSecteur() ?? 'Secteur non précisé') ?><?= $entreprise->getVille() !== null ? ' · ' . e($entreprise->getVille()) : '' ?></p>
                    <div class="entete-actions">
                        <span class="badge <?= $badges[$entreprise->getStatut()] ?? '' ?>"><?= $entreprise->getStatut() === 'verifiee' ? '&#10003; ' : '' ?><?= e($statuts[$entreprise->getStatut()] ?? $entreprise->getStatut()) ?></span>
                        <a href="index.php?page=entreprise&amp;id=<?= $entreprise->getId() ?>" class="btn btn-sm btn-bandeau">Voir ma fiche publique <span class="fleche" aria-hidden="true">&rarr;</span></a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>
    <!-- Header End -->


    <!-- Form Start -->
    <section class="section">
        <div class="container">
            <?php if (!empty($flash)): ?>
                <p role="alert" style="max-width:820px;margin:0 auto 20px;border-radius:10px;padding:10px 14px;font-weight:600;<?= $flash['type'] === 'success' ? 'background:#e7f6ec;color:#1e7a43' : 'background:#fdecec;color:#a61b1b' ?>"><?= e($flash['message']) ?></p>
            <?php endif; ?>

            <!-- Les étapes du recruteur : où il en est, et les règles à connaître -->
            <div class="card form-card etapes-recruteur" style="margin-bottom:28px">
                <h3 class="visually-hidden">Vos étapes</h3>
                <ol class="etapes-liste">
<?php foreach ($etapes as $n => $etape): ?>
                    <li class="etape etape-<?= e($etape['etat']) ?>"<?= $etape['etat'] === 'en_cours' || $etape['etat'] === 'bloquee' ? ' aria-current="step"' : '' ?>>
                        <span class="etape-pastille" aria-hidden="true"><?= $etape['etat'] === 'faite' ? '&#10003;' : ($etape['etat'] === 'bloquee' ? '!' : $n + 1) ?></span>
                        <span class="etape-texte"><strong><?= e($etape['titre']) ?></strong><small><?= e($etape['texte']) ?></small></span>
                    </li>
<?php endforeach; ?>
                </ol>
                <p class="etapes-regles">Bon à savoir : <?= App\Controllers\OffreController::MAX_OFFRES_ACTIVES ?> offres actives au maximum · une offre reste en ligne <?= App\Controllers\OffreController::DUREE_MAX_JOURS ?> jours au maximum · changer le nom d'une entreprise vérifiée la renvoie en vérification.</p>
            </div>

            <form id="form-entreprise" class="card form-card" action="index.php?page=mon-entreprise" method="post" enctype="multipart/form-data" novalidate style="margin-bottom:28px">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div style="margin-bottom:20px">
                    <h3><?= $entreprise === null ? 'Enregistrer mon entreprise' : 'Modifier les informations' ?></h3>
                </div>
                <?php if ($entreprise === null): ?>
                    <p class="text-muted" style="margin-bottom:16px">Vous n'avez pas encore d'entreprise. Enregistrez-la : l'équipe Mahara la vérifie, puis vos offres deviennent visibles.</p>
                <?php elseif ($entreprise->getStatut() === 'en_attente'): ?>
                    <p class="text-muted" style="margin-bottom:16px">Votre entreprise est en cours de vérification : vos offres seront visibles dès qu'elle sera validée.</p>
                <?php elseif ($entreprise->getStatut() === 'refusee'): ?>
                    <p style="margin-bottom:16px;color:#a61b1b;font-weight:600">Votre entreprise a été refusée. Corrigez ses informations et enregistrez-les : elle repassera en vérification.</p>
                <?php endif; ?>
                <div class="form-grid">
                    <!-- Métier avancé : logo de l'entreprise (PNG, JPG ou WEBP, 2 Mo maximum) -->
                    <div class="form-group full champ-logo">
                        <label for="logo">Logo de l'entreprise <span class="text-muted">(facultatif)</span></label>
                        <div class="zone-logo">
                            <div class="apercu-logo" data-apercu-logo>
                                <?php $logoNom = $old['nom'] !== '' ? $old['nom'] : 'Mon entreprise'; $logoFichier = $entreprise?->getLogo(); $logoTaille = 72; require __DIR__ . '/logo-entreprise.php'; ?>
                            </div>
                            <div class="zone-logo-champs">
                                <input id="logo" name="logo" type="file" class="form-control" accept="image/png,image/jpeg,image/webp" data-taille-max="<?= App\Controllers\EntrepriseController::LOGO_TAILLE_MAX ?>">
                                <span class="form-help">PNG, JPG ou WEBP · 2 Mo maximum. Sans logo, le rond avec les initiales est affiché.</span>
                                <?php if ($entreprise?->getLogo() !== null): ?>
                                    <label class="case-logo"><input type="checkbox" name="supprimer_logo" value="1"> Supprimer le logo actuel</label>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?= $err('logo') ?>
                    </div>
                    <div class="form-group full">
                        <label for="nom">Nom de l'entreprise</label>
                        <input id="nom" name="nom" type="text" class="form-control" maxlength="100" value="<?= e($old['nom']) ?>">
                        <?= $err('nom') ?>
                    </div>
                    <div class="form-group">
                        <label for="secteur">Secteur</label>
                        <input id="secteur" name="secteur" type="text" class="form-control" maxlength="60" placeholder="Ex. Marketing digital" value="<?= e($old['secteur']) ?>">
                        <?= $err('secteur') ?>
                    </div>
                    <div class="form-group">
                        <label for="ville">Ville</label>
                        <select id="ville" name="ville" class="form-control">
                            <option value="">-- Choisissez une ville --</option>
                            <?php foreach (['Ariana', 'Béja', 'Ben Arous', 'Bizerte', 'Gabès', 'Gafsa', 'Jendouba', 'Kairouan', 'Kasserine', 'Kébili', 'Le Kef', 'Mahdia', 'La Manouba', 'Médenine', 'Monastir', 'Nabeul', 'Sfax', 'Sidi Bouzid', 'Siliana', 'Sousse', 'Tataouine', 'Tozeur', 'Tunis', 'Zaghouan'] as $ville): ?>
                                <option value="<?= e($ville) ?>"<?= $old['ville'] === $ville ? ' selected' : '' ?>><?= e($ville) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $err('ville') ?>
                    </div>
                    <div class="form-group full">
                        <label for="site">Site web</label>
                        <input id="site" name="site_web" type="url" class="form-control" maxlength="255" placeholder="https://..." value="<?= e($old['site_web']) ?>">
                        <?= $err('site_web') ?>
                        <?php if ($entreprise !== null && $entreprise->getStatut() === 'verifiee'): ?>
                            <span class="form-help">Attention : changer le nom de l'entreprise la renvoie en vérification.</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="form-actions"><button type="submit" class="btn btn-primary"><?= $entreprise === null ? 'Enregistrer mon entreprise' : 'Enregistrer' ?></button></div>
            </form>

            <?php if ($entreprise !== null):
                // Règle métier : au maximum MAX_OFFRES_ACTIVES offres actives par entreprise
                $maxActives = App\Controllers\OffreController::MAX_OFFRES_ACTIVES;
                $nbActives  = count(array_filter($offres, fn($o) => !$o->estExpiree()));
                $restantes  = max(0, $maxActives - $nbActives);
            ?>
            <div class="section-head bloc-offres">
                <div><h2>Mes offres</h2><p><?= count($offres) ?> offre(s) publiée(s)</p></div>
                <!-- Places disponibles : une case par offre active possible, remplie quand elle est prise -->
                <div class="quota-offres<?= $restantes === 0 ? ' complet' : '' ?>">
                    <span class="quota-cases" aria-hidden="true"><?php for ($i = 0; $i < $maxActives; $i++): ?><span<?= $i < $nbActives ? ' class="prise"' : '' ?>></span><?php endfor; ?></span>
                    <span><strong><?= $nbActives ?> / <?= $maxActives ?></strong> offres actives</span>
                </div>
            </div>
            <div class="card table-card bloc-offres">
                <table class="data-table">
                    <thead><tr><th>Offre</th><th>Type</th><th>Date limite</th><th></th></tr></thead>
                    <tbody>
                        <?php if ($offres === []): ?>
                            <tr><td colspan="4" class="text-muted">Vous n'avez encore publié aucune offre.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($offres as $o): /** @var App\Models\OffreEmploi $o */ ?>
                        <tr>
                            <td><strong><a href="index.php?page=offre-detail&amp;id=<?= $o->getId() ?>"><?= e($o->getTitre()) ?></a></strong><small><?= e($o->getVille() ?? '—') ?> · <?= $o->getSalaire() === null ? e($o->getSalaireTexte()) : prix($o->getSalaire()) . ' / mois' ?></small><?php if ($o->isAccessible()): ?><span class="badge badge-accessible badge-mini" title="Poste accessible aux personnes en situation de handicap">&#9855; Poste accessible</span><?php endif; ?></td>
                            <td><span class="badge <?= $o->getTypeOffre() === 'stage' ? 'badge-orange' : '' ?>"><?= e($types[$o->getTypeOffre()] ?? $o->getTypeOffre()) ?></span></td>
                            <td class="nowrap"><?= e(dateFr($o->getDateLimite())) ?><?= $o->estExpiree() ? '<br><span class="badge badge-red badge-mini">Expirée</span>' : '' ?></td>
                            <td>
                                <div class="card-actions">
                                    <a href="index.php?page=publier-offre&amp;id=<?= $o->getId() ?>" class="btn btn-outline btn-sm">Modifier</a>
                                    <form method="post" action="index.php?page=mon-entreprise" style="display:inline">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="action" value="supprimer_offre">
                                        <input type="hidden" name="id_offre" value="<?= $o->getId() ?>">
                                        <button type="submit" class="btn btn-outline btn-sm btn-danger" data-confirm="Supprimer cette offre ?">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <!-- Ajouter une offre : à la fin de la liste, là où la nouvelle offre apparaîtra -->
                <?php if ($restantes > 0): ?>
                    <a href="index.php?page=publier-offre" class="ajout-offre">
                        <span class="ajout-plus" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24"><path d="M12 5v14"/><path d="M5 12h14"/></svg></span>
                        <span class="ajout-texte"><strong><?= $offres === [] ? 'Ajouter votre première offre' : 'Ajouter une offre' ?></strong><small>Il vous reste <?= $restantes ?> place<?= $restantes > 1 ? 's' : '' ?> sur <?= $maxActives ?>.</small></span>
                        <span class="fleche" aria-hidden="true">&rarr;</span>
                    </a>
                <?php else: ?>
                    <p class="ajout-offre complet">
                        <span class="ajout-plus" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></svg></span>
                        <span class="ajout-texte"><strong>Vos <?= $maxActives ?> places sont prises</strong><small>Supprimez une offre ou attendez qu'une offre expire pour en ajouter une autre.</small></span>
                    </p>
                <?php endif; ?>
            </div>

            <form method="post" action="index.php?page=mon-entreprise" style="max-width:820px;margin:28px auto 0;text-align:right">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="supprimer_entreprise">
                <button type="submit" class="btn btn-outline btn-sm btn-danger" data-confirm="Supprimer votre entreprise ET toutes ses offres ? Cette action est définitive.">Supprimer mon entreprise</button>
            </form>
            <?php endif; ?>
        </div>
    </section>
    <!-- Form End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
<script src="app/Views/front/assets/js/recrutement.js"></script>
</body>

</html>
