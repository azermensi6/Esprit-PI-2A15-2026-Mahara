
<?php
$pageTitle   = 'Mahara | Publier une mission';
$currentPage = 'publier-mission';

$erreur = $_SESSION['mission_erreur'] ?? '';
unset($_SESSION['mission_erreur']);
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
            <li>Publier une mission</li>
        </ol>
        <h1>Publier une mission</h1>
        <p>Décris ton besoin : les étudiants intéressés t'enverront leur candidature.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <form class="card form-card"
              action="index.php?page=publier-mission-store"
              method="post">

            <h3 style="margin-bottom:20px">Ta mission</h3>

            <?php if (!empty($erreur)): ?>
                <div class="alert alert-danger" role="alert">
                    <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-grid">
                <div class="form-group full">
                    <label for="titre">Titre de la mission</label>
                    <input id="titre" name="titre" type="text"
                           class="form-control"
                           placeholder="Ex. Créer la page Facebook de ma pâtisserie"
                           maxlength="255" required>
                </div>

                <div class="form-group">
                    <label for="categorie">Catégorie</label>
                    <select id="categorie" name="id_categorie"
                            class="form-control" required>
                        <option value="">Choisir…</option>
                        <?php foreach ($categories as $categorie): ?>
                            <option value="<?= (int) $categorie['id_categorie'] ?>">
                                <?= htmlspecialchars($categorie['nom'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="ville">Ville</label>
                    <input id="ville" name="ville" type="text"
                           class="form-control"
                           placeholder="Ex. La Marsa" maxlength="150">
                </div>

                <div class="form-group">
                    <label for="budget">Budget (TND)</label>
                    <input id="budget" name="budget" type="number"
                           min="0.01" step="0.01"
                           class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="delai">Délai (jours)</label>
                    <input id="delai" name="delai_jours" type="number"
                           min="1" step="1"
                           class="form-control" required>
                </div>

                <div class="form-group full">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"
                              class="form-control"
                              placeholder="Explique ce que tu attends, le résultat souhaité, les contraintes…"
                              required></textarea>
                    <span class="form-help">
                        Plus ta description est précise, plus les candidatures seront adaptées.
                    </span>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    Publier la mission
                </button>
                <a href="index.php?page=missions" class="btn btn-outline">
                    Annuler
                </a>
            </div>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
