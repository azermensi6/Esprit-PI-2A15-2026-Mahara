<?php
/**
 * Vue : 2e étape de la connexion (double authentification, code Google Authenticator).
 * Reçoit : $erreur, $redirect, $retourParams, $csrfToken
 */
$pageTitle   = 'Mahara | Vérification en deux étapes';
$currentPage = 'connexion';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <section class="auth-wrap">
        <div class="container">
            <form class="card auth-card" style="margin:0 auto" action="index.php?page=double-authentification" method="post">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
<?php foreach ($retourParams ?? [] as $cle => $valeur): ?>
                <input type="hidden" name="retour[<?= e($cle) ?>]" value="<?= e($valeur) ?>">
<?php endforeach; ?>
                <div style="font-size:40px;line-height:1;margin-bottom:10px" aria-hidden="true">🔐</div>
                <h2 style="margin-bottom:6px">Vérification en deux étapes</h2>
                <p class="text-muted" style="margin-bottom:22px">Ouvrez Google Authenticator (ou Microsoft Authenticator) sur votre téléphone et saisissez le code à 6 chiffres affiché pour <strong>Mahara</strong>.</p>
<?php if ($erreur): ?>
                <div role="alert" class="alert alert-danger"><?= e($erreur) ?></div>
<?php endif; ?>
                <div class="form-group" style="margin-bottom:20px">
                    <label for="code">Code à 6 chiffres</label>
                    <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" autocomplete="one-time-code" class="form-control" style="font-size:24px;letter-spacing:6px;text-align:center" autofocus required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Vérifier et me connecter</button>
                <p class="text-muted" style="margin-top:16px;text-align:center;font-size:14px">Le code change toutes les 30 secondes. Téléphone perdu ? Contactez l'administration via <a href="mailto:contact@mahara.tn">contact@mahara.tn</a>.</p>
            </form>
        </div>
    </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>

</html>
