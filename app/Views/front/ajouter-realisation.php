<?php
$pageTitle   = 'Mahara | Ajouter une réalisation';
$currentPage = 'ajouter-realisation';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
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
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li><a href="index.php?page=portfolio">Mon portfolio</a></li><li>Ajouter une réalisation</li></ol>
            <h1>Ajouter une réalisation</h1>
            <p>Montrez un travail que vous avez déjà réalisé : projet de cours, stage, mission…</p>
        </div>
    </section>
    <!-- Header End -->


    <!-- Form Start -->
    <section class="section">
        <div class="container">
            <form id="form-realisation" class="card form-card" action="index.php?page=ajouter-realisation<?= $edition ? '&amp;id=' . (int) $id : '' ?>" method="post" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <h3 style="margin-bottom:20px"><?= $edition ? 'Modifier votre réalisation' : 'Votre réalisation' ?></h3>
<?php if ($errors !== []): ?>
                <div class="alert alert-danger" role="alert">Corrigez les champs signalés ci-dessous.</div>
<?php endif; ?>
                <div class="form-grid">
                    <div class="form-group full">
                        <label for="titre">Titre</label>
                        <input id="titre" name="titre" type="text" class="form-control" maxlength="120" placeholder="Ex. Logo pour un club universitaire" value="<?= e($old['titre']) ?>">
                        <small class="form-error" data-erreur="titre"><?= e($errors['titre'] ?? '') ?></small>
                    </div>
                    <div class="form-group">
                        <label for="competence">Compétence</label>
                        <select id="competence" name="id_competence" class="form-control">
                            <option value="">Choisir…</option>
<?php foreach ($competences as $c): ?>
                            <option value="<?= (int) $c['id_competence'] ?>" <?= (string) $c['id_competence'] === $old['id_competence'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
<?php endforeach; ?>
                        </select>
                        <small class="form-error" data-erreur="id_competence"><?= e($errors['id_competence'] ?? '') ?></small>
                    </div>
                    <div class="form-group">
                        <label for="date-bouton">Date de réalisation</label>
                        <input id="date" name="date_realisation" type="hidden" value="<?= e($old['date_realisation']) ?>">
                        <div class="dp" data-cible="date" data-min="1950-01-01" data-max="<?= date('Y-m-d') ?>">
                            <button type="button" id="date-bouton" class="dp-champ form-control" aria-haspopup="dialog" aria-expanded="false"><span class="dp-texte"></span><svg class="dp-icone" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></button>
                        </div>
                        <small class="form-error" data-erreur="date_realisation"><?= e($errors['date_realisation'] ?? '') ?></small>
                    </div>
                    <div class="form-group full">
                        <label for="lien">Lien (Behance, GitHub, Drive…)</label>
                        <input id="lien" name="lien" type="url" class="form-control" maxlength="255" placeholder="https://" value="<?= e($old['lien']) ?>">
                        <small class="form-error" data-erreur="lien"><?= e($errors['lien'] ?? '') ?></small>
                    </div>
                    <div class="form-group full">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" maxlength="2000" placeholder="Le contexte, ce que vous avez fait, les outils utilisés…"><?= e($old['description']) ?></textarea>
                        <small class="form-error" data-erreur="description"><?= e($errors['description'] ?? '') ?></small>
                    </div>
                    <div class="form-group full">
                        <label for="image">Image de votre travail <small class="text-muted">(facultatif)</small></label>
                        <img id="image-apercu" class="rea-image rea-apercu" src="<?= e($image ?? 'data:,') ?>" alt="Aperçu de l'image"<?= $image === null ? ' hidden' : '' ?>>
                        <input id="image" name="image" type="file" class="form-control" accept="image/jpeg,image/png,image/webp" aria-describedby="image-aide">
                        <small class="form-help" id="image-aide">JPG, PNG ou WEBP, 4 Mo maximum. Envoyez seulement un travail que vous avez le droit de montrer.</small>
                        <small class="form-error" data-erreur="image"><?= e($errors['image'] ?? '') ?></small>
<?php if ($image !== null): ?>
                        <label class="check"><input type="checkbox" name="retirer_image" value="1"> Retirer l'image</label>
<?php endif; ?>
                        <label class="check"><input id="visible_accueil" type="checkbox" name="visible_accueil" value="1"<?= $visible ? ' checked' : '' ?>> <span>Afficher cette image sur la page d'accueil. Tous les visiteurs verront l'image, le titre et la compétence, jamais votre nom.</span></label>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= $edition ? 'Enregistrer les modifications' : 'Publier la réalisation' ?></button>
                    <a href="index.php?page=portfolio" class="btn btn-outline">Annuler</a>
                </div>
            </form>
        </div>
    </section>
    <!-- Form End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
<script src="app/Views/front/assets/js/date-listes.js"></script>
<script src="app/Views/front/assets/js/realisation-image.js"></script>
</body>

</html>
