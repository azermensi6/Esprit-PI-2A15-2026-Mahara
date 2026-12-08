<?php $pageTitle='Mahara | Mes factures'; $currentPage='mes-factures'; $factures=$factures??[]; ?>
<!DOCTYPE html><html lang="fr"><head><?php require_once __DIR__.'/includes/head.php'; ?></head><body>
<?php require_once __DIR__.'/includes/spinner.php'; require_once __DIR__.'/includes/navbar.php'; ?>
<section class="page-header"><div class="container"><ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li>Mes factures</li></ol><h1>Mes factures</h1><p>Historique des transactions confirmées par le fournisseur.</p></div></section>
<section class="section"><div class="container"><div class="stack">
<?php foreach($factures as $f): ?><article class="card"><div class="top"><h2><?= e($f['numero_facture']) ?></h2><span class="badge">Confirmée</span></div><p><?= e($f['prestation']) ?> · <?= e(dateFr($f['date_paiement'],true)) ?></p><p><?= e(number_format((float)$f['montant_final'],2,',',' ')) ?> TND · Référence <?= e($f['reference_transaction']) ?></p><a class="btn btn-primary btn-sm" href="index.php?page=facture&amp;id=<?= (int)$f['id_paiement'] ?>">Consulter</a><a class="btn btn-outline btn-sm" href="index.php?page=facture-pdf&amp;id=<?= (int)$f['id_paiement'] ?>">Télécharger PDF</a></article><?php endforeach; ?>
<?php if(!$factures): ?><article class="card"><p>Aucune facture payée n’est disponible. Les paiements de test ne figurent pas dans cet historique.</p></article><?php endif; ?>
</div></div></section><?php require_once __DIR__.'/includes/footer.php'; require_once __DIR__.'/includes/scripts.php'; ?></body></html>
