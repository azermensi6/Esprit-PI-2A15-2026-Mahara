<?php
/**
 * Vue : portfolio de l'étudiant (P1).
 * Reçoit : $realisations (filtrées), $nbTotal, $parCompetence ([id => nom, nb]), $filtreCompetence (0 = toutes),
 *          $recompenses (points, niveau, badges), $points (barème),
 *          $verification (carte étudiante ou null), $nouveaux (badges qui viennent d'être débloqués), $flash, $csrfToken
 */
$pageTitle   = 'Mahara | Mon portfolio';
$currentPage = 'portfolio';

$iconesBadges = [
    'flag'      => '<path d="M5 21V4"/><path d="M5 4h11l-2 4 2 4H5"/>',
    'bolt'      => '<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>',
    'fire'      => '<path d="M12 22c4 0 7-3 7-7 0-4-3-6-4-10-2 2-3 4-3 6-1-1-2-2-2-4-3 2-5 5-5 8 0 4 3 7 7 7z"/>',
    'layers'    => '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',
    'target'    => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
    'link'      => '<path d="M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1"/><path d="M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1"/>',
    'pen'       => '<path d="M4 20l4-1 11-11-3-3L5 16z"/><path d="M14 6l3 3"/>',
    'shield'    => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
    'handshake' => '<path d="M3 11l4-4 5 3 5-3 4 4"/><path d="M7 7v6l5 4 5-4V7"/>',
    'trophy'    => '<path d="M8 21h8"/><path d="M12 17v4"/><path d="M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M17 5h3v2a3 3 0 0 1-3 3"/><path d="M7 5H4v2a3 3 0 0 0 3 3"/>',
    'heart'     => '<path d="M12 21s-7-4.5-9.5-9A5.5 5.5 0 0 1 12 6a5.5 5.5 0 0 1 9.5 6c-2.5 4.5-9.5 9-9.5 9z"/>',   // métier avancé : Citoyen engagé
];
$nbObtenus = count(array_filter($recompenses['badges'], fn($b) => $b['obtenu']));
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
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li>Mon portfolio</li></ol>
            <h1>Mon portfolio</h1>
            <p>Vos compétences et vos réalisations : c'est ce que voient les clients quand vous postulez.</p>
        </div>
    </section>
    <!-- Header End -->


    <!-- Portfolio Start -->
    <section class="section">
        <div class="container">
<?php if (!empty($flash)): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>" role="alert"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php if ($nouveaux !== []): ?>
            <div class="badge-unlock" data-celebrate role="status">
                <strong>Nouveau badge débloqué !</strong>
                <span><?= e(implode(' · ', $nouveaux)) ?></span>
            </div>
<?php endif; ?>

            <!-- Niveau et vérification -->
            <div class="grid portfolio-top">
                <div class="card level-card">
                    <div class="level-head">
                        <div class="level-rank" aria-hidden="true"><?= (int) $recompenses['rang'] ?></div>
                        <div>
                            <span class="level-label">Niveau</span>
                            <h3><?= e($recompenses['niveau']) ?></h3>
                        </div>
                        <div class="level-points"><strong data-count="<?= (int) $recompenses['points'] ?>"><?= (int) $recompenses['points'] ?></strong><span>points</span></div>
                    </div>
                    <div class="level-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $recompenses['progression'] ?>" aria-label="Progression vers le niveau suivant">
                        <span style="width:<?= (int) $recompenses['progression'] ?>%"></span>
                    </div>
                    <p class="text-muted level-next"><?= $recompenses['suivant'] !== null
                        ? 'Encore <strong>' . (int) $recompenses['manque'] . ' points</strong> pour devenir <strong>' . e($recompenses['suivant']) . '</strong>.'
                        : 'Niveau maximum atteint : bravo !' ?></p>
                    <details class="bareme">
                        <summary>Comment gagner des points ?</summary>
                        <ul>
                            <li><strong>+<?= $points['realisation'] ?></strong> par réalisation publiée</li>
                            <li><strong>+<?= $points['lien'] ?></strong> si elle a un lien, <strong>+<?= $points['description'] ?></strong> si sa description est détaillée</li>
                            <li><strong>+<?= $points['verifie'] ?></strong> quand votre carte étudiante est vérifiée</li>
                            <li><strong>+<?= $points['acceptee'] ?></strong> par candidature acceptée, <strong>+<?= $points['payee'] ?></strong> par mission payée</li>
                        </ul>
                    </details>
                </div>

