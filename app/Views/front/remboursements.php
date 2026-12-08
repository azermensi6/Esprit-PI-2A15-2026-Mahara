<?php
$pageTitle = 'Mahara | Remboursements';
$currentPage = 'remboursements';
$paiements = $paiements ?? [];
$demandes = $demandes ?? [];
?>
<!DOCTYPE html><html lang="fr"><head><?php require_once __DIR__ . '/includes/head.php'; ?></head><body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?><?php require_once __DIR__ . '/includes/navbar.php'; ?>
<section class="page-header"><div class="container"><h1>Mes demandes de remboursement</h1><p>Seules les transactions réelles confirmées peuvent faire l’objet d’une demande.</p></div></section>
<section class="section"><div class="container">
  <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
  <article class="card"><h2>Nouvelle demande</h2>
    <?php if (!$paiements): ?><p>Aucune transaction réelle éligible n’est disponible pour votre compte.</p><?php else: ?>
    <form method="post" enctype="multipart/form-data" action="index.php?page=remboursements">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
      <label>Transaction
        <select name="id_paiement" required><option value="">Choisir</option><?php foreach ($paiements as $p): ?><option value="<?= (int) $p['id_paiement'] ?>">#<?= (int) $p['id_paiement'] ?> · <?= e($p['mission']) ?> · <?= number_format((float) $p['montant'],2,',',' ') ?> TND</option><?php endforeach; ?></select>
      </label>
      <label>Motif <select name="motif" required><option value="">Choisir</option><?php foreach ($motifs as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
      <label>Explication <textarea name="explication" minlength="20" maxlength="2000" required></textarea></label>
      <label>Justificatif (PDF, JPG ou PNG; 5 Mo maximum) <input type="file" name="justificatif" accept="application/pdf,image/jpeg,image/png"></label>
      <button type="submit" class="btn btn-primary">Envoyer la demande</button>
    </form><?php endif; ?>
  </article>
  <article class="card" style="margin-top:24px"><h2>Historique</h2><div class="table-wrapper"><table class="data-table"><thead><tr><th>Date</th><th>Mission</th><th>Montant</th><th>Motif</th><th>Statut</th><th>Pièce jointe</th></tr></thead><tbody>
    <?php foreach ($demandes as $demande): ?><tr><td><?= e(dateFr($demande['date_demande'],true)) ?></td><td><?= e($demande['mission']) ?></td><td><?= number_format((float) $demande['montant'],2,',',' ') ?> TND</td><td><?= e($motifs[$demande['motif']] ?? $demande['motif']) ?></td><td><?= e($demande['statut']) ?><?php if ($demande['justification_admin']): ?><br><?= e($demande['justification_admin']) ?><?php endif; ?></td><td><?php if ($demande['justificatif']): ?><a href="index.php?page=remboursement-document&amp;id=<?= (int) $demande['id_remboursement'] ?>">Consulter</a><?php else: ?>—<?php endif; ?><details><summary>Historique</summary><ol><?php foreach ($historique[$demande['id_remboursement']] ?? [] as $event): ?><li><?= e($event['ancien_statut'] ?? 'Créée') ?> → <?= e($event['nouveau_statut']) ?> · <?= e(dateFr($event['date_action'],true)) ?><?php if ($event['acteur']): ?> · <?= e($event['acteur']) ?><?php endif; ?></li><?php endforeach; ?></ol></details></td></tr><?php endforeach; ?>
    <?php if (!$demandes): ?><tr><td colspan="6">Aucune demande envoyée.</td></tr><?php endif; ?>
  </tbody></table></div></article>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?><?php require_once __DIR__ . '/includes/scripts.php'; ?></body></html>
