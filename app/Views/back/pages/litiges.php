<?php
/**
 * Vue : litiges du séquestre (P4).
 * Reçoit : $litiges, $livrables (par candidature), $tableAbsente, $compteurs, $statuts, $motifs, $statut (filtre), $erreur, $idEnErreur, $explicationSaisie, $flash, $csrfToken
 * Jointure : litige -> candidature -> mission (+ paiement bloqué, livrable déposé, client, étudiant, auteur, admin).
 */
$badges  = ['ouvert' => 'warning-btn', 'en_faveur_etudiant' => 'success-btn', 'en_faveur_client' => 'danger-btn'];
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
                <h2>Litiges (séquestre)</h2>
                <p>Candidatures et paiements · le paiement reste bloqué chez Mahara tant que le litige est ouvert</p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item"><a href="index.php?page=admin-paiements">Paiements</a></li><li class="breadcrumb-item active" aria-current="page">Litiges</li></ol></nav>
            </div>
          </div>

<?php require __DIR__ . '/../partials/flash.php'; ?>
<?php if ($erreur): ?>
          <div role="alert" style="padding:12px 16px;border-radius:8px;margin-bottom:20px;color:#fff;font-weight:700;background:#d62828"><?= e($erreur) ?></div>
<?php endif; ?>
<?php if ($tableAbsente): ?>
          <div class="card-style mb-30" role="alert">
            <strong>La table des litiges n'existe pas encore.</strong>
            Ouvrez <a href="index.php?page=admin-migrations">Mise à jour de la base</a> et exécutez <code>database/p4-paiements-avances.sql</code>.
          </div>
<?php endif; ?>

          <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px">
<?php foreach ($statuts as $cle => $libelle): ?>
            <a href="index.php?page=admin-litiges&amp;statut=<?= e($cle) ?>" class="card-style" style="padding:14px 20px;min-width:190px;text-decoration:none<?= $statut === $cle ? ';outline:2px solid var(--orange)' : '' ?>">
              <small class="text-muted"><?= e($libelle) ?></small><br><strong style="font-size:22px"><?= (int) $compteurs[$cle] ?></strong>
            </a>
<?php endforeach; ?>
          </div>

          <div class="tables-wrapper">
            <div class="card-style mb-30">
              <div class="table-toolbar">
                <form class="left" action="index.php" method="get">
                  <input type="hidden" name="page" value="admin-litiges">
                  <label for="recherche-table" style="position:absolute;left:-9999px">Rechercher</label>
                  <input id="recherche-table" type="search" class="form-control js-filtre-table" placeholder="Rechercher une mission, un client, un étudiant" style="width:300px;max-width:100%" />
                  <label for="l-statut" style="position:absolute;left:-9999px">Statut</label>
                  <select id="l-statut" name="statut" class="form-control js-autosubmit" style="width:auto">
                    <option value="">Tous les litiges</option>
<?php foreach ($statuts as $cle => $libelle): ?>
                    <option value="<?= e($cle) ?>"<?= $statut === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option>
<?php endforeach; ?>
                  </select>
<?php if ($statut !== ''): ?>
                  <a href="index.php?page=admin-litiges" class="main-btn light-btn btn-sm">Effacer</a>
<?php endif; ?>
                </form>
              </div>
              <div class="table-wrapper">
                <table class="table">
                  <thead>
                    <tr><th>#</th><th>Mission</th><th>Client / étudiant</th><th>Paiement</th><th>Litige</th><th>Livraison</th><th>Décision</th></tr>
                  </thead>
                  <tbody>
<?php if ($litiges === []): ?>
                    <tr><td colspan="7" class="text-muted">Aucun litige<?= $statut !== '' ? ' avec ce statut' : '' ?>.</td></tr>
<?php endif; ?>
<?php foreach ($litiges as $l): ?>
                    <tr data-filtre>
                      <td class="text-muted"><?= (int) $l['id_litige'] ?></td>
                      <td class="min-width"><a href="index.php?page=admin-mission-form&amp;id=<?= (int) $l['id_mission'] ?>"><strong><?= e($l['mission']) ?></strong></a>
                        <br><small class="text-muted"><a href="index.php?page=admin-historique-candidatures&amp;id=<?= (int) $l['id_candidature'] ?>">Historique de la candidature</a></small>
<?php if (!empty($l['date_limite'])): ?>
                        <br><small class="text-muted">Date limite : <?= e(dateFr($l['date_limite'], true)) ?></small>
<?php endif; ?>
                      </td>
                      <td>Client : <?= e($l['prenom_client'] . ' ' . $l['nom_client']) ?><br><small class="text-muted">Étudiant : <?= e($l['prenom_etudiant'] . ' ' . $l['nom_etudiant']) ?></small></td>
                      <td class="nowrap">
