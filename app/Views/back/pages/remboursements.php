<section class="section"><div class="container-fluid">
  <div class="title-wrapper pt-30 mb-30"><h2>Demandes de remboursement</h2><p>Un remboursement ne peut être marqué terminé qu'après confirmation du prestataire.</p></div>
  <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>
  <form method="get" action="index.php" class="filter-form"><input type="hidden" name="page" value="admin-remboursements"><input type="hidden" name="p" value="1"><label>Recherche <input type="search" name="q" value="<?= e($q) ?>" maxlength="80" placeholder="Client, mission ou transaction"></label><label>Statut <select name="statut"><option value="">Tous</option><?php foreach (['demande','examen','accepte','refuse','rembourse'] as $status): ?><option value="<?= e($status) ?>" <?= $statut === $status ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select></label><button class="main-btn primary-btn btn-sm">Filtrer</button></form>
  <?php foreach ($demandes as $demande): ?>
    <article class="card-style" style="margin-bottom:18px">
      <h3>#<?= (int) $demande['id_remboursement'] ?> · <?= e($demande['mission']) ?></h3>
      <p>Client : <?= e($demande['client']) ?> · Transaction #<?= (int) $demande['id_paiement'] ?> · <?= number_format((float) $demande['montant'],2,',',' ') ?> TND · statut <?= e($demande['statut']) ?><?= !empty($demande['mode_test']) ? ' (test)' : '' ?></p>
      <p>Motif : <?= e($demande['motif']) ?> · <?= e($demande['explication']) ?></p>
      <details><summary>Historique de traitement</summary><ol><?php foreach ($historique[$demande['id_remboursement']] ?? [] as $event): ?><li><?= e($event['ancien_statut'] ?? 'Créée') ?> → <?= e($event['nouveau_statut']) ?> · <?= e(dateFr($event['date_action'],true)) ?><?php if ($event['acteur']): ?> · <?= e($event['acteur']) ?><?php endif; ?><?php if ($event['raison']): ?> · <?= e($event['raison']) ?><?php endif; ?></li><?php endforeach; ?></ol></details>
      <?php if (!empty($demande['justificatif'])): ?><p><a href="index.php?page=remboursement-document&amp;id=<?= (int) $demande['id_remboursement'] ?>">Voir le justificatif protégé</a></p><?php endif; ?>
      <?php if (in_array($demande['statut'], ['demande','examen'], true)): ?>
      <form method="post" action="index.php?page=admin-remboursements">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>"><input type="hidden" name="id_remboursement" value="<?= (int) $demande['id_remboursement'] ?>">
        <label>Décision <select name="statut" required><option value="examen">En cours d’examen</option><option value="accepte">Accepter (en attente du prestataire)</option><option value="refuse">Refuser</option></select></label>
        <label>Justification <textarea name="justification" minlength="10" maxlength="1000" required></textarea></label>
        <button class="main-btn primary-btn btn-sm" type="submit">Enregistrer</button>
      </form>
      <?php elseif ($demande['statut'] === 'accepte'): ?>
        <p>Demande acceptée par Mahara, mais remboursement réel non confirmé par un prestataire. Elle reste en attente.</p>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  <?php if (!$demandes): ?><article class="card-style">Aucune demande.</article><?php endif; ?>
  <?php if ($total > 0): ?><nav aria-label="Pagination des remboursements" class="pagination" style="display:flex;gap:12px;align-items:center;margin:20px 0"><span>Page <?= (int) $page ?> / <?= (int) $pages ?> · <?= (int) $total ?> demande(s)</span><?php if ($page > 1): ?><a class="main-btn light-btn btn-sm" href="index.php?page=admin-remboursements&amp;p=<?= (int) ($page - 1) ?>&amp;statut=<?= rawurlencode($statut) ?>&amp;q=<?= rawurlencode($q) ?>">Précédent</a><?php endif; ?><?php if ($page < $pages): ?><a class="main-btn light-btn btn-sm" href="index.php?page=admin-remboursements&amp;p=<?= (int) ($page + 1) ?>&amp;statut=<?= rawurlencode($statut) ?>&amp;q=<?= rawurlencode($q) ?>">Suivant</a><?php endif; ?></nav><?php endif; ?>
</div></section>
