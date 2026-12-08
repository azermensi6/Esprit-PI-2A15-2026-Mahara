<section class="section">
  <div class="container-fluid">
    <h1>Historique des candidatures</h1>
    <p>Les événements enregistrés à partir de la mise en place de l'historique.</p>
    <div class="card">
      <table class="table">
        <thead><tr><th>Date</th><th>Candidature</th><th>Mission</th><th>Étudiant</th><th>Transition</th><th>Acteur</th><th>Raison</th></tr></thead>
        <tbody>
        <?php foreach ($historique as $ligne): ?>
          <tr>
            <td><?= e(dateFr($ligne['date_action'], true)) ?></td>
            <td>#<?= (int) $ligne['id_candidature'] ?></td>
            <td><?= e($ligne['mission']) ?></td>
            <td><?= e($ligne['etudiant']) ?></td>
            <td><?= e($ligne['ancien_statut'] ?? 'Création') ?> → <?= e($ligne['nouveau_statut']) ?></td>
            <td><?= e($ligne['acteur'] ?? 'Compte supprimé') ?></td>
            <td><?= e($ligne['raison'] ?? '—') ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$historique): ?><tr><td colspan="7">Aucun événement enregistré.</td></tr><?php endif; ?>
        </tbody>
      </table>
      <nav aria-label="Pagination historique">
        <?php if ($page > 1): ?><a class="btn btn-outline" href="index.php?page=admin-historique-candidatures&amp;p=<?= $page - 1 ?>">Précédent</a><?php endif; ?>
        <span>Page <?= $page ?> / <?= max(1, (int) ceil($total / $perPage)) ?></span>
        <?php if ($page * $perPage < $total): ?><a class="btn btn-outline" href="index.php?page=admin-historique-candidatures&amp;p=<?= $page + 1 ?>">Suivant</a><?php endif; ?>
      </nav>
    </div>
  </div>
</section>
