<?php
/**
 * Vue : missions ouvertes (P2). Reçoit : $missions, $total, $p, $pages, $filtres, $categories, $nbParCategorie, $villes, $tris, $role, $postulees, $flash,
 *       $scores (matching, étudiant), $recommandees, $villeConnue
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
            <p><?= $role === 'client' ? 'Découvrez les besoins publiés sur Mahara.' : 'Trouvez une mission qui correspond à vos compétences et à votre ville.' ?></p>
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
                <button type="button" class="btn btn-outline filtres-bouton" data-ouvre-filtres aria-controls="filtres-missions" aria-expanded="false">Filtrer les missions</button>
                <form class="card filters" id="filtres-missions" action="index.php" method="get">
                    <input type="hidden" name="page" value="missions">
                    <h3>Filtrer</h3>
                    <div class="form-group">
                        <label for="f-q">Mot-clé</label>
                        <input id="f-q" name="q" type="search" class="form-control" placeholder="Ex. logo" value="<?= e($filtres['q']) ?>">
                    </div>
                    <div class="form-group">
                        <span style="font-weight:800;font-size:14px">Catégorie</span>
<?php foreach ($categories as $c): ?>
                        <label class="check"><input type="checkbox" name="cat[]" value="<?= (int) $c['id_categorie'] ?>" <?= in_array((int) $c['id_categorie'], $filtres['categories'], true) ? 'checked' : '' ?>> <?= e($c['nom']) ?> <span class="filtre-compte">(<?= $nbParCategorie[(int) $c['id_categorie']] ?? 0 ?>)</span></label>
<?php endforeach; ?>
                    </div>
                    <div class="form-group">
                        <span style="font-weight:800;font-size:14px">Type</span>
                        <label class="check"><input type="radio" name="type" value="" <?= $filtres['type'] === '' ? 'checked' : '' ?>> Toutes</label>
                        <label class="check"><input type="radio" name="type" value="urgente" <?= $filtres['type'] === 'urgente' ? 'checked' : '' ?>> 🔥 Urgentes</label>
                        <label class="check"><input type="radio" name="type" value="citoyenne" <?= $filtres['type'] === 'citoyenne' ? 'checked' : '' ?>> 🏛️ Citoyennes (bénévoles)</label>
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
<?php if ($role === 'etudiant'): ?>
                            <option value="pertinence" <?= $filtres['tri'] === 'pertinence' ? 'selected' : '' ?>>Les plus adaptées à mon profil</option>
<?php endif; ?>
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
<?php elseif ($role === null): ?>
                        <span>Un compte gratuit suffit pour postuler</span>
<?php endif; ?>
                    </div>
<?php if (!empty($recommandees) && $p === 1): ?>
                    <!-- Métier avancé · matching : les missions les plus adaptées au portfolio de l'étudiant -->
                    <div class="card" style="margin-bottom:20px;border-color:var(--orange)">
                        <h3 style="margin-bottom:4px">✨ Recommandées pour vous</h3>
                        <p class="text-muted" style="font-size:14px;margin-bottom:14px">Calculé à partir de votre portfolio, de votre ville et de vos missions réussies.<?php if (empty($villeConnue)): ?> <a href="index.php?page=parametres">Indiquez votre ville</a> pour des résultats plus précis.<?php endif; ?></p>
                        <div class="grid grid-3">
<?php foreach ($recommandees as $r): $sc = $scores[(int) $r['id_mission']]; ?>
                            <a href="index.php?page=postuler&amp;id_mission=<?= (int) $r['id_mission'] ?>" class="card" style="text-decoration:none;color:inherit;padding:16px">
                                <span class="score-match"><span class="jauge"><i style="width:<?= (int) $sc['score'] ?>%"></i></span><?= (int) $sc['score'] ?> %</span>
                                <strong style="display:block;margin:8px 0 4px"><?= e($r['titre']) ?></strong>
                                <ul class="raisons"><?php foreach (array_slice($sc['raisons'], 0, 3) as $raison): ?><li><?= e($raison) ?></li><?php endforeach; ?></ul>
                            </a>
<?php endforeach; ?>
                        </div>
                    </div>
<?php endif; ?>
<?php if ($missions === []): ?>
                    <div class="card empty-state">
                        <h3>Aucune mission ne correspond</h3>
                        <p class="text-muted">Essayez un autre mot-clé ou retirez quelques filtres.</p>
                    </div>
<?php else: ?>
                    <div class="grid grid-2">
<?php foreach ($missions as $m): ?>
                    <article class="card mission-card">
<?php $citoyenne = ($m['type_mission'] ?? 'standard') === 'citoyenne'; ?>
                        <div class="top"><span style="display:flex;gap:6px;flex-wrap:wrap"><a href="index.php?page=missions&amp;cat[]=<?= (int) $m['id_categorie'] ?>" class="badge badge-lien" title="Toutes les missions « <?= e($m['categorie']) ?> »"><?= e($m['categorie']) ?></a><?= badgeNouveau($m['date_publication']) ?></span><span class="price"><?= $citoyenne ? 'Bénévole' : prix($m['budget']) ?></span></div>
<?php if (!empty($m['urgente_active']) || $citoyenne): ?>
                        <div style="display:flex;gap:6px;flex-wrap:wrap">
<?php if (!empty($m['urgente_active'])): ?><span class="badge badge-urgent">🔥 Urgente</span><?php endif; ?>
<?php if ($citoyenne): ?><span class="badge badge-citoyen">🏛️ Citoyenne · +<?= (int) $m['points'] ?> pts<?= $m['nom_organisme'] ? ' · ' . e($m['nom_organisme']) : '' ?></span><?php endif; ?>
                        </div>
<?php endif; ?>
                        <h3><?= e($m['titre']) ?></h3>
                        <p class="text-muted mission-desc"><?= e(mb_strimwidth((string) $m['description'], 0, 140, '…')) ?></p>
                        <div class="meta"><span><?= !empty($m['latitude']) ? '📍 ' : '' ?><?= e($m['ville'] ?: (!empty($m['latitude']) ? 'Sur place' : 'À distance')) ?></span><span><?= (int) $m['delai_jours'] ?> jour<?= $m['delai_jours'] > 1 ? 's' : '' ?></span><span>Publiée le <?= dateFr($m['date_publication']) ?></span></div>
<?php if ($role === 'etudiant' && isset($scores[(int) $m['id_mission']])): $sc = $scores[(int) $m['id_mission']]; ?>
                        <div class="score-match" title="<?= e(implode(' · ', $sc['raisons']) ?: 'Ajoutez des réalisations à votre portfolio pour améliorer ce score') ?>"><span class="jauge"><i style="width:<?= (int) $sc['score'] ?>%"></i></span><?= (int) $sc['score'] ?> % pour vous<?= $sc['distance'] !== null ? ' · ' . (int) $sc['distance'] . ' km' : '' ?></div>
<?php endif; ?>
<?php if ($role === 'etudiant'): ?>
<?php if (in_array((int) $m['id_mission'], $postulees, true)): ?>
                        <a href="index.php?page=mes-candidatures" class="btn btn-outline btn-sm" style="align-self:flex-start">Déjà postulé · voir</a>
<?php else: ?>
                        <a href="index.php?page=postuler&amp;id_mission=<?= (int) $m['id_mission'] ?>" class="btn btn-blue btn-sm" style="align-self:flex-start">Postuler</a>
<?php endif; ?>
<?php elseif ($role === 'client' && (int) $m['id_client'] === (int) currentUser()['id']): ?>
                        <a href="index.php?page=mes-missions" class="btn btn-outline btn-sm" style="align-self:flex-start">Ma mission · gérer</a>
<?php elseif ($role === null): ?>
                        <a href="index.php?page=inscription&amp;role=etudiant&amp;redirect=postuler&amp;id_mission=<?= (int) $m['id_mission'] ?>" class="btn btn-blue btn-sm" style="align-self:flex-start">Postuler</a>
<?php endif; ?>
                    </article>
<?php endforeach; ?>
                    </div>
<?php endif; ?>
<?php if ($pages > 1): ?>
                    <nav class="pagination" aria-label="Pages">
<?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a href="index.php?<?= e(http_build_query(['page' => 'missions', 'q' => $filtres['q'], 'cat' => $filtres['categories'], 'ville' => $filtres['ville'], 'budget' => $filtres['budget'], 'tri' => $filtres['tri'], 'type' => $filtres['type'], 'p' => $i])) ?>" class="<?= $i === $p ? 'active' : '' ?>"><?= $i ?></a>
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