<?php $statutV = $verification['statut'] ?? null; ?>
                <div class="card verif-card verif-<?= e($statutV ?? 'aucune') ?>">
                    <div class="verif-icon" aria-hidden="true"><svg class="icon" width="30" height="30" viewBox="0 0 24 24"><?= $iconesBadges['shield'] ?></svg></div>
<?php if ($statutV === 'verifiee'): ?>
                    <h3>Étudiant vérifié</h3>
                    <p class="text-muted">Votre carte étudiante a été vérifiée<?= $verification['validation_auto'] ? ' automatiquement par OCR' : ' par l\'équipe Mahara' ?> le <?= dateFr($verification['date_traitement']) ?>. Les clients voient ce badge sur vos candidatures.</p>
<?php elseif ($statutV === 'en_attente'): ?>
                    <h3>Vérification en cours</h3>
                    <p class="text-muted">Votre carte (score OCR <?= (int) $verification['score'] ?>/100) attend la validation d'un administrateur.</p>
                    <a href="index.php?page=verification-etudiant" class="btn btn-outline btn-sm">Remplacer la photo</a>
<?php elseif ($statutV === 'refusee'): ?>
                    <h3>Carte refusée</h3>
                    <p class="text-muted">Motif : <?= e($verification['motif_refus'] ?? '—') ?></p>
                    <a href="index.php?page=verification-etudiant" class="btn btn-primary btn-sm">Envoyer une nouvelle photo</a>
<?php else: ?>
                    <h3>Faites vérifier votre carte étudiante</h3>
                    <p class="text-muted">Une photo suffit : notre lecture automatique (OCR) la vérifie en quelques secondes. Vous gagnez le badge « Étudiant vérifié » et +<?= $points['verifie'] ?> points.</p>
                    <a href="index.php?page=verification-etudiant" class="btn btn-primary btn-sm">Vérifier ma carte</a>
<?php endif; ?>
                </div>
            </div>

            <!-- Badges -->
            <div class="card" style="margin-bottom:28px">
                <div class="section-head" style="margin-bottom:18px"><div><h3>Mes badges</h3><p><?= $nbObtenus ?> sur <?= count($recompenses['badges']) ?> débloqués</p></div></div>
                <div class="badge-grid">
<?php foreach ($recompenses['badges'] as $b): ?>
                    <div class="badge-item <?= $b['obtenu'] ? 'obtenu' : 'verrouille' ?><?= in_array($b['titre'], $nouveaux, true) ? ' nouveau' : '' ?>" title="<?= e($b['description']) ?>">
                        <span class="badge-medal" aria-hidden="true"><svg class="icon" width="26" height="26" viewBox="0 0 24 24"><?= $iconesBadges[$b['icone']] ?></svg></span>
                        <strong><?= e($b['titre']) ?></strong>
                        <small><?= e($b['description']) ?></small>
<?php if (!$b['obtenu']): ?>
                        <span class="badge-progress" aria-label="Progression <?= $b['actuel'] ?> sur <?= $b['objectif'] ?>"><span style="width:<?= (int) round($b['actuel'] / $b['objectif'] * 100) ?>%"></span></span>
                        <small class="badge-count"><?= $b['actuel'] ?> / <?= $b['objectif'] ?></small>
<?php else: ?>
                        <small class="badge-ok">Obtenu</small>
<?php endif; ?>
                    </div>
<?php endforeach; ?>
                </div>
            </div>

            <div class="card" style="margin-bottom:28px">
                <div class="section-head" style="margin-bottom:16px"><div><h3>Mes compétences</h3><p>Chaque réalisation est rattachée à une compétence : elles s'ajoutent ici automatiquement.</p></div></div>
                <div class="tag-list">
<?php if ($parCompetence === []): ?>
                    <span class="text-muted">Ajoutez une première réalisation pour faire apparaître vos compétences.</span>
