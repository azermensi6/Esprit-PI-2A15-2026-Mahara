<?php
/** Vue : publier / modifier une mission (client). Reçoit : $old, $errors, $categories, $edition, $id, $csrfToken */
$pageTitle   = 'Mahara | Publier une mission';
$currentPage = 'publier-mission';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <!-- ========== Contenu spécifique de la page : début ========== -->

    <!-- Header Start -->
    <section class="page-header">
        <div class="container">
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li>Publier une mission</li></ol>
            <h1>Publier une mission</h1>
            <p>Décris ton besoin : les étudiants intéressés t'enverront leur candidature.</p>
        </div>
    </section>
    <!-- Header End -->


    <!-- Form Start -->
    <section class="section">
        <div class="container">
            <form id="form-mission" class="card form-card" action="index.php?page=publier-mission<?= $edition ? '&amp;id=' . (int) $id : '' ?>" method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <h3 style="margin-bottom:20px"><?= $edition ? 'Modifier ta mission' : 'Ta mission' ?></h3>
<?php if ($errors !== []): ?>
                <div class="alert alert-danger" role="alert">Corrige les champs signalés ci-dessous.</div>
<?php endif; ?>
                <div class="form-grid">
                    <div class="form-group full">
                        <label for="titre">Titre de la mission</label>
                        <input id="titre" name="titre" type="text" class="form-control" maxlength="120" placeholder="Ex. Créer la page Facebook de ma pâtisserie" value="<?= e($old['titre']) ?>">
<small class="form-error" data-erreur="titre"><?= e($errors['titre'] ?? '') ?></small>
                    </div>
                    <div class="form-group">
                        <label for="categorie">Catégorie</label>
                        <select id="categorie" name="id_categorie" class="form-control">
                            <option value="">Choisir…</option>
<?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id_categorie'] ?>" <?= (string) $c['id_categorie'] === $old['id_categorie'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
<?php endforeach; ?>
                        </select>
<small class="form-error" data-erreur="id_categorie"><?= e($errors['id_categorie'] ?? '') ?></small>
                    </div>
                    <div class="form-group">
                        <label for="ville">Ville <small class="text-muted">(vide = à distance)</small></label>
                        <input id="ville" name="ville" type="text" class="form-control" maxlength="60" placeholder="Ex. La Marsa" value="<?= e($old['ville']) ?>">
<small class="form-error" data-erreur="ville"><?= e($errors['ville'] ?? '') ?></small>
                    </div>
                    <div class="form-group">
                        <label for="budget">Budget (TND)</label>
                        <input id="budget" name="budget" type="number" min="10" step="0.5" class="form-control" value="<?= e($old['budget']) ?>">
<small class="form-error" data-erreur="budget"><?= e($errors['budget'] ?? '') ?></small>
                    </div>
                    <div class="form-group">
                        <label for="delai">Délai (jours)</label>
                        <input id="delai" name="delai_jours" type="number" min="1" max="365" class="form-control" value="<?= e($old['delai_jours']) ?>">
<small class="form-error" data-erreur="delai_jours"><?= e($errors['delai_jours'] ?? '') ?></small>
                    </div>
                    <div class="form-group full"><label for="formation">Formation souhaitée (facultatif)</label><input id="formation" name="formation_requise" type="text" maxlength="120" class="form-control" value="<?= e($old['formation_requise'] ?? '') ?>"><span class="form-help">Ce critère reste indicatif et sera comparé aux informations déclarées par les étudiants.</span></div>
                    <div class="form-group full">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" placeholder="Explique ce que tu attends, le résultat souhaité, les contraintes…"><?= e($old['description']) ?></textarea>
<small class="form-error" data-erreur="description"><?= e($errors['description'] ?? '') ?></small>
                        <span class="form-help">Plus ta description est précise, plus les candidatures seront adaptées.</span>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= $edition ? 'Enregistrer les modifications' : 'Publier la mission' ?></button>
                    <a href="index.php?page=mes-missions" class="btn btn-outline">Annuler</a>
                </div>
            </form>
        </div>
    </section>
    <!-- Form End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>

</html>
