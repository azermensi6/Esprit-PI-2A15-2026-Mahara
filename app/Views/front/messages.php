<?php
/**
 * Vue : liste des conversations (messagerie intégrée). Reçoit : $conversations, $user, $csrfToken
 */
$pageTitle   = 'Mahara | Messages';
$currentPage = 'messages';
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
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li>Messages</li></ol>
            <h1>💬 Messages</h1>
            <p>Une conversation par candidature : échangez avec <?= $user['role'] === 'client' ? 'les étudiants qui ont postulé à vos missions' : 'les clients des missions auxquelles vous avez postulé' ?>.</p>
        </div>
    </section>

    <section class="section">
        <div class="container" style="max-width:860px">
<?php if ($conversations === []): ?>
            <div class="card empty-state">
                <h3>Aucune conversation</h3>
                <p class="text-muted"><?= $user['role'] === 'client' ? 'Les conversations s\'ouvrent dès qu\'un étudiant postule à une de vos missions.' : 'Postulez à une mission pour pouvoir échanger avec le client.' ?></p>
                <a class="btn btn-primary" href="index.php?page=<?= $user['role'] === 'client' ? 'publier-mission' : 'missions' ?>" style="margin-top:12px"><?= $user['role'] === 'client' ? 'Publier une mission' : 'Voir les missions' ?></a>
            </div>
<?php else: ?>
            <ul class="conv-liste">
<?php foreach ($conversations as $c): ?>
                <li>
                    <a href="index.php?page=conversation&amp;id=<?= (int) $c['id_candidature'] ?>">
                        <span>
                            <strong><?= e($c['interlocuteur']) ?></strong> · <span class="text-muted"><?= e($c['titre']) ?></span><br>
                            <small class="text-muted"><?= $c['dernier'] !== null ? e(mb_strimwidth($c['dernier'], 0, 90, '…')) . ' · ' . e(dateFr($c['date_dernier'], true)) : 'Aucun message pour le moment : dites bonjour 👋' ?></small>
                        </span>
<?php if ((int) $c['non_lus'] > 0): ?>
                        <span class="non-lus" aria-label="<?= (int) $c['non_lus'] ?> message(s) non lu(s)"><?= (int) $c['non_lus'] ?></span>
<?php endif; ?>
                    </a>
                </li>
<?php endforeach; ?>
            </ul>
<?php endif; ?>
        </div>
    </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>

</html>
