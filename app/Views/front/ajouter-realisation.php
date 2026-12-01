<?php
$pageTitle   = 'Mahara | Ajouter une réalisation';
$currentPage = 'ajouter-realisation';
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
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li><a href="index.php?page=portfolio">Mon portfolio</a></li><li>Ajouter une réalisation</li></ol>
            <h1>Ajouter une réalisation</h1>
            <p>Montre un travail que tu as déjà réalisé : projet de cours, stage, mission…</p>
        </div>
    </section>
    <!-- Header End -->


    <!-- Form Start -->
    <section class="section">
        <div class="container">
            <form id="form-realisation" class="card form-card" action="index.php?page=ajouter-realisation<?= $edition ? '&amp;id=' . (int) $id : '' ?>" method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <h3 style="margin-bottom:20px"><?= $edition ? 'Modifier ta réalisation' : 'Ta réalisation' ?></h3>
<?php if ($errors !== []): ?>
                <div class="alert alert-danger" role="alert">Corrige les champs signalés ci-dessous.</div>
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
                        <label for="date">Date de réalisation</label>
                        <input id="date" name="date_realisation" type="date" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= e($old['date_realisation']) ?>">
                        <small class="form-error" data-erreur="date_realisation"><?= e($errors['date_realisation'] ?? '') ?></small>
                    </div>
                    <div class="form-group full">
                        <label for="lien">Lien (Behance, GitHub, Drive…)</label>
                        <input id="lien" name="lien" type="url" class="form-control" maxlength="255" placeholder="https://" value="<?= e($old['lien']) ?>">
                        <small class="form-error" data-erreur="lien"><?= e($errors['lien'] ?? '') ?></small>
                    </div>
                    <div class="form-group full">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" maxlength="2000" placeholder="Le contexte, ce que tu as fait, les outils utilisés…"><?= e($old['description']) ?></textarea>
                        <small class="form-error" data-erreur="description"><?= e($errors['description'] ?? '') ?></small>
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
</body>

</html>
