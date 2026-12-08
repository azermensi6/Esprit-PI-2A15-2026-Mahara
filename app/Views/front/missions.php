<?php
/**
 * Vue : missions ouvertes (P2). Reçoit : $missions, $total, $p, $pages, $filtres, $categories, $villes, $tris, $role, $postulees, $flash
 */
$pageTitle   = 'Mahara | Missions';
$currentPage = 'missions';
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
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li>Missions</li></ol>
            <h1>Missions disponibles</h1>
            <p><?= $role === 'client' ? 'Découvre les besoins publiés sur Mahara.' : 'Trouve une mission qui correspond à tes compétences et à ta ville.' ?></p>
        </div>
    </section>
    <!-- Header End -->


    <!-- Listing Start -->
    <section class="section">
        <div class="container">
<?php if (!empty($flash)): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>" role="alert"><?= e($flash['message']) ?></div>
<?php endif; ?>
            <div class="listing">
                <form class="card filters" action="index.php" method="get">
                    <input type="hidden" name="page" value="missions">
                    <h3>Filtrer</h3>
                    <div class="form-group">
                        <label for="f-q">Mot-clé</label>
                        <input id="f-q" name="q" type="search" class="form-control" placeholder="Ex. logo" value="<?= e($filtres['q']) ?>">
                    </div>
                    <div class="form-group">
                        <span style="font-weight:800;font-size:14px">Catégorie</span>
<?php foreach ($categories as $c): ?>
                        <label class="check"><input type="checkbox" name="cat[]" value="<?= (int) $c['id_categorie'] ?>" <?= in_array((int) $c['id_categorie'], $filtres['categories'], true) ? 'checked' : '' ?>> <?= e($c['nom']) ?></label>
<?php endforeach; ?>
                    </div>
                    <div class="form-group">
                        <label for="f-ville">Ville</label>
                        <select id="f-ville" name="ville" class="form-control">
                            <option value="">Toutes</option>
<?php foreach ($villes as $v): ?>
                            <option value="<?= e($v) ?>" <?= $filtres['ville'] === $v ? 'selected' : '' ?>><?= e($v) ?></option>
<?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="f-budget">Budget maximum (TND)</label>
                        <input id="f-budget" name="budget" type="number" class="form-control" placeholder="Ex. 200" min="0" value="<?= e($filtres['budget']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="f-tri">Trier</label>
                        <select id="f-tri" name="tri" class="form-control">
<?php foreach ($tris as $k => $libelle): ?>
                            <option value="<?= $k ?>" <?= $filtres['tri'] === $k ? 'selected' : '' ?>><?= $libelle ?></option>
<?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-dark btn-block">Appliquer</button>
                    <a href="index.php?page=missions" class="btn btn-outline btn-block">Réinitialiser</a>
                </form>
                <div>
                    <div class="result-bar"><span><?= $total ?> mission<?= $total > 1 ? 's' : '' ?> trouvée<?= $total > 1 ? 's' : '' ?></span>
<?php if ($role === 'client'): ?>
                        <a href="index.php?page=publier-mission" class="btn btn-primary btn-sm">Publier une mission</a>
<?php endif; ?>
                    </div>
<?php if ($missions === []): ?>
                    <div class="card empty-state">
                        <h3>Aucune mission ne correspond</h3>
                        <p class="text-muted">Essaie un autre mot-clé ou retire quelques filtres.</p>
                    </div>
<?php else: ?>
                    <div class="grid grid-2">
<?php foreach ($missions as $m): ?>
                    <article class="card mission-card">
                        <div class="top"><span class="badge"><?= e($m['categorie']) ?></span><span class="price"><?= e(0 + $m['budget']) ?> TND</span></div>
                        <h3><?= e($m['titre']) ?></h3>
                        <p class="text-muted mission-desc"><?= e(mb_strimwidth((string) $m['description'], 0, 140, '…')) ?></p>
                        <div class="meta"><span><?= e($m['ville'] ?: 'À distance') ?></span><span><?= (int) $m['delai_jours'] ?> jour<?= $m['delai_jours'] > 1 ? 's' : '' ?></span><span>Publiée le <?= dateFr($m['date_publication']) ?></span></div>
<?php if ($role === 'etudiant'): ?>
<?php if (in_array((int) $m['id_mission'], $postulees, true)): ?>
                        <a href="index.php?page=mes-candidatures" class="btn btn-outline btn-sm" style="align-self:flex-start">Déjà postulé · voir</a>
<?php else: ?>
                        <a href="index.php?page=postuler&amp;id_mission=<?= (int) $m['id_mission'] ?>" class="btn btn-blue btn-sm" style="align-self:flex-start">Postuler</a>
<?php endif; ?>
<?php elseif ($role === 'client' && (int) $m['id_client'] === (int) currentUser()['id']): ?>
                        <a href="index.php?page=mes-missions" class="btn btn-outline btn-sm" style="align-self:flex-start">Ma mission · gérer</a>
<?php endif; ?>
                    </article>
<?php endforeach; ?>
                    </div>
<?php endif; ?>
<?php if ($pages > 1): ?>
                    <nav class="pagination" aria-label="Pages">
<?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a href="index.php?<?= e(http_build_query(['page' => 'missions', 'q' => $filtres['q'], 'cat' => $filtres['categories'], 'ville' => $filtres['ville'], 'budget' => $filtres['budget'], 'tri' => $filtres['tri'], 'p' => $i])) ?>" class="<?= $i === $p ? 'active' : '' ?>"><?= $i ?></a>
<?php endfor; ?>
                    </nav>
<?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <!-- Listing End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>

</html>
