<?php
/** Vue : publier / modifier une mission (client). Reçoit : $old, $errors, $categories, $edition, $id, $estOrganisme, $organisme, $pointsCitoyens, $delaiUrgentMax, $csrfToken */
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
            <p>Décrivez votre besoin : les étudiants intéressés vous enverront leur candidature.</p>
        </div>
    </section>
    <!-- Header End -->


    <!-- Form Start -->
    <section class="section">
        <div class="container">
            <form id="form-mission" class="card form-card" action="index.php?page=publier-mission<?= $edition ? '&amp;id=' . (int) $id : '' ?>" method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <h3 style="margin-bottom:20px"><?= $edition ? 'Modifier votre mission' : 'Votre mission' ?></h3>
<?php if ($errors !== []): ?>
                <div class="alert alert-danger" role="alert">Corrigez les champs signalés ci-dessous.</div>
<?php endif; ?>
                <div class="form-grid">
<?php if ($estOrganisme): ?>
                    <!-- Métier avancé : un organisme vérifié peut publier une mission citoyenne (bénévole, avec points) -->
                    <div class="form-group full">
                        <span style="font-weight:800;font-size:14px">Type de mission · <?= e($organisme['nom_organisme']) ?> <span class="badge badge-citoyen">Organisme vérifié</span></span>
                        <div class="param-choix" style="margin-top:8px">
                            <input type="radio" id="type-standard" name="type_mission" value="standard" <?= $old['type_mission'] !== 'citoyenne' ? 'checked' : '' ?> data-type-mission><label for="type-standard">💼 Mission rémunérée</label>
                            <input type="radio" id="type-citoyenne" name="type_mission" value="citoyenne" <?= $old['type_mission'] === 'citoyenne' ? 'checked' : '' ?> data-type-mission><label for="type-citoyenne">🏛️ Mission citoyenne (bénévole)</label>
                        </div>
                        <span class="form-help">Une mission citoyenne n'est pas payée : l'étudiant gagne des points et le badge « Citoyen engagé ».</span>
                    </div>
<?php endif; ?>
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
                        <label for="ville">Ville <small class="text-muted">(facultatif)</small></label>
                        <input id="ville" name="ville" type="text" class="form-control" maxlength="60" placeholder="Ex. La Marsa" value="<?= e($old['ville']) ?>">
<small class="form-error" data-erreur="ville"><?= e($errors['ville'] ?? '') ?></small>
                    </div>
<?php $cle = $cleCartes ?? ''; require __DIR__ . '/includes/choix-lieu.php'; ?>
                    <div class="form-group" data-si-citoyenne hidden>
                        <label for="points">Points gagnés par l'étudiant</label>
                        <select id="points" name="points" class="form-control">
<?php foreach ($pointsCitoyens as $pts => $libelle): ?>
                            <option value="<?= (int) $pts ?>" <?= (string) $pts === $old['points'] ? 'selected' : '' ?>><?= e($libelle) ?></option>
<?php endforeach; ?>
                        </select>
<small class="form-error" data-erreur="points"><?= e($errors['points'] ?? '') ?></small>
                    </div>
                    <div class="form-group" data-si-standard>
                        <label for="budget">Budget (TND)</label>
                        <input id="budget" name="budget" type="number" min="10" step="0.5" class="form-control" value="<?= e($old['budget']) ?>">
<small class="form-error" data-erreur="budget"><?= e($errors['budget'] ?? '') ?></small>
                    </div>
                    <div class="form-group">
                        <label for="delai">Délai (jours)</label>
                        <input id="delai" name="delai_jours" type="number" min="1" max="365" class="form-control" value="<?= e($old['delai_jours']) ?>">
<small class="form-error" data-erreur="delai_jours"><?= e($errors['delai_jours'] ?? '') ?></small>
                    </div>
                    <div class="form-group full">
                        <label class="check" style="font-weight:700"><input type="checkbox" name="urgente" value="1" <?= $old['urgente'] === '1' ? 'checked' : '' ?>> 🔥 Mission urgente</label>
                        <span class="form-help">Délai de <?= (int) $delaiUrgentMax ?> jours au plus. Votre mission passe en tête de liste et les étudiants sont prévenus tout de suite. Des frais d'urgence (15 %) s'ajoutent au paiement.</span>
<small class="form-error" data-erreur="urgente"><?= e($errors['urgente'] ?? '') ?></small>
                    </div>
                    <div class="form-group full">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" placeholder="Expliquez ce que vous attendez, le résultat souhaité, les contraintes…"><?= e($old['description']) ?></textarea>
<small class="form-error" data-erreur="description"><?= e($errors['description'] ?? '') ?></small>
                        <span class="form-help">Plus votre description est précise, plus les candidatures seront adaptées.</span>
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
    <script src="app/Views/front/assets/js/carte-google.js"></script>
</body>

</html>
