<?php
/**
 * Vue : demandes de remboursement (P4).
 * Reçoit : $demandes, $tableAbsente, $compteurs, $statuts, $motifs, $statut (filtre), $erreur, $idEnErreur, $reponseSaisie, $flash, $csrfToken
 * Jointure : chaque demande affiche son paiement (référence, montant, statut), la mission, le client et l'étudiant.
 */
$badges  = ['demande' => 'warning-btn', 'accepte' => 'success-btn', 'refuse' => 'danger-btn'];
$badgesP = ['bloque' => 'warning-btn', 'libere' => 'success-btn', 'rembourse' => 'danger-btn'];
$statutsPaiement = App\Models\Paiement::STATUTS;
$tnd = fn($montant) => number_format((float) $montant, 2, ',', ' ') . ' TND';
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Remboursements</h2>
                <p>Candidatures et paiements · <?= count($demandes) ?> demande(s)<?= isset($statuts[$statut]) ? ' « ' . e($statuts[$statut]) . ' »' : '' ?></p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item"><a href="index.php?page=admin-paiements">Paiements</a></li><li class="breadcrumb-item active" aria-current="page">Remboursements</li></ol></nav>
            </div>
          </div>

<?php require __DIR__ . '/../partials/flash.php'; ?>
<?php if ($erreur): ?>
          <div role="alert" style="padding:12px 16px;border-radius:8px;margin-bottom:20px;color:#fff;font-weight:700;background:#d62828"><?= e($erreur) ?></div>
<?php endif; ?>
<?php if ($tableAbsente): ?>
          <div class="card-style mb-30" role="alert">
            <strong>La table des remboursements n'existe pas encore.</strong>
            Ouvrez <a href="index.php?page=admin-migrations">Mise à jour de la base</a> et exécutez <code>database/p4-candidatures-paiements.sql</code>.
          </div>
