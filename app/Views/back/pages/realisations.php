<?php
/**
 * Vue : réalisations publiées par les étudiants (P1, modération).
 * Reçoit : $realisations, $competences, $filtreCompetence (id, 0 = toutes), $nomCompetence, $flash, $csrfToken
 */
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Réalisations</h2>
                <p>Portfolio · <?= count($realisations) ?> réalisation(s)<?= $nomCompetence !== null ? ' en « ' . e($nomCompetence) . ' »' : ' publiée(s) par les étudiants' ?></p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item active" aria-current="page">Réalisations</li></ol></nav>
            </div>
          </div>

<?php require __DIR__ . '/../partials/flash.php'; ?>

          <div class="tables-wrapper">
            <div class="card-style mb-30">
              <div class="left" style="margin-bottom:16px">
                <a href="index.php?page=admin-competences" class="main-btn btn-sm light-btn">Compétences</a>
                <a href="index.php?page=admin-realisations" class="main-btn btn-sm primary-btn">Réalisations</a>
              </div>
              <div class="table-toolbar">
                <form class="left" action="index.php" method="get">
                  <input type="hidden" name="page" value="admin-realisations">
                  <label for="recherche-table" style="position:absolute;left:-9999px">Rechercher</label>
                  <input id="recherche-table" type="search" class="form-control js-filtre-table" placeholder="Rechercher une réalisation ou un étudiant" style="width:300px;max-width:100%" />
                  <label for="filtre-cat" style="position:absolute;left:-9999px">Compétence</label>
                  <select id="filtre-cat" name="competence" class="form-control js-autosubmit" style="width:auto">
                    <option value="">Toutes les compétences</option>
<?php foreach ($competences as $c): ?>
                    <option value="<?= (int) $c['id_competence'] ?>"<?= $filtreCompetence === (int) $c['id_competence'] ? ' selected' : '' ?>><?= e($c['nom']) ?></option>
<?php endforeach; ?>
                  </select>
<?php if ($filtreCompetence > 0): ?>
                  <a href="index.php?page=admin-realisations" class="main-btn light-btn btn-sm">Effacer</a>
<?php endif; ?>
                </form>
              </div>
              <div class="table-wrapper">
                <table class="table">
                  <thead>
                    <tr><th>#</th><th>Réalisation</th><th>Étudiant</th><th>Compétence</th><th>Date</th><th style="text-align:right">Actions</th></tr>
                  </thead>
                  <tbody>
<?php if ($realisations === []): ?>
                    <tr><td colspan="6" class="text-muted"><?= $filtreCompetence > 0 ? 'Aucune réalisation pour cette compétence.' : 'Aucune réalisation pour le moment.' ?></td></tr>
<?php endif; ?>
<?php foreach ($realisations as $r): ?>
                    <tr data-filtre>
                      <td class="text-muted"><?= (int) $r['id_realisation'] ?></td>
                      <td class="min-width"><?php if (($urlImage = App\Models\ImageRealisation::url($r['image'] ?? null)) !== null): ?><a href="<?= e($urlImage) ?>" target="_blank" rel="noopener"><img class="rea-vignette" src="<?= e($urlImage) ?>" alt="Image de <?= e($r['titre']) ?>" loading="lazy"></a><?php endif; ?><strong><?= e($r['titre']) ?></strong><?= !empty($r['visible_accueil']) ? ' <span class="status-btn">Sur l\'accueil</span>' : '' ?><?php if (!empty($r['lien'])): ?><br><a href="<?= e($r['lien']) ?>" target="_blank" rel="noopener noreferrer" style="font-size:13px">Voir le lien</a><?php endif; ?></td>
                      <td><?= e($r['etudiant']) ?></td>
                      <td><a href="index.php?page=admin-realisations&amp;competence=<?= (int) $r['id_competence'] ?>" class="status-btn" title="Toutes les réalisations de cette compétence"><?= e($r['competence']) ?></a></td>
                      <td><?= dateFr($r['date_realisation']) ?></td>
                      <td>
                        <div class="action">
                          <a href="index.php?page=admin-realisation-form&amp;id=<?= (int) $r['id_realisation'] ?>" class="main-btn light-btn btn-sm">Modifier</a>
<?php if (!empty($r['visible_accueil'])): ?>
                          <form method="post" action="index.php?page=admin-realisations<?= $filtreCompetence > 0 ? '&amp;competence=' . $filtreCompetence : '' ?>" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="masquer_id" value="<?= (int) $r['id_realisation'] ?>">
                            <button type="submit" class="main-btn light-btn btn-sm">Retirer de l'accueil</button>
                          </form>
<?php endif; ?>
                          <form method="post" action="index.php?page=admin-realisations<?= $filtreCompetence > 0 ? '&amp;competence=' . $filtreCompetence : '' ?>" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="delete_id" value="<?= (int) $r['id_realisation'] ?>">
                            <button type="submit" class="main-btn danger-btn-outline btn-sm" data-confirm="Supprimer cette réalisation ?">Supprimer</button>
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
