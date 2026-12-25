<?php
/**
 * Vue : historique des notifications du membre connecté. Reçoit : $user, $notifications, $csrfToken
 */
$pageTitle   = 'Mahara | ' . t('notif.historique');
$currentPage = 'mes-notifications';
$icones = ['info' => '💡', 'mission' => '📋', 'candidature' => '📨', 'paiement' => '💳', 'message' => '💬',
           'reclamation' => '🛟', 'formation' => '🎓', 'avis' => '⭐', 'securite' => '🔐'];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <section class="section">
        <div class="container" style="max-width:820px">
            <div class="section-head">
                <div>
                    <h1 style="font-size:clamp(32px,4vw,44px)">🔔 <?= e(t('notif.historique')) ?></h1>
                    <p><?= count($notifications) ?> notification(s) · elles arrivent aussi en direct dans la cloche, en haut de chaque page.</p>
                </div>
            </div>
<?php if ($notifications === []): ?>
            <div class="card"><p class="text-muted"><?= e(t('notif.vide')) ?></p></div>
<?php else: ?>
            <ul class="notif-liste">
<?php foreach ($notifications as $n): ?>
                <li>
                    <<?= $n['lien'] ? 'a href="' . e($n['lien']) . '"' : 'div' ?> class="cloche-item<?= $n['lu'] ? '' : ' non-lue' ?>">
                        <span class="cloche-icone" aria-hidden="true"><?= $icones[$n['type']] ?? '💡' ?></span>
                        <span class="cloche-texte"><span><?= e($n['message']) ?></span><small><?= e(dateFr($n['date_creation'], true)) ?></small></span>
                    </<?= $n['lien'] ? 'a' : 'div' ?>>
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
