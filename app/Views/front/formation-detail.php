<?php
/**
 * Vue : détail d'une formation (front office).
 * Reçoit : $formation (Formation), $similaires (Formation[] de la même catégorie), $niveaux, $modes, $csrfToken
 *          métier avancé : $role, $inscription, $inscrits, $finPossible, $forum (null = pas d'accès), $flash
 */
$pageTitle   = 'Mahara | Détail de la formation';
$currentPage = 'formation-detail';

$niveau  = $niveaux[$formation->getNiveau()] ?? $formation->getNiveau();
$mode    = $modes[$formation->getMode()] ?? $formation->getMode();
// Prix affiché dans la devise choisie (prix() dans app/helpers.php), « Gratuite » sinon : HTML déjà échappé
$formatPrix = fn(float $p) => $p == 0 ? 'Gratuite' : prix($p, floor($p) == $p ? 0 : 2);
$prix       = $formatPrix($formation->getPrix());
$lienCategorie = 'index.php?page=formations&amp;categorie=' . $formation->getIdCategorieFormation();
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
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li><a href="index.php?page=formations">Formations</a></li><li><a href="<?= $lienCategorie ?>"><?= e($formation->getCategorie()) ?></a></li><li>Détail de la formation</li></ol>
            <h1><?= e($formation->getTitre()) ?></h1>
            <p><?= e($formation->getCategorie()) ?> · <?= e(mb_strtolower($niveau)) ?> · <?= $formation->getDureeHeures() ?> heures · <?= e(mb_strtolower($mode)) ?></p>
        </div>
    </section>
    <!-- Header End -->


    <!-- Detail Start -->
    <section class="section">
        <div class="container">
<?php if (!empty($flash)): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>" role="alert"><?= e($flash['message']) ?></div>
<?php endif; ?>
            <div class="detail-grid">
                <article class="card">
                    <div class="tag-list" style="margin-bottom:18px"><a href="<?= $lienCategorie ?>" class="badge badge-lien" title="Toutes les formations de cette catégorie"><?= e($formation->getCategorie()) ?></a><span class="badge badge-green"><?= e($niveau) ?></span><span class="badge badge-outline"><?= e($mode) ?></span></div>
                    <h3 style="margin-bottom:10px">Description</h3>
                    <p class="text-muted"><?= $formation->getDescription() !== null && $formation->getDescription() !== ''
                        ? nl2br(e($formation->getDescription()))
                        : 'Aucune description pour le moment.' ?></p>
                </article>
                <aside class="card">
                    <div class="info-row"><span>Prix</span><strong><?= $prix ?></strong></div>
                    <div class="info-row"><span>Durée</span><strong><?= $formation->getDureeHeures() ?> heures</strong></div>
                    <div class="info-row"><span>Mode</span><strong><?= e($mode) ?></strong></div>
                    <div class="info-row"><span>Niveau</span><strong><?= e($niveau) ?></strong></div>
                    <div class="info-row"><span>Date de début</span><strong><?= $formation->getDateDebut() !== null ? e(dateFr($formation->getDateDebut())) : 'À définir' ?></strong></div>
                    <div class="info-row"><span>Inscrits</span><strong><?= (int) ($inscrits ?? 0) ?></strong></div>
<?php if (($role ?? '') === 'etudiant'): ?>
                    <!-- Métier avancé : inscription, fin de formation et certificat -->
                    <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border)">
<?php if ($inscription === null): ?>
                        <form method="post" action="index.php?page=formation-action">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id_formation" value="<?= (int) $formation->getId() ?>">
                            <button type="submit" name="action" value="inscrire" class="btn btn-primary btn-block">M'inscrire à cette formation</button>
                        </form>
                        <p class="form-help" style="margin-top:8px">L'inscription vous ouvre le forum des participants. <?= $formation->getPrix() > 0 ? 'Le prix se règle auprès de l\'organisme de formation.' : '' ?></p>
<?php elseif ($inscription['statut'] === 'terminee'): ?>
                        <p><span class="badge badge-green">✓ Formation terminée</span></p>
                        <a href="index.php?page=certificat&amp;code=<?= e($inscription['code_certificat']) ?>" class="btn btn-primary btn-block" style="margin-top:10px">🎓 Voir mon certificat</a>
