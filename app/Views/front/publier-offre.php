<?php
/**
 * Vue : publier / modifier une offre d'emploi (front office, recruteur, module P3).
 * Reçoit : $id, $old, $errors, $types, $entreprise (Entreprise), $statuts, $minDate, $maxDate, $csrfToken,
 *          $qualite (règles du score de qualité, OffreController::reglesQualite)
 * Validation JavaScript : assets/js/validation.js (formulaire #form-offre).
 * Métier avancé : score de qualité en direct pendant la saisie (assets/js/qualite-offre.js).
 */
$pageTitle   = 'Mahara | ' . ($id > 0 ? 'Modifier mon offre' : 'Publier une offre');
$currentPage = 'publier-offre';
$action = 'index.php?page=publier-offre' . ($id > 0 ? '&id=' . $id : '');
$err    = fn(string $champ) => '<small data-erreur="' . $champ . '" style="color:#a61b1b;font-weight:600">'
    . (isset($errors[$champ]) ? e($errors[$champ]) : '') . '</small>';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
<link rel="stylesheet" href="app/Views/front/assets/css/recrutement.css">
<script src="app/Views/front/assets/js/recrutement-theme.js"></script>
<style>
.dp{position:relative}
.dp-champ{display:flex;align-items:center;justify-content:space-between;width:100%;min-height:48px;height:48px;box-sizing:border-box;padding:12px 14px;text-align:left;cursor:pointer;font:inherit;font-size:16px;background:var(--white);color:var(--navy);border:1px solid #B9C5D6;border-radius:12px}
.dp-champ:focus-visible,.dp-champ[aria-expanded="true"]{outline:none;border-color:var(--orange);box-shadow:0 0 0 3px var(--orange-light)}
.dp-texte{color:var(--navy);font-weight:600}
.dp-texte.dp-vide{color:var(--muted);font-weight:500}
.dp-icone{width:20px;height:20px;color:var(--orange);flex-shrink:0}
.dp-panneau{--dp-bg:#ffffff;--dp-txt:#1C2C48;position:absolute;top:calc(100% + 8px);left:0;z-index:50;width:300px;max-width:calc(100vw - 32px);padding:14px;background:var(--dp-bg);color:var(--dp-txt);border:1px solid var(--border);border-radius:16px;box-shadow:0 12px 30px rgba(0,0,0,.18)}
html[data-theme="sombre"] .dp-panneau{--dp-bg:#1C335F;--dp-txt:#E6EDF8;box-shadow:0 12px 30px rgba(0,0,0,.45)}
.dp-entete{display:flex;align-items:center;gap:8px;margin-bottom:10px}
.dp-titre{flex:1;text-align:center;font-weight:800;font-size:16px;color:var(--dp-txt)}
.dp-nav{width:34px;height:34px;border-radius:999px;border:1px solid rgba(127,140,165,.35);background:transparent;color:var(--dp-txt);font-size:20px;line-height:1;cursor:pointer}
.dp-nav:hover{background:var(--orange);border-color:var(--orange);color:#1C335F}
.dp-grille{display:grid;grid-template-columns:repeat(7,1fr);gap:4px}
.dp-jour-nom{text-align:center;font-size:12px;font-weight:700;opacity:.65;padding:4px 0}
.dp-jour{height:38px;border-radius:10px;border:1px solid transparent;background:transparent;color:var(--dp-txt);font-weight:700;font-size:14px;cursor:pointer}
.dp-jour:hover:not(:disabled){background:var(--orange-light);border-color:var(--orange)}
.dp-jour:disabled{opacity:.35;cursor:not-allowed}
.dp-jour.dp-aujourdhui{border-color:var(--blue)}
.dp-jour.dp-choisi{background:var(--orange);color:#1C335F;border-color:var(--orange)}
.dp-jour:focus-visible,.dp-nav:focus-visible{outline:2px solid var(--orange);outline-offset:2px}
</style>
</head>

<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <!-- ========== Contenu spécifique de la page : début ========== -->

    <!-- Header Start -->
    <section class="page-header">
        <div class="container">
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li><a href="index.php?page=mon-entreprise">Mon entreprise</a></li><li><?= $id > 0 ? 'Modifier une offre' : 'Publier une offre' ?></li></ol>
            <h1><?= $id > 0 ? 'Modifier mon offre' : 'Publier une offre d\'emploi' ?></h1>
            <p>Propose un stage ou un emploi aux étudiants et jeunes diplômés de Mahara.</p>
        </div>
    </section>
    <!-- Header End -->


    <!-- Form Start -->
    <section class="section">
        <div class="container">
            <form id="form-offre" class="card form-card" action="<?= e($action) ?>" method="post" data-min-date="<?= e($minDate) ?>" data-max-date="<?= e($maxDate) ?>" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <?php if (isset($errors['general'])): ?>
                    <p role="alert" style="margin-bottom:20px;border-radius:10px;padding:10px 14px;font-weight:600;background:#fdecec;color:#a61b1b"><?= e($errors['general']) ?></p>
                <?php endif; ?>
                <h3 style="margin-bottom:20px">Ton offre</h3>
                <div class="form-grid">
                    <div class="form-group full">
                        <label for="titre">Intitulé du poste</label>
                        <input id="titre" name="titre" type="text" class="form-control" maxlength="120" placeholder="Ex. Stage en design graphique" value="<?= e($old['titre']) ?>">
                        <?= $err('titre') ?>
                    </div>
                    <div class="form-group">
                        <label for="type">Type d'offre</label>
                        <select id="type" name="type_offre" class="form-control">
                            <option value="">Choisir…</option>
                            <?php foreach ($types as $valeur => $libelle): ?>
                                <option value="<?= e($valeur) ?>"<?= $old['type_offre'] === $valeur ? ' selected' : '' ?>><?= e($libelle) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $err('type_offre') ?>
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
                    <div class="form-group">
                        <label for="salaire">Salaire mensuel (TND)</label>
                        <input id="salaire" name="salaire" type="number" min="0" step="10" class="form-control" placeholder="Vide si à négocier" value="<?= e($old['salaire']) ?>">
                        <?= $err('salaire') ?>
                    </div>
                    <div class="form-group">
                        <label for="limite-bouton">Date limite</label>
                        <input id="limite" name="date_limite" type="hidden" value="<?= e($old['date_limite']) ?>">
                        <div class="dp" data-cible="limite" data-min="<?= e($minDate) ?>" data-max="<?= e($maxDate) ?>">
                            <button type="button" id="limite-bouton" class="dp-champ form-control" aria-haspopup="dialog" aria-expanded="false"><span class="dp-texte"></span><svg class="dp-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></button>
                        </div>
                        <span class="form-help">Au plus tard le <?= e(dateFr($maxDate)) ?> (une offre reste publiée <?= App\Controllers\OffreController::DUREE_MAX_JOURS ?> jours maximum).</span>
                        <?= $err('date_limite') ?>
                    </div>
                    <div class="form-group full">
                        <!-- Métier avancé : poste accessible aux personnes en situation de handicap -->
                        <label class="check"><input type="checkbox" name="accessible" value="1"<?= $old['accessible'] === '1' ? ' checked' : '' ?>> &#9855; Ce poste est accessible aux personnes en situation de handicap</label>
                        <span class="form-help">Locaux adaptés, poste aménageable ou télétravail possible. L'offre aura un badge et apparaîtra dans le filtre « Postes accessibles ».</span>
                    </div>
                    <div class="form-group full">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="6" maxlength="3000" data-compteur="compteur" placeholder="Missions, profil recherché, durée du stage…"><?= e($old['description']) ?></textarea>
                        <span class="form-help"><span id="compteur">0</span> / 3000 caractères (20 minimum) · L'offre est publiée au nom de ton entreprise : <?= e($entreprise->getNom()) ?><?= $entreprise->getStatut() !== 'verifiee' ? ' (' . e(mb_strtolower($statuts[$entreprise->getStatut()] ?? '')) . ' : l\'offre sera visible après vérification)' : '' ?>.</span>
                        <?= $err('description') ?>
                    </div>
                </div>
                <!-- Métier avancé : score de qualité, recalculé pendant la saisie (affiché par qualite-offre.js) -->
                <div id="qualite-live" class="qualite-live" data-regles="<?= e(json_encode($qualite, JSON_UNESCAPED_UNICODE)) ?>" hidden>
                    <div class="qualite-live-tete">
                        <strong>Qualité de ton offre</strong>
                        <span class="qualite-live-score" data-score-pastille><span data-score>0</span> / 100 · <span data-niveau></span></span>
                    </div>
                    <div class="qualite-live-jauge" aria-hidden="true"><div data-jauge></div></div>
                    <p class="form-help">Une offre complète attire plus de candidats. Ce score n'empêche pas de publier.</p>
                    <ul class="qualite-live-conseils" data-conseils></ul>
                    <p class="visually-hidden" data-annonce aria-live="polite"></p>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= $id > 0 ? 'Enregistrer' : 'Publier l\'offre' ?></button>
                    <a href="index.php?page=mon-entreprise" class="btn btn-outline">Annuler</a>
                </div>
            </form>
        </div>
    </section>
    <!-- Form End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
<script src="app/Views/front/assets/js/recrutement.js"></script>
<script src="app/Views/front/assets/js/date-listes.js"></script>
<script src="app/Views/front/assets/js/qualite-offre.js"></script>
</body>

</html>