<?php if ($l['id_paiement']): ?>
                        <a href="index.php?page=facture&amp;id=<?= (int) $l['id_paiement'] ?>"><strong><?= e($tnd($l['montant'])) ?></strong></a>
                        <br><span class="status-btn <?= $badgesP[$l['statut_paiement']] ?? '' ?>"><?= e($statutsPaiement[$l['statut_paiement']] ?? $l['statut_paiement']) ?></span>
<?php if (!empty($l['reference_transaction'])): ?>
                        <br><small class="text-muted"><?= e($l['reference_transaction']) ?></small>
<?php endif; ?>
<?php else: ?>
                        —
<?php endif; ?>
                      </td>
                      <td style="min-width:240px">
                        <strong><?= e($motifs[$l['motif']] ?? $l['motif']) ?></strong>
                        <br><small class="text-muted"><?= $l['automatique'] ? '🤖 Automatique' : 'Par ' . e(trim(($l['prenom_auteur'] ?? '') . ' ' . ($l['nom_auteur'] ?? '')) . ' (' . ($l['role_auteur'] ?? '?') . ')') ?> · <?= e(dateFr($l['date_ouverture'], true)) ?></small>
                        <br><?= nl2br(e($l['description'])) ?>
                      </td>
                      <td style="min-width:180px">
<?php $lv = $livrables[(int) $l['id_candidature']] ?? null; ?>
<?php if ($lv): ?>
                        📦 <?= e(dateFr($lv['date_depot'], true)) ?><br><small><?= e(mb_strimwidth((string) $lv['description'], 0, 160, '…')) ?></small>
<?php if (!empty($lv['fichier'])): ?>
                        <br><a href="index.php?page=livrable&amp;id=<?= (int) $lv['id_livrable'] ?>">Ouvrir le fichier</a>
<?php endif; ?>
<?php elseif ($l['statut_candidature'] === 'livree'): ?>
                        <span class="text-muted">Déclarée livrée le <?= e(dateFr($l['date_livraison'], true)) ?></span>
<?php else: ?>
                        <span class="text-muted">Aucune livraison déposée</span>
<?php endif; ?>
                      </td>
                      <td style="min-width:260px">
<?php if ($l['statut'] === 'ouvert'): ?>
                        <form method="post" action="index.php?page=admin-litiges<?= $statut !== '' ? '&amp;statut=' . e($statut) : '' ?>" class="js-form-decision-litige" novalidate>
                          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                          <input type="hidden" name="id_litige" value="<?= (int) $l['id_litige'] ?>">
                          <label for="explication-<?= (int) $l['id_litige'] ?>" style="position:absolute;left:-9999px">Explication de la décision</label>
                          <textarea id="explication-<?= (int) $l['id_litige'] ?>" name="explication" class="form-control" rows="2" maxlength="1000" placeholder="Décision motivée (10 caractères minimum), envoyée aux deux parties"><?= (int) $idEnErreur === (int) $l['id_litige'] ? e($explicationSaisie) : '' ?></textarea>
                          <small class="field-error" data-erreur="explication" style="color:#d62828"></small>
<?php if ($l['statut_paiement'] === 'bloque'): ?>
                          <div class="action" style="margin-top:8px;justify-content:flex-start;gap:6px;flex-wrap:wrap">
                            <button type="submit" name="decision" value="en_faveur_etudiant" class="main-btn success-btn btn-sm" data-confirm="Libérer le paiement à l'étudiant ?">Libérer à l'étudiant</button>
                            <button type="submit" name="decision" value="en_faveur_client" class="main-btn danger-btn btn-sm" data-confirm="Rembourser le client et annuler la mission ?">Rembourser le client</button>
                          </div>
<?php else: ?>
                          <small class="text-muted">Le paiement n'est plus bloqué : il a déjà été <?= e(mb_strtolower($statutsPaiement[$l['statut_paiement']] ?? (string) $l['statut_paiement'])) ?>.</small>
<?php endif; ?>
                        </form>
<?php else: ?>
                        <span class="status-btn <?= $badges[$l['statut']] ?? '' ?>"><?= e($statuts[$l['statut']] ?? $l['statut']) ?></span>
                        <br><?= e($l['decision'] ?? '') ?>
                        <br><small class="text-muted"><?= e(dateFr($l['date_decision'], true)) ?><?= $l['prenom_admin'] !== null ? ' · ' . e($l['prenom_admin'] . ' ' . $l['nom_admin']) : '' ?></small>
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
