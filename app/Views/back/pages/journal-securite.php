<?php
/**
 * Vue : journal des événements de sécurité du paiement (P4).
 * Reçoit : $evenements, $tableAbsente, $compteurs (24 h par niveau), $niveaux, $types, $niveau, $type
 */
$badges = ['info' => '', 'alerte' => 'warning-btn', 'critique' => 'danger-btn'];
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Journal de sécurité</h2>
                <p>Codes OTP de paiement, blocages, demandes abusives et paiements en double évités · 300 derniers événements</p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item active" aria-current="page">Journal de sécurité</li></ol></nav>
            </div>
          </div>

<?php if ($tableAbsente): ?>
          <div class="card-style mb-30" role="alert">
            <strong>Le journal n'existe pas encore.</strong>
            Ouvrez <a href="index.php?page=admin-migrations">Mise à jour de la base</a> et exécutez <code>database/p4-paiements-avances.sql</code>.
          </div>
<?php endif; ?>

          <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px">
<?php foreach ($niveaux as $cle => $libelle): ?>
            <a href="index.php?page=admin-journal-securite&amp;niveau=<?= e($cle) ?>" class="card-style" style="padding:14px 20px;min-width:170px;text-decoration:none<?= $niveau === $cle ? ';outline:2px solid var(--orange)' : '' ?>">
              <small class="text-muted"><?= e($libelle) ?> · 24 h</small><br><strong style="font-size:22px"><?= (int) $compteurs[$cle] ?></strong>
            </a>
<?php endforeach; ?>
          </div>

          <div class="tables-wrapper">
            <div class="card-style mb-30">
              <div class="table-toolbar">
                <form class="left" action="index.php" method="get">
                  <input type="hidden" name="page" value="admin-journal-securite">
                  <label for="recherche-table" style="position:absolute;left:-9999px">Rechercher</label>
                  <input id="recherche-table" type="search" class="form-control js-filtre-table" placeholder="Rechercher un membre, une IP, une mission" style="width:280px;max-width:100%" />
                  <label for="j-niveau" style="position:absolute;left:-9999px">Niveau</label>
                  <select id="j-niveau" name="niveau" class="form-control js-autosubmit" style="width:auto">
                    <option value="">Tous les niveaux</option>
<?php foreach ($niveaux as $cle => $libelle): ?>
                    <option value="<?= e($cle) ?>"<?= $niveau === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option>
<?php endforeach; ?>
                  </select>
                  <label for="j-type" style="position:absolute;left:-9999px">Type</label>
                  <select id="j-type" name="type" class="form-control js-autosubmit" style="width:auto">
                    <option value="">Tous les événements</option>
<?php foreach ($types as $cle => [$libelle]): ?>
                    <option value="<?= e($cle) ?>"<?= $type === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option>
<?php endforeach; ?>
                  </select>
<?php if ($niveau !== '' || $type !== ''): ?>
                  <a href="index.php?page=admin-journal-securite" class="main-btn light-btn btn-sm">Effacer</a>
<?php endif; ?>
                </form>
              </div>
              <div class="table-wrapper">
                <table class="table">
                  <thead>
                    <tr><th>Date</th><th>Niveau</th><th>Événement</th><th>Membre</th><th>Mission</th><th>Détails</th><th>IP</th></tr>
                  </thead>
                  <tbody>
<?php if ($evenements === []): ?>
                    <tr><td colspan="7" class="text-muted">Aucun événement.</td></tr>
<?php endif; ?>
<?php foreach ($evenements as $ev): ?>
                    <tr data-filtre>
                      <td class="nowrap"><?= e(dateFr($ev['date_evenement'], true)) ?></td>
                      <td><span class="status-btn <?= $badges[$ev['niveau']] ?? '' ?>"><?= e($niveaux[$ev['niveau']] ?? $ev['niveau']) ?></span></td>
                      <td><?= e($types[$ev['type']][0] ?? $ev['type']) ?></td>
                      <td>
<?php if ($ev['id_utilisateur']): ?>
                        <a href="index.php?page=admin-utilisateur-form&amp;id=<?= (int) $ev['id_utilisateur'] ?>"><?= e(trim($ev['prenom'] . ' ' . $ev['nom'])) ?></a>
                        <br><small class="text-muted"><?= e($ev['email']) ?></small>
<?php else: ?>
                        <span class="text-muted">—</span>
<?php endif; ?>
                      </td>
                      <td><?= $ev['mission'] !== null ? e($ev['mission']) : '<span class="text-muted">—</span>' ?></td>
                      <td><?= e($ev['details'] ?? '') ?></td>
                      <td><code><?= e($ev['ip'] ?? '') ?></code></td>
                    </tr>
<?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </section>
      <!-- ========== section end ========== -->
