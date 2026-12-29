<?php $pageTitle='Mahara | Nouveau mot de passe'; $currentPage='connexion'; ?>
<!DOCTYPE html><html lang="fr"><head><?php require_once __DIR__.'/includes/head.php'; ?></head><body>
<?php require_once __DIR__.'/includes/spinner.php'; require_once __DIR__.'/includes/navbar.php'; ?>
<section class="auth-wrap"><div class="container"><div class="card auth-card" style="margin:0 auto"><h2>Nouveau mot de passe</h2>
<?php if($done): ?><p role="status">Mot de passe modifié. Vous pouvez maintenant vous connecter.</p><a class="btn btn-primary btn-block" href="index.php?page=connexion">Connexion</a>
<?php elseif(!$valid): ?><p role="alert">Ce lien est invalide, expiré ou déjà utilisé.</p><a href="index.php?page=mot-de-passe-oublie">Demander un nouveau lien</a>
<?php else: ?><form method="post" action="index.php?page=reinitialiser-mot-de-passe"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="token" value="<?= e($token) ?>">
<?php foreach($errors as $error): ?><p role="alert"><?= e($error) ?></p><?php endforeach; ?>
<div class="form-group"><label for="password">Nouveau mot de passe (8 caractères minimum)</label><input class="form-control" id="password" name="mot_de_passe" type="password" autocomplete="new-password" minlength="8" required></div>
<div class="form-group"><label for="confirmation">Confirmer le mot de passe</label><input class="form-control" id="confirmation" name="confirmation" type="password" autocomplete="new-password" minlength="8" required></div><button class="btn btn-primary btn-block" type="submit">Modifier le mot de passe</button></form><?php endif; ?>
</div></div></section><?php require_once __DIR__.'/includes/footer.php'; require_once __DIR__.'/includes/scripts.php'; ?></body></html>