<?php else: ?>
                        <p><span class="badge">Inscrit depuis le <?= e(dateFr($inscription['date_inscription'])) ?></span></p>
<?php if (date('Y-m-d') >= $finPossible): ?>
                        <form method="post" action="index.php?page=formation-action" style="margin-top:10px">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id_formation" value="<?= (int) $formation->getId() ?>">
                            <button type="submit" name="action" value="terminer" class="btn btn-primary btn-block" data-confirm="Confirmez-vous avoir suivi toute la formation ? Votre certificat sera généré.">J'ai terminé · obtenir mon certificat</button>
                        </form>
<?php else: ?>
                        <p class="form-help" style="margin-top:8px">⏳ Certificat disponible à partir du <strong><?= e(dateFr($finPossible)) ?></strong> (<?= (int) $formation->getDureeHeures() ?> h à raison de <?= \App\Models\InscriptionFormation::HEURES_PAR_JOUR ?> h par jour).</p>
<?php endif; ?>
<?php endif; ?>
                    </div>
<?php endif; ?>
                    <p class="form-help" style="margin-top:16px">Ajoutez ensuite votre mini-projet à votre portfolio pour le montrer aux clients.</p>
                    <a href="index.php?page=formations" class="btn btn-outline btn-block" style="margin-top:16px">Retour aux formations</a>
                </aside>
            </div>

            <!-- Métier avancé : forum de la formation (participants inscrits + équipe Mahara) -->
            <div class="card" id="forum" style="margin-top:24px">
                <h3 style="margin-bottom:4px">💬 Forum des participants</h3>
<?php if ($forum === null): ?>
                <p class="text-muted"><?= ($role ?? '') === 'etudiant' ? 'Inscrivez-vous à la formation pour lire et écrire dans le forum.' : 'Le forum est réservé aux étudiants inscrits et à l\'équipe Mahara.' ?></p>
<?php else: ?>
                <p class="text-muted" style="margin-bottom:14px;font-size:14px">Posez vos questions, partagez vos ressources. Les nouveaux messages s'affichent automatiquement.</p>
                <form method="post" action="index.php?page=formation-action" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id_formation" value="<?= (int) $formation->getId() ?>">
                    <input type="hidden" name="action" value="forum">
                    <label for="forum-sujet" class="visually-hidden" style="position:absolute;left:-9999px">Nouveau sujet</label>
                    <textarea id="forum-sujet" name="contenu" class="form-control" style="flex:1;min-width:240px;min-height:60px" maxlength="2000" required placeholder="Nouvelle question ou nouveau sujet…"></textarea>
                    <button type="submit" class="btn btn-primary">Publier</button>
                </form>
                <div data-forum data-id="<?= (int) $formation->getId() ?>">
<?php $sujets = $forum; $idFormation = $formation->getId(); require __DIR__ . '/includes/forum.php'; ?>
                </div>
<?php endif; ?>
            </div>

            <!-- Jointure du module : autres formations de la même catégorie -->
            <div class="meme-categorie">
                <div class="section-head"><div><h2>Dans la même catégorie</h2><p><?= e($formation->getCategorie()) ?></p></div><a href="<?= $lienCategorie ?>" class="btn btn-outline btn-sm">Toute la catégorie</a></div>
                <?php if ($similaires === []): ?>
                    <p class="text-muted">C'est la seule formation de cette catégorie pour le moment.</p>
                <?php else: ?>
                <div class="grid grid-3">
                    <?php foreach ($similaires as $s): /** @var App\Models\Formation $s */ ?>
                    <article class="card mission-card">
                        <div class="top"><span class="badge badge-green"><?= e($niveaux[$s->getNiveau()] ?? $s->getNiveau()) ?></span><span class="price"><?= $formatPrix($s->getPrix()) ?></span></div>
                        <h3><?= e($s->getTitre()) ?></h3>
                        <div class="meta"><span><?= $s->getDureeHeures() ?> h</span><span><?= e($modes[$s->getMode()] ?? $s->getMode()) ?></span><?php if ($s->getDateDebut() !== null): ?><span>Début : <?= e(dateFr($s->getDateDebut())) ?></span><?php endif; ?></div>
                        <a href="index.php?page=formation-detail&amp;id=<?= $s->getId() ?>" class="btn btn-blue btn-sm" style="align-self:flex-start">Voir la formation</a>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <!-- Detail End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>

</html>
