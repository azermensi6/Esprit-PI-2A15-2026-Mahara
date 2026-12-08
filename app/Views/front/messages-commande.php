<?php $pageTitle='Mahara | Messages de commande'; $currentPage='messages-commande'; $messages=$messages??[]; $flash=$flash??null; ?>
<!DOCTYPE html><html lang="fr"><head><?php require_once __DIR__.'/includes/head.php'; ?></head><body>
<?php require_once __DIR__.'/includes/spinner.php'; require_once __DIR__.'/includes/navbar.php'; ?>
<section class="page-header"><div class="container"><ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li>Commande #<?= (int)$order['id_commande'] ?></li></ol><h1>Messages sur la commande</h1><p><?= e($order['titre']) ?></p></div></section>
<section class="section"><div class="container"><div class="stack">
<?php if($flash): ?><div class="alert alert-<?= e($flash['type']??'info') ?>" role="status"><?= e($flash['message']??'') ?></div><?php endif; ?>
<?php foreach($messages as $message): ?><article class="card"><div class="top"><strong><?= e($message['expediteur']) ?><?= (int)$message['id_expediteur']===(int)$_SESSION['user_id']?' (vous)':'' ?></strong><span class="text-muted"><?= e(dateFr($message['date_creation'],true)) ?></span></div><p><?= nl2br(e($message['contenu'])) ?></p></article><?php endforeach; ?>
<?php if(!$messages): ?><article class="card"><p>Aucun message pour le moment. Vous pouvez démarrer la conversation ci-dessous.</p></article><?php endif; ?>
<form class="card" method="post" action="index.php?page=messages-commande"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id_commande" value="<?= (int)$order['id_commande'] ?>"><div class="form-group"><label for="contenu">Votre message</label><textarea class="form-control" id="contenu" name="contenu" rows="4" maxlength="4000" required></textarea></div><button class="btn btn-primary" type="submit">Envoyer</button></form>
<a href="<?= ($_SESSION['role']??'')==='client'?'index.php?page=mes-commandes':'index.php?page=mes-candidatures' ?>">Retour aux commandes</a>
</div></div></section><?php require_once __DIR__.'/includes/footer.php'; require_once __DIR__.'/includes/scripts.php'; ?></body></html>
