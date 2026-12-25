<?php
/**
 * Vue : examen d'une carte étudiante (P1, métier avancé OCR).
 * Reçoit : $v (vérification + compte), $analyse (score et critères recalculés), $statuts, $erreur, $motif, $csrfToken
 */
$badges = ['en_attente' => 'warning-btn', 'verifiee' => 'success-btn', 'refusee' => 'danger-btn'];
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Carte de <?= e($v['prenom'] . ' ' . $v['nom']) ?></h2>
                <p>Comparez la photo avec le compte, puis validez ou refusez</p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item"><a href="index.php?page=admin-verifications">Vérifications étudiantes</a></li><li class="breadcrumb-item active" aria-current="page">Examiner</li></ol></nav>
            </div>
          </div>

<?php if ($erreur !== ''): ?>
          <div role="alert" style="padding:12px 16px;border-radius:8px;margin-bottom:20px;color:#fff;font-weight:700;background:#d62828"><?= e($erreur) ?></div>
<?php endif; ?>

          <div class="row-grid cols-wide mb-30">
            <div class="card-style">
              <div class="card-head"><h3>Photo de la carte</h3><span class="status-btn <?= $badges[$v['statut']] ?? '' ?>"><?= e($statuts[$v['statut']]) ?><?= $v['validation_auto'] ? ' · validée automatiquement' : '' ?></span></div>
              <a href="index.php?page=carte-etudiant&amp;id=<?= (int) $v['id_verification'] ?>" target="_blank" rel="noopener">
                <img src="index.php?page=carte-etudiant&amp;id=<?= (int) $v['id_verification'] ?>" alt="Carte étudiante de <?= e($v['prenom'] . ' ' . $v['nom']) ?>" style="width:100%;border-radius:12px;border:1px solid #D5DEEA">
              </a>
              <p class="text-muted" style="font-size:13px;margin-top:8px">Cliquez sur l'image pour l'ouvrir en grand.</p>
            </div>

            <div class="card-style">
              <div class="card-head"><h3>Compte</h3></div>
              <div class="list-row"><div><small>Prénom et nom</small><strong><?= e($v['prenom'] . ' ' . $v['nom']) ?></strong></div></div>
              <div class="list-row"><div><small>Email</small><strong><?= e($v['email']) ?></strong></div></div>
              <div class="list-row"><div><small>Inscrit le</small><strong><?= dateFr($v['date_inscription']) ?> · compte <?= e(str_replace('_', ' ', $v['statut_compte'])) ?></strong></div></div>

              <div class="card-head" style="margin-top:18px"><h3>Analyse OCR</h3><div class="score-pill score-<?= $analyse['score'] >= 80 ? 'haut' : ($analyse['score'] >= 50 ? 'moyen' : 'bas') ?>"><?= (int) $analyse['score'] ?>/100</div></div>
              <ul class="ocr-admin-checks">
<?php foreach ($analyse['criteres'] as $libelle => $ok): ?>
                <li class="<?= $ok ? 'ok' : 'ko' ?>"><?= $ok ? '✓' : '✗' ?> <?= e($libelle) ?></li>
<?php endforeach; ?>
              </ul>
              <details style="margin-top:12px">
                <summary style="cursor:pointer;font-weight:800">Texte lu sur la carte</summary>
                <pre style="white-space:pre-wrap;background:#F2F6FB;border-radius:10px;padding:12px;font-size:13px;margin-top:8px"><?= $v['texte_ocr'] !== null && $v['texte_ocr'] !== '' ? e($v['texte_ocr']) : 'Aucun texte (lecture automatique impossible ou JavaScript désactivé).' ?></pre>
              </details>
              <p class="text-muted" style="font-size:13px;margin-top:10px">Le texte est lu dans le navigateur de l'étudiant : vérifiez toujours qu'il correspond bien à la photo.</p>
<?php if ($v['statut'] !== 'en_attente'): ?>
              <p class="text-muted" style="font-size:13px">Traitée le <?= dateFr($v['date_traitement'], true) ?><?= $v['admin'] ? ' par ' . e($v['admin']) : ' (automatiquement)' ?>.<?= $v['motif_refus'] ? ' Motif : ' . e($v['motif_refus']) : '' ?></p>
<?php endif; ?>
            </div>
          </div>

          <form class="card-style mb-30" action="index.php?page=admin-verification-form&amp;id=<?= (int) $v['id_verification'] ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="card-head"><h3>Décision</h3></div>
            <div class="input-style full">
              <label for="motif_refus">Motif du refus <small>(obligatoire pour refuser, affiché à l'étudiant)</small></label>
              <input id="motif_refus" name="motif_refus" type="text" maxlength="255" placeholder="Ex. Photo floue, le nom n'est pas lisible." value="<?= e($motif) ?>" />
            </div>
            <div class="form-actions">
<?php if ($v['statut'] !== 'verifiee'): ?>
              <button type="submit" name="action" value="valider" class="main-btn primary-btn">Valider la carte</button>
<?php endif; ?>
              <button type="submit" name="action" value="refuser" class="main-btn danger-btn-outline"<?= $v['statut'] === 'verifiee' ? ' data-confirm="Retirer la vérification de cet étudiant ?"' : '' ?>><?= $v['statut'] === 'verifiee' ? 'Retirer la vérification' : 'Refuser' ?></button>
              <a href="index.php?page=admin-verifications" class="main-btn light-btn">Retour</a>
            </div>
          </form>
        </div>
      </section>
      <!-- ========== section end ========== -->
