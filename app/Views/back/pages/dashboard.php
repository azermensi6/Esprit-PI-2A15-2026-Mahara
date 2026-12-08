<?php
/**
 * Vue : tableau de bord du back office (chiffres réels de la base).
 * Reçoit : $stats, $comptes, $nbComptes, $parCategorie, $dernieresMissions, $entreprises, $nbEntreprises, $statutsMission
 */
$roles  = ['etudiant' => ['Étudiant', 'warning-btn'], 'client' => ['Client', 'light-btn'], 'recruteur' => ['Recruteur', ''], 'admin' => ['Admin', '']];
$badges = ['ouverte' => '', 'en_cours' => 'warning-btn', 'terminee' => 'success-btn', 'annulee' => 'danger-btn'];
$maxCat = max(1, ...array_map(fn($c) => (int) $c['nb'], $parCategorie ?: [['nb' => 1]]));
$tnd    = fn(float $v) => number_format($v, 0, ',', ' ') . ' TND';
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Tableau de bord</h2>
                <p>Vue d'ensemble de la plateforme · <?= dateFr(date('Y-m-d')) ?></p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item active" aria-current="page">Tableau de bord</li></ol></nav>
            </div>
          </div>

          <div class="row-grid cols-4 mb-30">
            <a href="index.php?page=admin-utilisateurs&amp;role=etudiant" class="card-style icon-card" style="text-decoration:none;color:inherit"><div class="label">Étudiants inscrits</div><div class="value"><?= $stats['etudiants'] ?></div><div class="trend neutral"><?= $nbComptes ?> compte(s) à valider</div></a>
            <a href="index.php?page=admin-utilisateurs" class="card-style icon-card" style="text-decoration:none;color:inherit"><div class="label">Clients et recruteurs</div><div class="value"><?= $stats['pros'] ?></div><div class="trend neutral"><?= $stats['offres'] ?> offre(s) d'emploi</div></a>
            <a href="index.php?page=admin-missions&amp;statut=en_cours" class="card-style icon-card" style="text-decoration:none;color:inherit"><div class="label">Missions en cours</div><div class="value"><?= $stats['en_cours'] ?></div><div class="trend neutral"><?= $stats['ouvertes'] ?> ouverte(s) · <?= $stats['terminees'] ?> terminée(s)</div></a>
            <a href="index.php?page=admin-paiements" class="card-style icon-card" style="text-decoration:none;color:inherit"><div class="label">Volume versé aux étudiants</div><div class="value blue"><?= $tnd($stats['verse']) ?></div><div class="trend neutral"><?= $tnd($stats['bloque']) ?> bloqué(s) en attente</div></a>
          </div>

          <div class="row-grid cols-4 mb-30">
            <a href="index.php?page=admin-commandes" class="card-style icon-card" style="text-decoration:none;color:inherit"><div class="label">Commandes</div><div class="value"><?= (int) $stats['commandes'] ?></div><div class="trend neutral">Créées après acceptation</div></a>
            <a href="index.php?page=admin-reclamations" class="card-style icon-card" style="text-decoration:none;color:inherit"><div class="label">Commandes en litige</div><div class="value"><?= (int) $stats['retard'] ?></div><div class="trend neutral"><?= (int) $stats['reclamationsAutomatiques'] ?> réclamation(s) automatique(s)</div></a>
            <a href="index.php?page=admin-services" class="card-style icon-card" style="text-decoration:none;color:inherit"><div class="label">Services publiés</div><div class="value"><?= (int)$stats['services'] ?></div><div class="trend neutral">Catalogue étudiants</div></a>
            <a href="index.php?page=admin-historique-candidatures" class="card-style icon-card" style="text-decoration:none;color:inherit"><div class="label">Candidatures</div><div class="value"><?= (int)$stats['candidatures'] ?></div><div class="trend neutral"><?= (int)$stats['candidaturesEnAttente'] ?> en attente · <?= (int)$stats['candidaturesAcceptees'] ?> acceptées · <?= (int)$stats['candidaturesRefusees'] ?> refusées</div></a>
          </div>
          <div class="row-grid cols-4 mb-30">
            <a href="index.php?page=admin-utilisateurs&amp;role=client" class="card-style icon-card" style="text-decoration:none;color:inherit"><div class="label">Clients</div><div class="value"><?= (int)$stats['clients'] ?></div><div class="trend neutral">Comptes particuliers et entreprises</div></a>
            <a href="index.php?page=admin-paiements" class="card-style icon-card" style="text-decoration:none;color:inherit"><div class="label">Paiements</div><div class="value"><?= (int)$stats['paiements'] ?></div><div class="trend neutral"><?= (int)$stats['paiementsAttente'] ?> en attente hors test</div></a>
            <a href="index.php?page=admin-commissions" class="card-style icon-card" style="text-decoration:none;color:inherit"><div class="label">Commissions Mahara</div><div class="value"><?= $tnd((float)$stats['commissions']) ?></div><div class="trend neutral"><?= $tnd((float)$stats['commissionsMois']) ?> ce mois (hors test)</div></a>
            <a href="index.php?page=admin-securite" class="card-style icon-card" style="text-decoration:none;color:inherit"><div class="label">Sécurité · 30 jours</div><div class="value"><?= (int)$stats['alertesSecurite'] ?></div><div class="trend neutral"><?= (int)$stats['remboursements'] ?> remboursements à examiner</div></a>
          </div>

          <div class="row-grid cols-wide mb-30">
            <div class="card-style">
              <div class="card-head"><h3>Comptes à valider</h3><a href="index.php?page=admin-utilisateurs&amp;statut=en_attente">Voir les <?= $nbComptes ?></a></div>
