<?php
/**
 * Vue : historique des candidatures (P4).
 * Reçoit : $evenements, $tableAbsente, $idCandidature, $csrfToken
 * Jointure : historique_candidature -> candidature -> mission / étudiant, et l'auteur de chaque changement.
 */
use App\Models\Historique;

$badges = ['en_attente' => 'light-btn', 'acceptee' => '', 'refusee' => 'danger-btn', 'livree' => 'success-btn'];
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Historique des candidatures</h2>
                <p>P4 · Candidatures et paiements · <?= $idCandidature > 0 ? 'candidature n° ' . (int) $idCandidature : count($evenements) . ' dernier(s) événement(s)' ?></p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item"><a href="index.php?page=admin-candidatures">Candidatures</a></li><li class="breadcrumb-item active" aria-current="page">Historique</li></ol></nav>
            </div>
          </div>

<?php if ($tableAbsente): ?>
          <div class="card-style mb-30" role="alert">
            <strong>La table de l'historique n'existe pas encore.</strong>
            Ouvrez <a href="index.php?page=admin-migrations">Mise à jour de la base</a> et exécutez <code>database/p4-candidatures-paiements.sql</code>.
          </div>
<?php endif; ?>

          <div class="tables-wrapper">
            <div class="card-style mb-30">
              <div class="left" style="margin-bottom:16px">
                <a href="index.php?page=admin-candidatures" class="main-btn btn-sm light-btn">Candidatures</a>
                <a href="index.php?page=admin-historique-candidatures" class="main-btn btn-sm primary-btn">Historique</a>
                <a href="index.php?page=admin-paiements" class="main-btn btn-sm light-btn">Paiements</a>
              </div>
              <div class="table-toolbar">
                <div class="left">
                  <label for="recherche-table" style="position:absolute;left:-9999px">Rechercher</label>
                  <input id="recherche-table" type="search" class="form-control js-filtre-table" placeholder="Rechercher une mission, un étudiant, un statut…" style="width:300px;max-width:100%" />
<?php if ($idCandidature > 0): ?>
                  <a href="index.php?page=admin-historique-candidatures" class="main-btn light-btn btn-sm">Toutes les candidatures</a>
<?php endif; ?>
                </div>
              </div>
              <div class="table-wrapper">
                <table class="table">
                  <thead>
                    <tr><th>Date</th><th>Candidature</th><th>Mission</th><th>Étudiant</th><th>Changement</th><th>Par</th><th>Raison</th></tr>
                  </thead>
                  <tbody>
<?php if ($evenements === []): ?>
                    <tr><td colspan="7" class="text-muted">Aucun événement enregistré.</td></tr>
<?php endif; ?>
<?php foreach ($evenements as $h): ?>
                    <tr data-filtre>
                      <td class="nowrap"><?= e(dateFr($h['date_action'], true)) ?></td>
                      <td class="nowrap"><a href="index.php?page=admin-historique-candidatures&amp;id=<?= (int) $h['id_candidature'] ?>">n° <?= (int) $h['id_candidature'] ?></a></td>
                      <td class="min-width"><a href="index.php?page=admin-mission-form&amp;id=<?= (int) $h['id_mission'] ?>"><?= e($h['mission']) ?></a></td>
                      <td><?= e($h['prenom_etudiant'] . ' ' . $h['nom_etudiant']) ?></td>
                      <td class="nowrap"><span class="status-btn <?= $badges[$h['nouveau_statut']] ?? '' ?>"><?= e(Historique::transition($h)) ?></span></td>
                      <td><?= e(Historique::acteur($h)) ?></td>
                      <td><?= $h['raison'] !== null ? e($h['raison']) : '<span class="text-muted">—</span>' ?></td>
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
