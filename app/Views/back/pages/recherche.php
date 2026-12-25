<?php
/**
 * Vue : résultats de la recherche globale du back office (barre de recherche de l'en-tête).
 * Reçoit : $q (mot-clé), $groupes (['Utilisateurs' => [['titre','detail','href'], …], …]), $total
 */
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Recherche</h2>
                <p>Utilisateurs, missions, entreprises, offres, formations et réclamations</p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item active" aria-current="page">Recherche</li></ol></nav>
            </div>
          </div>

<?php if (mb_strlen($q) < 2): ?>
          <div class="card-style mb-30">
            <div class="empty-state">
              <h3 style="margin-bottom:8px">Que cherchez-vous ?</h3>
              <p>Tapez au moins 2 caractères dans la barre de recherche en haut de la page (un nom, un e-mail, un titre de mission, d'offre ou de formation…).</p>
            </div>
          </div>
<?php elseif ($total === 0): ?>
          <div class="card-style mb-30">
            <div class="empty-state">
              <h3 style="margin-bottom:8px">Aucun résultat pour « <?= e($q) ?> »</h3>
              <p>Vérifiez l'orthographe ou essayez un mot plus court.</p>
            </div>
          </div>
<?php else: ?>
          <p class="mb-30" role="status"><strong><?= (int) $total ?></strong> résultat<?= $total > 1 ? 's' : '' ?> pour « <?= e($q) ?> »</p>

<?php foreach ($groupes as $nom => $resultats): ?>
          <div class="card-style mb-30">
            <div class="card-head"><h3><?= e($nom) ?></h3><span class="status-btn light-btn"><?= count($resultats) ?></span></div>
<?php foreach ($resultats as $r): ?>
            <div class="list-row">
              <div>
                <strong><a href="<?= e($r['href']) ?>"><?= e($r['titre']) ?></a></strong>
                <small><?= e($r['detail']) ?></small>
              </div>
            </div>
<?php endforeach; ?>
          </div>
<?php endforeach; ?>
<?php endif; ?>
        </div>
      </section>
      <!-- ========== section end ========== -->
