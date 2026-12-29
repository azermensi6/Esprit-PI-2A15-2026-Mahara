<?php $pageTitle='Mahara | Mot de passe oublié'; $currentPage='connexion'; ?>
<!DOCTYPE html><html lang="fr"><head><?php require_once __DIR__.'/includes/head.php'; ?></head><body>
<?php require_once __DIR__.'/includes/spinner.php'; require_once __DIR__.'/includes/navbar.php'; ?>
<section class="auth-wrap"><div class="container"><form class="card auth-card" style="margin:0 auto" method="post" action="index.php?page=mot-de-passe-oublie">
<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><h2>Mot de passe oublié</h2><p>Indiquez l’adresse liée à votre compte. Si elle existe, vous recevrez un lien valable 30 minutes.</p>
<?php if($message!==''): ?><p role="status"><?= e($message) ?></p><?php endif; ?>
<div class="form-group"><label for="email">Email</label><input class="form-control" type="email" id="email" name="email" autocomplete="email" maxlength="100" required></div>
<button class="btn btn-primary btn-block" type="submit">Envoyer le lien</button><p style="text-align:center;margin-top:16px"><a href="index.php?page=connexion">Retour à la connexion</a></p>
</form></div></section><?php require_once __DIR__.'/includes/footer.php'; require_once __DIR__.'/includes/scripts.php'; ?></body></html>
