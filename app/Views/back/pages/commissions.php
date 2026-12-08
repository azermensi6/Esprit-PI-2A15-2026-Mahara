<section class="section">
  <div class="container-fluid">
    <h1>Commissions Mahara</h1>
    <p>Les taux sont enregistrés par catégorie ou en taux global. Chaque nouvelle opération conserve son propre taux.</p>
    <div class="card">
      <h2>Modifier un taux</h2>
      <form method="post" action="index.php?page=admin-commissions" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
        <label>Portée
          <select name="id_categorie">
            <option value="">Taux global</option>
            <?php foreach ($categories as $categorie): ?>
              <option value="<?= (int) $categorie['id_categorie'] ?>">Catégorie : <?= e($categorie['nom']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Taux (%) <input type="number" name="taux" min="0" max="100" step="0.01" required></label>
        <button class="main-btn primary-btn btn-hover" type="submit">Enregistrer le taux</button>
      </form>
    </div>
    <div class="card">
      <h2>Taux actifs</h2>
      <table class="table"><thead><tr><th>Portée</th><th>Taux</th><th>Modifié le</th></tr></thead><tbody>
        <?php foreach ($taux as $ligne): ?>
          <tr><td><?= e($ligne['categorie'] ?? 'Global') ?></td><td><?= number_format((float) $ligne['taux'], 2, ',', ' ') ?> %</td><td><?= e(dateFr($ligne['date_modification'], true)) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table>
    </div>
    <div class="card">
      <h2>Commissions issues de paiements réels confirmés</h2>
      <p><?= number_format((float) $revenus, 2, ',', ' ') ?> TND</p>
      <p>Les opérations locales sont en mode test et ne comptent pas comme revenu.</p>
    </div>
    <div class="card"><h2>Revenus par mois</h2><table class="table"><thead><tr><th>Mois</th><th>Commission</th></tr></thead><tbody><?php foreach($mensuel as $row): ?><tr><td><?= e($row['mois']) ?></td><td><?= number_format((float)$row['montant'],2,',',' ') ?> TND</td></tr><?php endforeach; ?><?php if(!$mensuel): ?><tr><td colspan="2">Aucun revenu confirmé hors test.</td></tr><?php endif; ?></tbody></table></div>
    <div class="card"><h2>Revenus par étudiant</h2><table class="table"><thead><tr><th>Étudiant</th><th>Transactions</th><th>Commission</th></tr></thead><tbody><?php foreach($parEtudiant as $row): ?><tr><td><?= e($row['prenom'].' '.$row['nom']) ?></td><td><?= (int)$row['transactions'] ?></td><td><?= number_format((float)$row['commission'],2,',',' ') ?> TND</td></tr><?php endforeach; ?><?php if(!$parEtudiant): ?><tr><td colspan="3">Aucune donnée.</td></tr><?php endif; ?></tbody></table></div>
    <div class="card"><h2>Revenus par catégorie</h2><table class="table"><thead><tr><th>Catégorie</th><th>Transactions</th><th>Commission</th></tr></thead><tbody><?php foreach($parCategorie as $row): ?><tr><td><?= e($row['nom']) ?></td><td><?= (int)$row['transactions'] ?></td><td><?= number_format((float)$row['commission'],2,',',' ') ?> TND</td></tr><?php endforeach; ?><?php if(!$parCategorie): ?><tr><td colspan="3">Aucune donnée.</td></tr><?php endif; ?></tbody></table></div>
    <div class="card"><h2>Transactions réelles (200 plus récentes)</h2><div class="table-responsive"><table class="table"><thead><tr><th>Référence</th><th>Mission</th><th>Client / étudiant</th><th>Date</th><th>Montant final</th><th>Taux</th><th>Commission</th><th>Statut</th></tr></thead><tbody><?php foreach($transactions as $row): ?><tr><td><?= e($row['reference_transaction']?:'—') ?></td><td><?= e($row['titre']) ?></td><td><?= e($row['client']) ?><br><?= e($row['etudiant']) ?></td><td><?= e(dateFr($row['date_paiement'],true)) ?></td><td><?= number_format((float)$row['montant'],2,',',' ') ?> TND</td><td><?= number_format((float)$row['taux_commission'],2,',',' ') ?> %</td><td><?= number_format((float)$row['montant_commission'],2,',',' ') ?> TND</td><td><?= e($row['statut']) ?></td></tr><?php endforeach; ?><?php if(!$transactions): ?><tr><td colspan="8">Aucune transaction confirmée hors test.</td></tr><?php endif; ?></tbody></table></div></div>
  </div>
</section>
