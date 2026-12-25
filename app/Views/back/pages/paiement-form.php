<?php
/**
 * Vue : ajouter / modifier un paiement (P4).
 * Reçoit : $paiement (ou null), $candidatures (acceptées sans paiement), $erreur, $statuts, $modes, $csrfToken
 *          $historique (P4 · changements de statut du paiement)
 * Jointure du module : un paiement est rattaché à une seule candidature acceptée.
 */
$paiement = $paiement ?? null;
$candidatures = $candidatures ?? [];
$erreur = $erreur ?? null;

$isEdit = !empty($paiement['id_paiement']);
$historique = $historique ?? [];
$statutsCandidature = App\Models\Candidature::STATUTS;
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2><?= $isEdit ? 'Modifier un paiement' : 'Ajouter un paiement' ?></h2>
                <p>P4 · Candidatures et paiements · un paiement par candidature acceptée</p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item"><a href="index.php?page=admin-paiements">Paiements</a></li><li class="breadcrumb-item active" aria-current="page"><?= $isEdit ? 'Paiement n° ' . (int) $paiement['id_paiement'] : 'Nouveau paiement' ?></li></ol></nav>
            </div>
          </div>

<?php if ($erreur): ?>
          <div role="alert" style="padding:12px 16px;border-radius:8px;margin-bottom:20px;color:#fff;font-weight:700;background:#d62828">
            <?= e($erreur) ?>
          </div>
<?php endif; ?>

          <div class="form-elements-wrapper">
            <form class="card-style mb-30" action="index.php?page=admin-paiement-form<?= $isEdit ? '&amp;id=' . (int) $paiement['id_paiement'] : '' ?>" method="post">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
              <div class="form-grid">
<?php if (!$isEdit): ?>
                <div class="input-style full">
                  <label for="id_candidature">Candidature acceptée</label>
                  <select id="id_candidature" name="id_candidature" required>
                    <option value="">Choisir une candidature</option>
<?php foreach ($candidatures as $c): ?>
                    <option value="<?= (int) $c['id_candidature'] ?>"<?= (int) ($paiement['id_candidature'] ?? 0) === (int) $c['id_candidature'] ? ' selected' : '' ?>>
                      n° <?= (int) $c['id_candidature'] ?> · <?= e($c['prenom_etudiant'] . ' ' . $c['nom_etudiant']) ?> · <?= e($c['mission']) ?> (<?= e(0 + $c['prix_propose']) ?> TND)
                    </option>
<?php endforeach; ?>
                  </select>
<?php if ($candidatures === []): ?>
                  <small class="text-muted">Aucune candidature acceptée n'attend de paiement. <a href="index.php?page=admin-candidatures">Voir les candidatures</a></small>
<?php endif; ?>
                </div>
<?php else: ?>
                <div class="input-style full">
                  <label>Candidature associée</label>
                  <p>
                    n° <?= (int) $paiement['id_candidature'] ?> ·
                    <?= e(($paiement['prenom_etudiant'] ?? '') . ' ' . ($paiement['nom_etudiant'] ?? '')) ?> ·
                    <a href="index.php?page=admin-mission-form&amp;id=<?= (int) ($paiement['id_mission'] ?? 0) ?>"><?= e($paiement['mission'] ?? '') ?></a>
                    <?php if (isset($paiement['statut_candidature'])): ?>· <?= e($statutsCandidature[$paiement['statut_candidature']] ?? $paiement['statut_candidature']) ?><?php endif; ?>
                    <?php if (!empty($paiement['prix_propose'])): ?>· prix proposé : <?= e(0 + $paiement['prix_propose']) ?> TND<?php endif; ?>
                  </p>
<?php if (!empty($paiement['reference_transaction'])): ?>
                  <small>Référence : <strong><?= e($paiement['reference_transaction']) ?></strong>
<?php if (($paiement['montant_net_etudiant'] ?? null) !== null): ?>
                    · part de l'étudiant : <?= e(number_format((float) $paiement['montant_net_etudiant'], 2, ',', ' ')) ?> TND (commission <?= e(number_format((float) ($paiement['commission'] ?? 0), 2, ',', ' ')) ?> TND)
<?php endif; ?>
                  </small>
<?php endif; ?>
                </div>
<?php endif; ?>

                <div class="input-style">
                  <label for="montant">Montant (TND)</label>
                  <input type="number" id="montant" name="montant" min="0.01" step="0.01" required value="<?= e((string) ($paiement['montant'] ?? '')) ?>">
                </div>

                <div class="input-style">
                  <label for="mode_paiement">Mode de paiement</label>
                  <select id="mode_paiement" name="mode_paiement" required>
<?php foreach ($modes as $cle => $libelle): ?>
                    <option value="<?= e($cle) ?>"<?= ($paiement['mode_paiement'] ?? '') === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option>
<?php endforeach; ?>
                  </select>
                </div>

                <div class="input-style">
                  <label for="statut">Statut du paiement</label>
                  <select id="statut" name="statut" required>
<?php foreach ($statuts as $cle => $libelle): ?>
                    <option value="<?= e($cle) ?>"<?= ($paiement['statut'] ?? 'bloque') === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option>
<?php endforeach; ?>
                  </select>
                </div>
              </div>

              <div class="form-actions">
                <button type="submit" class="main-btn orange-btn">Enregistrer</button>
                <a href="index.php?page=admin-paiements" class="main-btn light-btn">Annuler</a>
              </div>
            </form>

<?php if ($isEdit): ?>
            <!-- P4 · historique du paiement : chaque changement de statut, son auteur et sa raison -->
            <div class="card-style mb-30">
              <h3 style="margin-bottom:12px">Historique du paiement</h3>
<?php if ($historique === []): ?>
              <p class="text-muted">Aucun événement enregistré (exécutez <code>database/p4-candidatures-paiements.sql</code> depuis <a href="index.php?page=admin-migrations">Mise à jour de la base</a>).</p>
<?php else: ?>
              <div class="table-wrapper">
                <table class="table">
                  <thead><tr><th>Date</th><th>Changement</th><th>Par</th><th>Raison</th></tr></thead>
                  <tbody>
<?php foreach ($historique as $h): ?>
                    <tr>
                      <td class="nowrap"><?= e(dateFr($h['date_action'], true)) ?></td>
                      <td class="nowrap"><?= e(App\Models\Historique::transition($h)) ?></td>
                      <td><?= e(App\Models\Historique::acteur($h)) ?></td>
                      <td><?= $h['raison'] !== null ? e($h['raison']) : '—' ?></td>
                    </tr>
<?php endforeach; ?>
                  </tbody>
                </table>
              </div>
<?php endif; ?>
            </div>
<?php endif; ?>
          </div>
        </div>
      </section>
      <!-- ========== section end ========== -->
