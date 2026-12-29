<?php
$pageTitle   = 'Mahara | Mes missions';
$currentPage = 'mes-missions';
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
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li>Mes missions</li></ol>
            <h1>Mes missions</h1>
            <p>Suivez les missions que vous avez publiées et les candidatures reçues.</p>
        </div>
    </section>
    <!-- Header End -->


    <!-- Table Start -->
    <section class="section">
        <div class="container">
<?php if (!empty($flash)): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>" role="alert"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php $nb = count($missions); ?>
            <div class="section-head"><div><h2><?= $nb ?> mission<?= $nb > 1 ? 's' : '' ?> publiée<?= $nb > 1 ? 's' : '' ?></h2><p><?= (int) ($compte['ouverte'] ?? 0) ?> ouverte(s) · <?= (int) ($compte['en_cours'] ?? 0) ?> en cours · <?= (int) ($compte['terminee'] ?? 0) ?> terminée(s)</p></div><a href="index.php?page=publier-mission" class="btn btn-primary"><svg class="icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg> Publier une mission</a></div>
<?php if ($missions === []): ?>
            <div class="card empty-state">
                <h3>Vous n'avez encore publié aucune mission</h3>
                <p class="text-muted">Décrivez votre besoin en deux minutes : les étudiants intéressés vous enverront leur proposition.</p>
                <a href="index.php?page=publier-mission" class="btn btn-primary">Publier ma première mission</a>
            </div>
<?php else: ?>
            <div class="card table-card">
                <table class="data-table">
                    <thead><tr><th>Mission</th><th>Catégorie</th><th>Budget</th><th>Candidatures</th><th>Statut</th><th></th></tr></thead>
                    <tbody>
<?php $badges = ['ouverte' => '', 'en_cours' => 'badge-orange', 'terminee' => 'badge-green', 'annulee' => 'badge-red']; ?>
<?php foreach ($missions as $m): ?>
                        <tr>
                            <td><strong><?= e($m['titre']) ?></strong><small><?= e($m['ville'] ?: 'À distance') ?> · <?= (int) $m['delai_jours'] ?> jours · publiée le <?= dateFr($m['date_publication']) ?></small></td>
                            <td><?= e($m['categorie']) ?></td><td class="nowrap"><strong><?= e(0 + $m['budget']) ?> TND</strong></td><td><?= (int) $m['nb_candidatures'] ?></td>
                            <td><span class="badge <?= $badges[$m['statut']] ?? '' ?>"><?= e($statuts[$m['statut']] ?? $m['statut']) ?></span></td>
                            <td><div class="card-actions">
                                <a href="index.php?page=candidatures-recues" class="btn btn-blue btn-sm">Candidatures</a>
<?php if (!empty($m['latitude'])): ?>
                                <a href="index.php?page=mission-lieu&amp;id_mission=<?= (int) $m['id_mission'] ?>" class="btn btn-outline btn-sm" title="Voir sur Google Maps">📍 Carte</a>
<?php endif; ?>
<?php if ($m['statut'] === 'ouverte'): ?>
                                <a href="index.php?page=publier-mission&amp;id=<?= (int) $m['id_mission'] ?>" class="btn btn-outline btn-sm">Modifier</a>
<?php endif; ?>
<?php foreach (['ouverte' => [['demarrer', 'Démarrer', ''], ['annuler', 'Annuler', 'Annuler cette mission ? Les étudiants ne pourront plus y postuler.']], 'en_cours' => [['terminer', 'Terminer', 'Marquer cette mission comme terminée ?']]][$m['statut']] ?? [] as [$action, $libelle, $confirm]): ?>
                                <form method="post" action="index.php?page=mes-missions" style="display:inline">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id_mission" value="<?= (int) $m['id_mission'] ?>">
                                    <input type="hidden" name="action" value="<?= $action ?>">
                                    <button type="submit" class="btn btn-outline btn-sm <?= $action === 'annuler' ? 'btn-danger' : '' ?>" <?= $confirm ? 'data-confirm="' . e($confirm) . '"' . ($action === 'annuler' ? ' data-confirm-oui="Oui, annuler la mission" data-confirm-non="Garder la mission"' : '') : '' ?>><?= $libelle ?></button>
                                </form>
<?php endforeach; ?>
                            </div></td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
            </div>
<?php endif; ?>
        </div>
    </section>
    <!-- Table End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>

</html>
