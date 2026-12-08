<section class="content"><div class="container-fluid">
  <div class="page-header"><h2>Factures confirmées</h2><p>Les factures listées ici ont un identifiant fournisseur et une date de confirmation enregistrée.</p></div>
  <form method="get" action="index.php" class="filter-form"><input type="hidden" name="page" value="admin-factures"><input type="hidden" name="p" value="1"><label>Recherche <input type="search" name="q" value="<?= e($q) ?>" maxlength="80" placeholder="Facture, service, client ou transaction"></label><button class="btn btn-primary btn-sm">Rechercher</button></form>
  <div class="card"><div class="table-responsive"><table class="table">
    <thead><tr><th>Facture</th><th>Prestation</th><th>Client</th><th>Étudiant</th><th>Montant</th><th>Référence fournisseur</th><th>Confirmation</th><th></th></tr></thead>
    <tbody><?php foreach($factures as $facture): ?><tr>
      <td><?= e($facture['numero_facture']) ?></td>
      <td><?= e($facture['prestation']) ?></td><td><?= e(trim($facture['prenom_client'].' '.$facture['nom_client'])) ?></td><td><?= e(trim($facture['prenom_etudiant'].' '.$facture['nom_etudiant'])) ?></td>
      <td><?= e(number_format((float)$facture['montant_final'],2,',',' ')) ?> TND</td><td><?= e($facture['reference_transaction']??'') ?></td>
      <td><?= e(dateFr($facture['date_paiement'],true)) ?></td>
      <td><a class="btn btn-primary btn-sm" href="index.php?page=admin-facture-pdf&amp;id=<?= (int)$facture['id_paiement'] ?>">PDF</a></td>
    </tr><?php endforeach; ?><?php if(!$factures): ?><tr><td colspan="8">Aucune transaction fournisseur confirmée.</td></tr><?php endif; ?></tbody>
  </table></div></div>
  <?php if($total>0): ?><nav aria-label="Pagination des factures" style="display:flex;gap:12px;align-items:center;margin:20px 0"><span>Page <?= (int)$page ?> / <?= (int)$pages ?> · <?= (int)$total ?> facture(s)</span><?php if($page>1): ?><a class="btn btn-light btn-sm" href="index.php?page=admin-factures&amp;p=<?= (int)($page-1) ?>&amp;q=<?= rawurlencode($q) ?>">Précédent</a><?php endif; ?><?php if($page<$pages): ?><a class="btn btn-light btn-sm" href="index.php?page=admin-factures&amp;p=<?= (int)($page+1) ?>&amp;q=<?= rawurlencode($q) ?>">Suivant</a><?php endif; ?></nav><?php endif; ?>
</div></section>
