<section class="content">
  <div class="container-fluid">
    <h2>Signalements de sécurité</h2>
    <p>Seuls les événements de blocage OTP sont affichés. Les images sont facultatives, accessibles aux administrateurs et conservées au maximum 30 jours.</p>
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Événement</th><th>Utilisateur</th><th>Candidature</th><th>Réception</th><th>Échecs OTP</th><th>Statut</th><th>Image</th><th>Détail</th></tr></thead>
        <tbody>
        <?php foreach ($events as $event): ?>
          <tr>
            <td>#<?= (int) $event['id_evenement'] ?></td>
            <td><?= e($event['prenom'] . ' ' . $event['nom']) ?><br><?= e($event['email']) ?></td>
            <td><?= $event['id_candidature'] ? '#' . (int) $event['id_candidature'] : '—' ?></td>
            <td><?= e(dateFr($event['date_image_recue'] ?: $event['date_creation'], true)) ?></td>
            <td><?= (int) $event['echecs_otp'] ?></td>
            <td><?= $event['image_path'] ? ($event['statut_traitement'] === 'traite' ? 'Traité' : 'Nouveau') : 'Aucune image' ?></td>
            <td><?= $event['image_path'] ? '<a href="index.php?page=admin-securite-image&amp;id=' . (int) $event['id_evenement'] . '">Consulter</a>' : '—' ?></td>
            <td><a class="btn btn-sm btn-outline-primary" href="index.php?page=admin-securite-detail&amp;id=<?= (int) $event['id_evenement'] ?>">Ouvrir</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$events): ?><tr><td colspan="8">Aucun événement de sécurité.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
