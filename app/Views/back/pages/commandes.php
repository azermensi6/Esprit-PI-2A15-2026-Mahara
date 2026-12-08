<?php $escrowLabels=['paiement_test'=>'Intention test','livraison_soumise'=>'Livrable soumis','validation_client'=>'Validation client','liberation_simulee'=>'Libération simulée (sans transfert)']; ?>
<section class="section"><div class="container-fluid">
  <div class="title-wrapper pt-30 mb-30"><h2>Commandes</h2><p>Suivi des échéances, du statut de paiement et des parties concernées.</p></div>
  <div class="card-style">
    <form method="get" action="index.php" class="filter-form">
      <input type="hidden" name="page" value="admin-commandes">
      <?php if($filters['id_candidature']): ?><input type="hidden" name="id_candidature" value="<?= (int)$filters['id_candidature'] ?>"><?php endif; ?>
      <label>Recherche <input type="search" name="q" maxlength="80" value="<?= e($filters['q']) ?>" placeholder="Mission, étudiant ou client"></label>
      <label>Statut <select name="statut"><option value="">Tous</option><?php foreach (['attente_paiement','paiement_confirme','fonds_reserves','livraison_attente','validation_client','fonds_liberes','litige','remboursement'] as $status): ?><option value="<?= e($status) ?>" <?= $filters['statut'] === $status ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $status)) ?></option><?php endforeach; ?></select></label>
      <button class="main-btn primary-btn btn-sm" type="submit">Filtrer</button>
    </form>
    <div class="table-wrapper"><table class="table">
      <thead><tr><th>Réf.</th><th>Mission</th><th>Client</th><th>Étudiant</th><th>Créée</th><th>Échéance</th><th>Commande</th><th>Paiement</th><th>Escrow test</th></tr></thead>
      <tbody>
      <?php foreach ($commandes as $commande): ?>
        <tr>
          <td>#<?= (int) $commande['id_commande'] ?></td><td><?= e($commande['mission']) ?></td>
          <td><?= e($commande['client']) ?></td><td><?= e($commande['etudiant']) ?></td>
          <td><?= e(dateFr($commande['date_creation'], true)) ?></td><td><?= e(dateFr($commande['date_limite'], true)) ?></td>
          <td><span class="status-btn <?= $commande['statut'] === 'litige' ? 'danger-btn' : '' ?>"><?= e(str_replace('_', ' ', $commande['statut'])) ?></span></td>
          <td><?= $commande['paiement_statut'] ? e($commande['paiement_statut']) . (!empty($commande['mode_test']) ? ' (test)' : '') : 'Aucun' ?></td>
          <td><?= !empty($commande['escrow_test_statut']) ? e($escrowLabels[$commande['escrow_test_statut']]??$commande['escrow_test_statut']).' · aucun fonds réel' : '—' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$commandes): ?><tr><td colspan="9">Aucune commande ne correspond aux filtres.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <nav aria-label="Pagination commandes">
      <?php if ($page > 1): ?><a class="main-btn light-btn btn-sm" href="index.php?<?= e(http_build_query(['page'=>'admin-commandes','q'=>$filters['q'],'statut'=>$filters['statut'],'id_candidature'=>$filters['id_candidature']?:null,'p'=>$page-1])) ?>">Précédent</a><?php endif; ?>
      <span>Page <?= $page ?> / <?= max(1, (int) ceil($total / $limit)) ?> · <?= $total ?> commande(s)</span>
      <?php if ($page * $limit < $total): ?><a class="main-btn light-btn btn-sm" href="index.php?<?= e(http_build_query(['page'=>'admin-commandes','q'=>$filters['q'],'statut'=>$filters['statut'],'id_candidature'=>$filters['id_candidature']?:null,'p'=>$page+1])) ?>">Suivant</a><?php endif; ?>
    </nav>
  </div>
</div></section>
