<?php
/**
 * Vue : vérifications des cartes étudiantes (P1, métier avancé OCR).
 * Reçoit : $verifications, $statuts, $statut (filtre), $flash
 */
$badges = ['en_attente' => 'warning-btn', 'verifiee' => 'success-btn', 'refusee' => 'danger-btn'];
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Vérifications étudiantes</h2>
                <p>P1 · Portfolio · cartes étudiantes lues par OCR (Tesseract.js)</p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item active" aria-current="page">Vérifications étudiantes</li></ol></nav>
            </div>
          </div>

<?php require __DIR__ . '/../partials/flash.php'; ?>

          <div class="tables-wrapper">
            <div class="card-style mb-30">
              <div class="table-toolbar">
                <form class="left" action="index.php" method="get">
                  <input type="hidden" name="page" value="admin-verifications">
                  <label for="recherche-table" style="position:absolute;left:-9999px">Rechercher</label>
                  <input id="recherche-table" type="search" class="form-control js-filtre-table" placeholder="Rechercher un étudiant" style="width:260px;max-width:100%" />
                  <label for="t-statut" style="position:absolute;left:-9999px">Statut</label>
                  <select id="t-statut" name="statut" class="form-control js-autosubmit" style="width:auto">
                    <option value="">Tous les statuts</option>
<?php foreach ($statuts as $k => $libelle): ?>
                    <option value="<?= $k ?>" <?= $statut === $k ? 'selected' : '' ?>><?= e($libelle) ?></option>
<?php endforeach; ?>
                  </select>
                </form>
              </div>
              <div class="table-wrapper">
                <table class="table">
                  <thead>
                    <tr><th>Étudiant</th><th>Score OCR</th><th>Éléments reconnus</th><th>Envoyée le</th><th>Statut</th><th style="text-align:right">Action</th></tr>
                  </thead>
                  <tbody>
<?php if ($verifications === []): ?>
                    <tr><td colspan="6" class="text-muted">Aucune carte envoyée pour le moment.</td></tr>
<?php endif; ?>
<?php foreach ($verifications as $v): ?>
                    <tr data-filtre>
                      <td class="min-width"><strong><?= e($v['prenom'] . ' ' . $v['nom']) ?></strong><br><small class="text-muted"><?= e($v['email']) ?></small></td>
                      <td>
                        <div class="score-pill score-<?= $v['score'] >= 80 ? 'haut' : ($v['score'] >= 50 ? 'moyen' : 'bas') ?>"><?= (int) $v['score'] ?>/100</div>
                      </td>
                      <td class="text-muted" style="font-size:13px"><?= e($v['details'] ?? '—') ?></td>
                      <td><?= dateFr($v['date_envoi'], true) ?></td>
                      <td><span class="status-btn <?= $badges[$v['statut']] ?? '' ?>"><?= e($statuts[$v['statut']] ?? $v['statut']) ?><?= $v['validation_auto'] ? ' · auto' : '' ?></span></td>
                      <td><div class="action"><a href="index.php?page=admin-verification-form&amp;id=<?= (int) $v['id_verification'] ?>" class="main-btn <?= $v['statut'] === 'en_attente' ? 'orange-btn' : 'light-btn' ?> btn-sm"><?= $v['statut'] === 'en_attente' ? 'Examiner' : 'Voir' ?></a></div></td>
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
