<?php
/**
 * Vue publique : Mahara Pass. Reçoit : $pass (null si le code n'existe pas ou n'est plus actif), $etat, $lien, $qr, $depart
 */
$pageTitle   = 'Mahara Pass';
$currentPage = 'mahara-pass';
?>
<!DOCTYPE html>
<html lang="<?= langue() ?>">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <main class="pass-page">
<?php if ($pass === null): ?>
        <h1><?= langue() === 'en' ? 'This Pass is not active' : 'Ce Pass n\'est pas actif' ?></h1>
        <p class="pass-absent"><?= langue() === 'en' ? 'Its owner turned it off or changed the code. Ask them for the new link.' : 'Son propriétaire l\'a désactivé ou a changé son code. Demandez-lui le nouveau lien.' ?></p>
<?php else: ?>
        <h1><?= $etat === 'public'
            ? e((langue() === 'en' ? 'Skills passport of ' : 'Passeport de ') . $pass['prenom'] . ' ' . $pass['nom'])
            : (langue() === 'en' ? 'Your skills, in one passport' : 'Vos compétences, dans un passeport') ?></h1>
<?php if (!empty($flash)): ?>
        <div class="container"><div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>" role="alert"><?= e($flash['message']) ?></div></div>
<?php endif; ?>
<?php require __DIR__ . '/includes/passeport.php'; ?>
<?php endif; ?>
    </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>

</html>
