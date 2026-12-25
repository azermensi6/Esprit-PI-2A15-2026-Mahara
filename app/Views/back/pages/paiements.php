<?php
/**
 * Vue : paiements des candidatures acceptées (P4).
 * Reçoit : $paiements, $totaux ([statut => nb, total]), $statuts, $modes, $statut (filtre), $flash, $csrfToken
 * Jointure du module : chaque paiement affiche sa candidature (n°, statut, prix proposé) et sa mission.
 */
$badges  = ['bloque' => 'warning-btn', 'libere' => 'success-btn', 'rembourse' => 'danger-btn'];
$badgesC = ['en_attente' => 'light-btn', 'acceptee' => '', 'refusee' => 'danger-btn', 'livree' => 'success-btn'];
$statutsCandidature = App\Models\Candidature::STATUTS;
$tnd = fn($montant) => number_format((float) $montant, 2, ',', ' ') . ' TND';
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Paiements</h2>
                <p>P4 · Candidatures et paiements · <?= count($paiements) ?> paiement(s)<?= isset($statuts[$statut]) ? ' « ' . e($statuts[$statut]) . ' »' : '' ?></p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item active" aria-current="page">Paiements</li></ol></nav>
            </div>
          </div>

<?php require __DIR__ . '/../partials/flash.php'; ?>

          <!-- Compteurs par statut : un clic filtre la liste -->
          <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px">
<?php foreach ($statuts as $cle => $libelle): ?>
            <a href="index.php?page=admin-paiements&amp;statut=<?= e($cle) ?>" class="card-style" style="padding:14px 20px;min-width:170px;text-decoration:none<?= $statut === $cle ? ';outline:2px solid var(--orange)' : '' ?>">
              <small class="text-muted"><?= e($libelle) ?> · <?= (int) $totaux[$cle]['nb'] ?></small><br><strong style="font-size:22px"><?= e($tnd($totaux[$cle]['total'])) ?></strong>
            </a>
<?php endforeach; ?>
          </div>

          <div class="tables-wrapper">
            <div class="card-style mb-30">
              <div class="left" style="margin-bottom:16px">
                <a href="index.php?page=admin-candidatures" class="main-btn btn-sm light-btn">Candidatures</a>
                <a href="index.php?page=admin-paiements" class="main-btn btn-sm primary-btn">Paiements</a>
                <a href="index.php?page=admin-remboursements" class="main-btn btn-sm light-btn">Remboursements</a>
              </div>
              <div class="table-toolbar">
                <form class="left" action="index.php" method="get">
                  <input type="hidden" name="page" value="admin-paiements">
                  <label for="recherche-table" style="position:absolute;left:-9999px">Rechercher</label>
                  <input id="recherche-table" type="search" class="form-control js-filtre-table" placeholder="Rechercher une mission, un étudiant, un client ou une référence" style="width:300px;max-width:100%" />
                  <label for="p-statut" style="position:absolute;left:-9999px">Statut</label>
                  <select id="p-statut" name="statut" class="form-control js-autosubmit" style="width:auto">
                    <option value="">Tous les statuts</option>
<?php foreach ($statuts as $cle => $libelle): ?>
                    <option value="<?= e($cle) ?>"<?= $statut === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option>
<?php endforeach; ?>
                  </select>
<?php if ($statut !== ''): ?>
                  <a href="index.php?page=admin-paiements" class="main-btn light-btn btn-sm">Effacer</a>
<?php endif; ?>
                </form>
                <a href="index.php?page=admin-paiement-form" class="main-btn orange-btn"><svg class="icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg> Ajouter un paiement</a>
              </div>
              <div class="table-wrapper">
                <table class="table">
                  <thead>
                    <tr><th>#</th><th>Mission</th><th>Candidature</th><th>Étudiant</th><th>Client</th><th>Montant</th><th>Mode</th><th>Date</th><th>Statut</th><th style="text-align:right">Actions</th></tr>
                  </thead>
                  <tbody>
<?php if ($paiements === []): ?>
                    <tr><td colspan="10" class="text-muted">Aucun paiement<?= $statut !== '' ? ' avec ce statut' : ' enregistré' ?>.</td></tr>
<?php endif; ?>
<?php foreach ($paiements as $p): ?>
                    <tr data-filtre>
                      <td class="text-muted nowrap"><?= (int) $p['id_paiement'] ?><?php if (!empty($p['reference_transaction'])): ?><br><small><?= e($p['reference_transaction']) ?></small><?php endif; ?></td>
                      <td class="min-width"><a href="index.php?page=admin-mission-form&amp;id=<?= (int) $p['id_mission'] ?>"><strong><?= e($p['mission']) ?></strong></a></td>
                      <td class="nowrap">
                        n° <?= (int) $p['id_candidature'] ?>
                        <span class="status-btn <?= $badgesC[$p['statut_candidature']] ?? '' ?>"><?= e($statutsCandidature[$p['statut_candidature']] ?? $p['statut_candidature']) ?></span>
                        <?php if ($p['prix_propose'] !== null): ?><br><small class="text-muted">Prix proposé : <?= e($tnd($p['prix_propose'])) ?></small><?php endif; ?>
                      </td>
                      <td><?= e($p['prenom_etudiant'] . ' ' . $p['nom_etudiant']) ?></td>
                      <td><?= e($p['prenom_client'] . ' ' . $p['nom_client']) ?></td>
                      <td class="nowrap"><strong><?= e($tnd($p['montant'])) ?></strong></td>
                      <td><?= e($modes[$p['mode_paiement']] ?? $p['mode_paiement']) ?></td>
                      <td class="nowrap"><?= dateFr($p['date_paiement']) ?></td>
                      <td><span class="status-btn <?= $badges[$p['statut']] ?? '' ?>"><?= e($statuts[$p['statut']] ?? $p['statut']) ?></span></td>
                      <td>
                        <div class="action">
                          <a href="index.php?page=admin-paiement-form&amp;id=<?= (int) $p['id_paiement'] ?>" class="main-btn light-btn btn-sm">Modifier</a>
                          <form method="post" action="index.php?page=admin-paiements<?= $statut !== '' ? '&amp;statut=' . e($statut) : '' ?>" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id_paiement" value="<?= (int) $p['id_paiement'] ?>">
                            <button type="submit" name="supprimer" class="main-btn danger-btn-outline btn-sm" data-confirm="Supprimer ce paiement ?">Supprimer</button>
                          </form>
                        </div>
                      </td>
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
