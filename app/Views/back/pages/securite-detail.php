<section class="content">
  <div class="container-fluid">
    <h2>Signalement de sécurité #<?= (int) $event['id_evenement'] ?></h2>
    <div class="card p-3">
      <p><strong>Compte associé :</strong> <?= e($event['prenom'] . ' ' . $event['nom']) ?> (<?= e($event['email']) ?>)</p>
      <p><strong>Candidature :</strong> <?= $event['id_candidature'] ? '#' . (int) $event['id_candidature'] : '—' ?></p>
      <p><strong>Date de l’alerte :</strong> <?= e(dateFr($event['date_creation'], true)) ?></p>
      <p><strong>Date de réception de l’image :</strong> <?= $event['date_image_recue'] ? e(dateFr($event['date_image_recue'], true)) : 'Aucune image reçue' ?></p>
      <p><strong>Échecs OTP :</strong> <?= (int) $event['echecs_otp'] ?></p>
      <p><strong>Statut :</strong> <?= $event['image_path'] ? ($event['statut_traitement'] === 'traite' ? 'Traité' : 'Nouveau') : 'Aucune image disponible' ?></p>
      <?php if ($event['administrateur_traitement']): ?><p><strong>Traité par :</strong> <?= e($event['administrateur_traitement']) ?> · <?= e(dateFr($event['date_traitement'], true)) ?></p><?php endif; ?>
      <p><strong>Détail :</strong> <?= e($event['detail']) ?></p>
      <?php if ($event['image_path']): ?>
        <p><a class="btn btn-primary" href="index.php?page=admin-securite-image&amp;id=<?= (int) $event['id_evenement'] ?>" target="_blank" rel="noopener">Consulter l’image protégée</a></p>
        <?php if ($event['statut_traitement'] !== 'traite'): ?>
          <form method="post" action="index.php?page=admin-securite-traiter" class="d-inline">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= (int) $event['id_evenement'] ?>">
            <button class="btn btn-success" type="submit">Marquer comme traité</button>
          </form>
        <?php endif; ?>
        <form method="post" action="index.php?page=admin-securite-supprimer-image" class="d-inline" onsubmit="return confirm('Supprimer définitivement cette image ? L’événement de sécurité sera conservé.');">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
          <input type="hidden" name="id" value="<?= (int) $event['id_evenement'] ?>">
          <button class="btn btn-danger" type="submit">Supprimer l’image</button>
        </form>
      <?php endif; ?>
      <p class="mt-3">Politique : l’image est supprimée au plus tard 30 jours après l’alerte. La trace de l’événement et du consentement reste soumise à la purge d’audit existante.</p>
      <a href="index.php?page=admin-securite" class="btn btn-outline-secondary">Retour aux signalements</a>
    </div>
  </div>
</section>