<?php endif; ?>
<?php if (!empty($tableAncienne)): ?>
          <div class="card-style mb-30" role="alert">
            <strong>La table des remboursements vient d'une autre version du projet</strong> (colonnes <code>reponse_admin</code> / <code>id_admin</code> manquantes) :
            les demandes existent mais ne peuvent pas être affichées. Ouvrez <a href="index.php?page=admin-migrations">Mise à jour de la base</a>
            et exécutez <code>database/p4-paiements-avances.sql</code> (aucune demande n'est supprimée).
          </div>
<?php endif; ?>

          <!-- Compteurs : un clic filtre la liste -->
          <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px">
<?php foreach ($statuts as $cle => $libelle): ?>
            <a href="index.php?page=admin-remboursements&amp;statut=<?= e($cle) ?>" class="card-style" style="padding:14px 20px;min-width:170px;text-decoration:none<?= $statut === $cle ? ';outline:2px solid var(--orange)' : '' ?>">
              <small class="text-muted"><?= e($libelle) ?></small><br><strong style="font-size:22px"><?= (int) $compteurs[$cle] ?></strong>
            </a>
<?php endforeach; ?>
          </div>

          <div class="tables-wrapper">
            <div class="card-style mb-30">
              <div class="left" style="margin-bottom:16px">
                <a href="index.php?page=admin-candidatures" class="main-btn btn-sm light-btn">Candidatures</a>
                <a href="index.php?page=admin-paiements" class="main-btn btn-sm light-btn">Paiements</a>
                <a href="index.php?page=admin-remboursements" class="main-btn btn-sm primary-btn">Remboursements</a>
              </div>
              <div class="table-toolbar">
                <form class="left" action="index.php" method="get">
                  <input type="hidden" name="page" value="admin-remboursements">
                  <label for="recherche-table" style="position:absolute;left:-9999px">Rechercher</label>
                  <input id="recherche-table" type="search" class="form-control js-filtre-table" placeholder="Rechercher une mission, un client, une référence" style="width:300px;max-width:100%" />
                  <label for="r-statut" style="position:absolute;left:-9999px">Statut</label>
                  <select id="r-statut" name="statut" class="form-control js-autosubmit" style="width:auto">
                    <option value="">Toutes les demandes</option>
<?php foreach ($statuts as $cle => $libelle): ?>
                    <option value="<?= e($cle) ?>"<?= $statut === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option>
<?php endforeach; ?>
                  </select>
<?php if ($statut !== ''): ?>
                  <a href="index.php?page=admin-remboursements" class="main-btn light-btn btn-sm">Effacer</a>
<?php endif; ?>
                </form>
              </div>
              <div class="table-wrapper">
                <table class="table">
                  <thead>
                    <tr><th>#</th><th>Mission</th><th>Client / étudiant</th><th>Paiement</th><th>Demande</th><th>Statut</th><th>Décision</th></tr>
                  </thead>
                  <tbody>
<?php if ($demandes === []): ?>
                    <tr><td colspan="7" class="text-muted">Aucune demande de remboursement<?= $statut !== '' ? ' avec ce statut' : '' ?>.</td></tr>
<?php endif; ?>
<?php foreach ($demandes as $r): ?>
                    <tr data-filtre>
                      <td class="text-muted"><?= (int) $r['id_remboursement'] ?></td>
                      <td class="min-width"><a href="index.php?page=admin-mission-form&amp;id=<?= (int) $r['id_mission'] ?>"><strong><?= e($r['mission']) ?></strong></a>
                        <br><small class="text-muted"><a href="index.php?page=admin-historique-candidatures&amp;id=<?= (int) $r['id_candidature'] ?>">Historique de la candidature</a></small></td>
                      <td>Client : <?= e($r['prenom_client'] . ' ' . $r['nom_client']) ?><br><small class="text-muted">Étudiant : <?= e($r['prenom_etudiant'] . ' ' . $r['nom_etudiant']) ?></small></td>
                      <td class="nowrap">
                        <a href="index.php?page=admin-paiement-form&amp;id=<?= (int) $r['id_paiement'] ?>"><strong><?= e($tnd($r['montant'])) ?></strong></a>
                        <br><span class="status-btn <?= $badgesP[$r['statut_paiement']] ?? '' ?>"><?= e($statutsPaiement[$r['statut_paiement']] ?? $r['statut_paiement']) ?></span>
<?php if (!empty($r['reference_transaction'])): ?>
                        <br><small class="text-muted"><?= e($r['reference_transaction']) ?></small>
<?php endif; ?>
                      </td>
                      <td style="min-width:240px">
                        <strong><?= e($motifs[$r['motif']] ?? $r['motif']) ?></strong> · <small class="text-muted"><?= e(dateFr($r['date_demande'], true)) ?></small>
                        <br><?= nl2br(e($r['explication'])) ?>
                      </td>
                      <td><span class="status-btn <?= $badges[$r['statut']] ?? '' ?>"><?= e($statuts[$r['statut']] ?? $r['statut']) ?></span></td>
                      <td style="min-width:260px">
<?php if ($r['statut'] === 'demande'): ?>
                        <form method="post" action="index.php?page=admin-remboursements<?= $statut !== '' ? '&amp;statut=' . e($statut) : '' ?>" class="js-form-decision-remboursement" novalidate>
                          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                          <input type="hidden" name="id_remboursement" value="<?= (int) $r['id_remboursement'] ?>">
                          <label for="reponse-<?= (int) $r['id_remboursement'] ?>" style="position:absolute;left:-9999px">Réponse au client</label>
                          <textarea id="reponse-<?= (int) $r['id_remboursement'] ?>" name="reponse_admin" class="form-control" rows="2" maxlength="1000" placeholder="Réponse au client (10 caractères minimum)"><?= (int) $idEnErreur === (int) $r['id_remboursement'] ? e($reponseSaisie) : '' ?></textarea>
                          <small class="field-error" data-erreur="reponse_admin" style="color:#d62828"></small>
                          <div class="action" style="margin-top:8px;justify-content:flex-start">
<?php if ($r['statut_paiement'] === 'bloque'): ?>
                            <button type="submit" name="decision" value="accepte" class="main-btn primary-btn btn-sm" data-confirm="Accepter : le paiement sera marqué « Remboursé » et la mission annulée. Continuer ?">Accepter</button>
<?php endif; ?>
                            <button type="submit" name="decision" value="refuse" class="main-btn danger-btn-outline btn-sm" data-confirm="Refuser cette demande de remboursement ?">Refuser</button>
                          </div>
<?php if ($r['statut_paiement'] !== 'bloque'): ?>
                          <small class="text-muted">Paiement déjà <?= e(mb_strtolower($statutsPaiement[$r['statut_paiement']] ?? $r['statut_paiement'])) ?> : seul le refus est possible.</small>
<?php endif; ?>
                        </form>
<?php else: ?>
                        <?= e($r['reponse_admin'] ?? '') ?>
                        <br><small class="text-muted"><?= e(dateFr($r['date_traitement'], true)) ?><?= $r['prenom_admin'] !== null ? ' · ' . e($r['prenom_admin'] . ' ' . $r['nom_admin']) : '' ?></small>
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
