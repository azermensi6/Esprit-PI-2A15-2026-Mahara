<?php
/** Vue : organismes (municipalités, associations) à vérifier. Reçoit : $organismes, $flash, $csrfToken */
$libelles = ['demande' => ['À vérifier', '#fff4e5', '#9a4a08'], 'verifie' => ['Vérifié', '#e3f5ea', '#1b6b3a'], 'refuse' => ['Refusé', '#fdecec', '#a61b1b']];
?>
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Organismes · missions citoyennes</h2>
                <p>P2 · métier avancé : seuls les organismes vérifiés publient des missions bénévoles (points + badge « Citoyen engagé »).</p>
              </div>
            </div>
          </div>
<?php require __DIR__ . '/../partials/flash.php'; ?>
          <div class="card-style mb-30">
            <div class="table-wrapper">
              <table class="table">
                <thead><tr><th>Organisme</th><th>Compte</th><th>Missions citoyennes</th><th>Statut</th><th style="text-align:right">Décision</th></tr></thead>
                <tbody>
<?php if ($organismes === []): ?>
                  <tr><td colspan="5" class="text-muted">Aucune demande pour le moment. Un client peut la faire depuis ses Paramètres.</td></tr>
<?php endif; ?>
<?php foreach ($organismes as $o): [$lib, $fond, $coul] = $libelles[$o['organisme']]; ?>
                  <tr>
                    <td><strong><?= e($o['nom_organisme']) ?></strong></td>
                    <td><?= e($o['prenom'] . ' ' . $o['nom']) ?><br><small class="text-muted"><?= e($o['email']) ?></small></td>
                    <td><?= (int) $o['nb_citoyennes'] ?></td>
                    <td><span style="padding:3px 10px;border-radius:999px;font-size:13px;font-weight:700;background:<?= $fond ?>;color:<?= $coul ?>"><?= $lib ?></span></td>
                    <td style="text-align:right;white-space:nowrap">
                      <form method="post" action="index.php?page=admin-organismes" style="display:inline">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id_utilisateur" value="<?= (int) $o['id_utilisateur'] ?>">
<?php if ($o['organisme'] !== 'verifie'): ?>
                        <button type="submit" name="decision" value="verifie" class="main-btn primary-btn btn-sm">Vérifier</button>
<?php endif; ?>
<?php if ($o['organisme'] !== 'refuse'): ?>
                        <button type="submit" name="decision" value="refuse" class="main-btn light-btn btn-sm">Refuser</button>
<?php endif; ?>
                      </form>
                    </td>
                  </tr>
<?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </section>