<?php endif; ?>
<?php if ($parCompetence !== []): ?>
                    <a href="index.php?page=portfolio" class="badge badge-lien<?= $filtreCompetence === 0 ? ' actif' : '' ?>"<?= $filtreCompetence === 0 ? ' aria-current="true"' : '' ?>>Toutes · <?= (int) $nbTotal ?></a>
<?php endif; ?>
<?php foreach ($parCompetence as $idComp => $c): ?>
                    <a href="index.php?page=portfolio&amp;competence=<?= (int) $idComp ?>" class="badge badge-lien<?= $filtreCompetence === $idComp ? ' actif' : '' ?>"<?= $filtreCompetence === $idComp ? ' aria-current="true"' : '' ?> title="Voir seulement mes réalisations en <?= e($c['nom']) ?>"><?= e($c['nom']) ?> · <?= $c['nb'] ?> réalisation<?= $c['nb'] > 1 ? 's' : '' ?></a>
<?php endforeach; ?>
                </div>
            </div>

<?php $nb = count($realisations); ?>
            <div class="section-head"><div><h2>Mes réalisations</h2><p><?= $nb ?> réalisation<?= $nb > 1 ? 's' : '' ?> publiée<?= $nb > 1 ? 's' : '' ?><?= $filtreCompetence > 0 ? ' en « ' . e($parCompetence[$filtreCompetence]['nom']) . ' » · <a href="index.php?page=portfolio">tout afficher</a>' : '' ?></p></div><a href="index.php?page=ajouter-realisation" class="btn btn-primary"><svg class="icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg> Ajouter une réalisation</a></div>
<?php if ($realisations === []): ?>
            <div class="card empty-state">
                <h3>Votre portfolio est vide</h3>
                <p class="text-muted">Montrez ce que vous savez faire : un logo, un site, une traduction… Les clients le verront quand vous postulez.</p>
                <a href="index.php?page=ajouter-realisation" class="btn btn-primary">Ajouter ma première réalisation</a>
            </div>
<?php else: ?>
            <div class="grid grid-3">
<?php foreach ($realisations as $r): ?>
                    <article class="card mission-card">
<?php if (($urlImage = App\Models\ImageRealisation::url($r['image'] ?? null)) !== null): ?>
                        <img class="rea-image" src="<?= e($urlImage) ?>" alt="" loading="lazy">
<?php endif; ?>
                        <div class="top"><a href="index.php?page=portfolio&amp;competence=<?= (int) $r['id_competence'] ?>" class="badge badge-lien"><?= e($r['competence']) ?></a><span class="text-muted" style="font-size:14px;font-weight:700"><?= dateFr($r['date_realisation']) ?></span></div>
                        <h3><?= e($r['titre']) ?></h3>
                        <p class="text-muted"><?= e($r['description'] ?? '') ?></p>
<?php $pts = $points['realisation'] + (!empty($r['lien']) ? $points['lien'] : 0) + (mb_strlen((string) $r['description']) >= 50 ? $points['description'] : 0); ?>
                        <span class="points-chip" title="Points rapportés par cette réalisation">+<?= $pts ?> pts</span>
<?php if (!empty($r['visible_accueil'])): ?>
                        <small class="text-muted">Affichée sur la page d'accueil, sans votre nom</small>
<?php endif; ?>
                        <div class="card-actions">
<?php if (!empty($r['lien'])): ?>
                            <a href="<?= e($r['lien']) ?>" class="btn btn-outline btn-sm" target="_blank" rel="noopener noreferrer">Voir le lien</a>
<?php else: ?>
                            <span class="text-muted" style="font-size:14px">Pas de lien</span>
<?php endif; ?>
                            <a href="index.php?page=ajouter-realisation&amp;id=<?= (int) $r['id_realisation'] ?>" class="btn btn-outline btn-sm">Modifier</a>
                            <form method="post" action="index.php?page=portfolio" style="display:inline">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id_realisation" value="<?= (int) $r['id_realisation'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm btn-danger" data-confirm="Supprimer cette réalisation ?">Supprimer</button>
                            </form>
                        </div>
                    </article>
<?php endforeach; ?>
            </div>
<?php endif; ?>
        </div>
    </section>
    <!-- Portfolio End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
<script src="app/Views/front/assets/js/portfolio.js"></script>
</body>

</html>
