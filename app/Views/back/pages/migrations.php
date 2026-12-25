<?php
/**
 * Vue : mise à jour de la base (scripts des métiers avancés).
 * Reçoit : $scripts, $script, $resultats, $tables, $colonnes, $csrfToken
 */
$nouvelles = ['notification', 'parametre', 'tentative_connexion', 'cle_acces', 'categorie_competence', 'message', 'avis', 'inscription_formation', 'forum_message', 'visage',
              'historique_candidature', 'livrable', 'historique_paiement', 'remboursement'];   // P4 · compléments
?>
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Mise à jour de la base</h2>
                <p>Ajoute les tables et colonnes des métiers avancés sans toucher aux données existantes.</p>
              </div>
            </div>
          </div>

          <div class="card-style mb-30">
<?php foreach ($scripts as $cle => $libelle): ?>
            <form method="post" action="index.php?page=admin-migrations" style="display:flex;gap:16px;align-items:center;flex-wrap:wrap">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
              <input type="hidden" name="script" value="<?= e($cle) ?>">
              <div style="flex:1;min-width:240px"><strong>database/<?= e($cle) ?>.sql</strong><br><span class="text-muted"><?= e($libelle) ?></span></div>
              <button type="submit" class="main-btn primary-btn">Exécuter</button>
            </form>
<?php endforeach; ?>
            <form method="post" action="index.php?page=admin-migrations" style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;margin-top:16px;padding-top:16px;border-top:1px solid #e3e7ee">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
              <input type="hidden" name="script" value="taches">
              <div style="flex:1;min-width:240px"><strong>Réclamations automatiques</strong><br><span class="text-muted">Lancées toutes seules au plus toutes les 10 minutes. Ce bouton les lance tout de suite (démonstration).</span></div>
              <button type="submit" class="main-btn light-btn">Vérifier les délais maintenant</button>
            </form>
            <p class="text-muted" style="margin-top:16px">Tables des métiers avancés déjà présentes :
<?php foreach ($nouvelles as $t): ?>
              <span style="display:inline-block;margin:2px;padding:2px 8px;border-radius:6px;font-size:13px;background:<?= in_array($t, $tables, true) ? '#e3f5ea;color:#1b6b3a' : '#fdecec;color:#a61b1b' ?>"><?= e($t) ?></span>
<?php endforeach; ?>
            </p>
            <p class="text-muted" style="margin-top:8px">Colonnes : <?= $colonnes === [] ? '<strong style="color:#1b6b3a">toutes présentes ✅</strong>' : 'manquantes → ' . e(implode(', ', $colonnes)) ?></p>
          </div>

<?php if ($resultats !== []): ?>
<?php $erreurs = count(array_filter($resultats, fn($r) => !$r['ok'])); ?>
          <div class="card-style mb-30">
            <h3 style="margin-bottom:12px"><?= count($resultats) ?> instruction(s) · <?= $erreurs === 0 ? 'tout est OK ✅' : $erreurs . ' erreur(s)' ?></h3>
            <div class="table-wrapper">
              <table class="table">
                <thead><tr><th>Résultat</th><th>Instruction</th><th>Message</th></tr></thead>
                <tbody>
<?php foreach ($resultats as $r): ?>
                  <tr>
                    <td><?= $r['ok'] ? '✅' : '❌' ?></td>
                    <td><code><?= e($r['sql']) ?></code></td>
                    <td class="<?= $r['ok'] ? 'text-muted' : '' ?>"><?= e($r['message']) ?></td>
                  </tr>
<?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
<?php endif; ?>
        </div>
      </section>
