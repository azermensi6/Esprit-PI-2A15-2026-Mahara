<?php
/**
 * Vue : candidatures des étudiants et leur paiement (P4).
 * Reçoit : $candidatures, $compteurs, $filtres, $filtre, $statuts, $statutsPaiement, $flash, $csrfToken
 *          $livrables (P4 · preuve de livraison par candidature)
 * Jointure du module : candidature 1 ---- 0,1 paiement (colonne « Paiement »).
 */
$badges   = ['en_attente' => 'light-btn', 'acceptee' => '', 'refusee' => 'danger-btn', 'livree' => 'success-btn'];
$badgesP  = ['bloque' => 'warning-btn', 'libere' => 'success-btn', 'rembourse' => 'danger-btn'];
$tnd      = fn($montant) => number_format((float) $montant, 2, ',', ' ') . ' TND';
$livrables = $livrables ?? [];
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Candidatures</h2>
                <p>P4 · Candidatures et paiements · <?= count($candidatures) ?> candidature(s)<?= isset($filtres[$filtre]) ? ' « ' . e($filtres[$filtre]) . ' »' : '' ?></p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item active" aria-current="page">Candidatures</li></ol></nav>
            </div>
          </div>

<?php require __DIR__ . '/../partials/flash.php'; ?>

          <!-- Compteurs : un clic filtre la liste -->
          <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px">
<?php foreach ($filtres as $cle => $libelle): ?>
            <a href="index.php?page=admin-candidatures&amp;filtre=<?= e($cle) ?>" class="card-style" style="padding:14px 20px;min-width:150px;text-decoration:none<?= $filtre === $cle ? ';outline:2px solid var(--orange)' : '' ?>">
              <small class="text-muted"><?= e($libelle) ?></small><br><strong style="font-size:22px"><?= (int) ($compteurs[$cle] ?? 0) ?></strong>
            </a>
<?php endforeach; ?>
          </div>

          <div class="tables-wrapper">
            <div class="card-style mb-30">
              <div class="left" style="margin-bottom:16px">
                <a href="index.php?page=admin-candidatures" class="main-btn btn-sm primary-btn">Candidatures</a>
                <a href="index.php?page=admin-historique-candidatures" class="main-btn btn-sm light-btn">Historique</a>
                <a href="index.php?page=admin-paiements" class="main-btn btn-sm light-btn">Paiements</a>
              </div>
              <div class="table-toolbar">
                <form class="left" action="index.php" method="get">
                  <input type="hidden" name="page" value="admin-candidatures">
                  <label for="recherche-table" style="position:absolute;left:-9999px">Rechercher</label>
                  <input id="recherche-table" type="search" class="form-control js-filtre-table" placeholder="Rechercher une mission, un étudiant ou un client" style="width:300px;max-width:100%" />
                  <label for="c-filtre" style="position:absolute;left:-9999px">Statut</label>
                  <select id="c-filtre" name="filtre" class="form-control js-autosubmit" style="width:auto">
                    <option value="">Toutes les candidatures</option>
<?php foreach ($filtres as $cle => $libelle): ?>
                    <option value="<?= e($cle) ?>"<?= $filtre === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option>
<?php endforeach; ?>
                  </select>
<?php if ($filtre !== ''): ?>
                  <a href="index.php?page=admin-candidatures" class="main-btn light-btn btn-sm">Effacer</a>
<?php endif; ?>
                </form>
              </div>
              <div class="table-wrapper">
                <table class="table">
                  <thead>
                    <tr><th>#</th><th>Mission</th><th>Étudiant</th><th>Client</th><th>Prix proposé</th><th>Date</th><th>Candidature</th><th>Paiement</th></tr>
                  </thead>
                  <tbody>
<?php if ($candidatures === []): ?>
                    <tr><td colspan="8" class="text-muted">Aucune candidature ne correspond.</td></tr>
<?php endif; ?>
<?php foreach ($candidatures as $c): ?>
                    <tr data-filtre>
                      <td class="text-muted"><a href="index.php?page=admin-historique-candidatures&amp;id=<?= (int) $c['id_candidature'] ?>" title="Historique de la candidature n° <?= (int) $c['id_candidature'] ?>"><?= (int) $c['id_candidature'] ?></a></td>
                      <td class="min-width"><a href="index.php?page=admin-mission-form&amp;id=<?= (int) $c['id_mission'] ?>"><strong><?= e($c['mission']) ?></strong></a><br><small class="text-muted">Budget : <?= e($tnd($c['budget'])) ?></small></td>
                      <td><?= e($c['prenom_etudiant'] . ' ' . $c['nom_etudiant']) ?></td>
                      <td><?= e($c['prenom_client'] . ' ' . $c['nom_client']) ?></td>
                      <td class="nowrap"><?= $c['prix_propose'] !== null ? e($tnd($c['prix_propose'])) : '—' ?></td>
                      <td class="nowrap"><?= dateFr($c['date_candidature']) ?></td>
                      <td><span class="status-btn <?= $badges[$c['statut']] ?? '' ?>"><?= e($statuts[$c['statut']] ?? $c['statut']) ?></span>
<?php $livrable = $livrables[(int) $c['id_candidature']] ?? null; ?>
<?php if ($livrable): ?>
                        <br><small class="text-muted" title="<?= e($livrable['description']) ?>">📦 Livrable du <?= e(dateFr($livrable['date_depot'])) ?><?php if ($livrable['fichier']): ?> · <a href="index.php?page=livrable&amp;id=<?= (int) $livrable['id_livrable'] ?>">fichier</a><?php endif; ?></small>
<?php endif; ?>
                      </td>
                      <td class="nowrap">
<?php if ($c['id_paiement'] !== null): ?>
                        <a href="index.php?page=admin-paiement-form&amp;id=<?= (int) $c['id_paiement'] ?>" class="status-btn <?= $badgesP[$c['statut_paiement']] ?? '' ?>" title="Voir le paiement n° <?= (int) $c['id_paiement'] ?>"><?= e($statutsPaiement[$c['statut_paiement']] ?? $c['statut_paiement']) ?> · <?= e($tnd($c['montant'])) ?></a>
<?php elseif ($c['statut'] === 'acceptee'): ?>
                        <a href="index.php?page=admin-paiement-form&amp;candidature=<?= (int) $c['id_candidature'] ?>" class="main-btn orange-btn btn-sm">Créer le paiement</a>
<?php else: ?>
                        <span class="text-muted">Aucun</span>
<?php endif; ?>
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
