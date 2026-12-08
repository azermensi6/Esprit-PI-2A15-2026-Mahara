<?php
/**
 * Vue : détail d'une formation (front office).
 * Reçoit : $formation (Formation), $niveaux, $modes, $csrfToken
 *          métier avancé : $role, $inscription, $inscrits, $finPossible, $forum (null = pas d'accès), $flash
 */
$pageTitle   = 'Mahara | Détail de la formation';
$currentPage = 'formation-detail';

$niveau  = $niveaux[$formation->getNiveau()] ?? $formation->getNiveau();
$mode    = $modes[$formation->getMode()] ?? $formation->getMode();
$prix    = $formation->getPrix() == 0 ? 'Gratuite'
    : rtrim(rtrim(number_format($formation->getPrix(), 2, '.', ''), '0'), '.') . ' TND';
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
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li><a href="index.php?page=formations">Formations</a></li><li>Détail de la formation</li></ol>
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
                    <div class="tag-list" style="margin-bottom:18px"><span class="badge"><?= e($formation->getCategorie()) ?></span><span class="badge badge-green"><?= e($niveau) ?></span><span class="badge badge-outline"><?= e($mode) ?></span></div>
                    <h3 style="margin-bottom:10px">Description</h3>
                    <p class="text-muted"><?= $formation->getDescription() !== null && $formation->getDescription() !== ''
                        ? nl2br(e($formation->getDescription()))
                        : 'Aucune description pour le moment.' ?></p>
                </article>
                <aside class="card">
                    <div class="info-row"><span>Prix</span><strong><?= e($prix) ?></strong></div>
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
                        <p class="form-help" style="margin-top:8px">L'inscription t'ouvre le forum des participants. <?= $formation->getPrix() > 0 ? 'Le prix se règle auprès de l\'organisme de formation.' : '' ?></p>
<?php elseif ($inscription['statut'] === 'terminee'): ?>
                        <p><span class="badge badge-green">✓ Formation terminée</span></p>
                        <a href="index.php?page=certificat&amp;code=<?= e($inscription['code_certificat']) ?>" class="btn btn-primary btn-block" style="margin-top:10px">🎓 Voir mon certificat</a>
<?php else: ?>
                        <p><span class="badge">Inscrit depuis le <?= e(dateFr($inscription['date_inscription'])) ?></span></p>
<?php if (date('Y-m-d') >= $finPossible): ?>
                        <form method="post" action="index.php?page=formation-action" style="margin-top:10px">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id_formation" value="<?= (int) $formation->getId() ?>">
                            <button type="submit" name="action" value="terminer" class="btn btn-primary btn-block" data-confirm="Confirmes-tu avoir suivi toute la formation ? Ton certificat sera généré.">J'ai terminé · obtenir mon certificat</button>
                        </form>
<?php else: ?>
                        <p class="form-help" style="margin-top:8px">⏳ Certificat disponible à partir du <strong><?= e(dateFr($finPossible)) ?></strong> (<?= (int) $formation->getDureeHeures() ?> h à raison de <?= \App\Models\InscriptionFormation::HEURES_PAR_JOUR ?> h par jour).</p>
<?php endif; ?>
<?php endif; ?>
                    </div>
<?php endif; ?>
                    <p class="form-help" style="margin-top:16px">Ajoute ensuite ton mini-projet à ton portfolio pour le montrer aux clients.</p>
                    <a href="index.php?page=formations" class="btn btn-outline btn-block" style="margin-top:16px">Retour aux formations</a>
                </aside>
            </div>

            <!-- Métier avancé : forum de la formation (participants inscrits + équipe Mahara) -->
            <div class="card" id="forum" style="margin-top:24px">
                <h3 style="margin-bottom:4px">💬 Forum des participants</h3>
<?php if ($forum === null): ?>
                <p class="text-muted"><?= ($role ?? '') === 'etudiant' ? 'Inscris-toi à la formation pour lire et écrire dans le forum.' : 'Le forum est réservé aux étudiants inscrits et à l\'équipe Mahara.' ?></p>
<?php else: ?>
                <p class="text-muted" style="margin-bottom:14px;font-size:14px">Pose tes questions, partage tes ressources. Les nouveaux messages s'affichent automatiquement.</p>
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
        </div>
    </section>
    <!-- Detail End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>

</html>