<?php if ($comptes === []): ?>
              <p class="text-muted">Aucun compte en attente de validation.</p>
<?php else: ?>
              <div class="table-wrapper">
                <table class="table">
                  <thead><tr><th>Nom</th><th>Type</th><th>Inscription</th><th style="text-align:right">Action</th></tr></thead>
                  <tbody>
<?php foreach ($comptes as $u): [$libRole, $classeRole] = $roles[$u['role']] ?? [$u['role'], '']; ?>
                    <tr>
                      <td class="min-width"><strong><?= e($u['prenom'] . ' ' . $u['nom']) ?></strong><br><small class="text-muted"><?= e($u['email']) ?></small></td>
                      <td><span class="status-btn <?= $classeRole ?>"><?= e($libRole) ?></span></td>
                      <td class="text-muted"><?= dateFr($u['date_inscription']) ?></td>
                      <td><div class="action"><a href="index.php?page=admin-utilisateur-form&amp;id=<?= (int) $u['id_utilisateur'] ?>" class="main-btn primary-btn btn-sm">Examiner</a></div></td>
                    </tr>
<?php endforeach; ?>
                  </tbody>
                </table>
              </div>
<?php endif; ?>
            </div>
            <div class="card-style">
              <div class="card-head"><h3>Missions par catégorie</h3><a href="index.php?page=admin-categories">Catégories</a></div>
              <div class="bars">
<?php foreach ($parCategorie as $c): ?>
                <div class="bar-row"><span><?= e($c['nom']) ?></span><div class="bar-track"><div class="bar-fill" style="width:<?= round((int) $c['nb'] / $maxCat * 100) ?>%"></div></div><span class="num"><?= (int) $c['nb'] ?></span></div>
<?php endforeach; ?>
              </div>
              <p class="text-muted" style="margin-top:14px;font-size:13px;font-weight:600"><?= array_sum(array_column($parCategorie, 'nb')) ?> mission(s) publiée(s) depuis le lancement.</p>
            </div>
          </div>

          <div class="row-grid cols-2 mb-30">
            <div class="card-style">
              <div class="card-head"><h3>Dernières missions</h3><a href="index.php?page=admin-missions">Toutes les missions</a></div>
<?php if ($dernieresMissions === []): ?>
              <p class="text-muted">Aucune mission publiée.</p>
<?php endif; ?>
<?php foreach ($dernieresMissions as $m): ?>
              <div class="list-row"><div><strong><?= e($m['titre']) ?></strong><small>Client : <?= e($m['client']) ?> · <?= e(0 + $m['budget']) ?> TND · <?= e($m['ville'] ?: 'À distance') ?></small></div><a href="index.php?page=admin-mission-form&amp;id=<?= (int) $m['id_mission'] ?>" class="status-btn <?= $badges[$m['statut']] ?? '' ?>" style="text-decoration:none"><?= e($statutsMission[$m['statut']] ?? $m['statut']) ?></a></div>
<?php endforeach; ?>
            </div>
            <div class="card-style">
              <div class="card-head"><h3>Entreprises à vérifier</h3><a href="index.php?page=admin-entreprises">Voir les <?= $nbEntreprises ?></a></div>
<?php if ($entreprises === []): ?>
              <p class="text-muted">Aucune entreprise en attente de vérification.</p>
<?php endif; ?>
<?php foreach ($entreprises as $en): ?>
              <div class="list-row"><div><strong><?= e($en['nom']) ?></strong><small><?= e($en['secteur'] ?: 'Secteur non précisé') ?> · <?= e($en['ville'] ?: '—') ?> · <?= (int) $en['nb_offres'] ?> offre(s)</small></div><a href="index.php?page=admin-entreprise-form&amp;id=<?= (int) $en['id_entreprise'] ?>" class="main-btn orange-btn btn-sm">Vérifier</a></div>
<?php endforeach; ?>
              <div class="list-row"><div><strong>Réclamations ouvertes</strong><small><?= $stats['reclamations'] ?> en attente ou en cours · <?= $stats['formations'] ?> formation(s) au catalogue</small></div><a href="index.php?page=admin-reclamations" class="main-btn light-btn btn-sm">Traiter</a></div>
            </div>
          </div>
        </div>
      </section>
      <!-- ========== section end ========== -->
