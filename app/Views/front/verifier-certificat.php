<?php
/**
 * Vue publique : vérifier l'authenticité d'un certificat Mahara à partir de son code.
 * Reçoit : $code, $certificat (null si introuvable)
 */
$pageTitle   = 'Mahara | Vérifier un certificat';
$currentPage = 'verifier-certificat';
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
        <div class="container" style="max-width:680px">
            <h1 style="font-size:clamp(30px,4vw,42px)">🔎 Vérifier un certificat</h1>
            <p class="text-muted" style="margin:8px 0 20px">Un employeur peut vérifier ici qu'un certificat Mahara est authentique.</p>
            <form class="card" method="get" action="index.php" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-bottom:20px">
                <input type="hidden" name="page" value="verifier-certificat">
                <div class="form-group" style="flex:1;min-width:220px"><label for="code">Code du certificat (12 caractères)</label>
                    <input id="code" name="code" class="form-control" maxlength="20" value="<?= e(trim(chunk_split($code, 4, ' '))) ?>" placeholder="Ex. 3F9A 0C21 BE47" style="font-family:Consolas,monospace;letter-spacing:2px"></div>
                <button type="submit" class="btn btn-primary">Vérifier</button>
            </form>
<?php if ($code !== '' && $certificat): ?>
            <div class="alert alert-success" role="status">
                ✅ Certificat authentique : <strong><?= e($certificat['prenom'] . ' ' . $certificat['nom']) ?></strong> a terminé
                « <?= e($certificat['titre']) ?> » (<?= (int) $certificat['duree_heures'] ?> h) le <?= e(dateFr($certificat['date_fin'])) ?>.
            </div>
<?php elseif ($code !== ''): ?>
            <div class="alert alert-danger" role="alert">❌ Aucun certificat ne correspond à ce code. Vérifiez la saisie : ce document n'a peut-être pas été délivré par Mahara.</div>
<?php endif; ?>
        </div>
    </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>

</html>
