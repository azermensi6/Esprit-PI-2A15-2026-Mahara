<?php
/**
 * Vue : paramètres du site (clé API Google Maps).
 * Reçoit : $cle, $message, $erreur, $csrfToken
 */
?>
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <h2>Paramètres du site</h2>
            <p>Services extérieurs utilisés par Mahara.</p>
          </div>
<?php if ($message): ?>
          <div class="alert alert-info mb-20"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($erreur): ?>
          <div class="alert alert-danger mb-20"><?= e($erreur) ?></div>
<?php endif; ?>
          <div class="card-style mb-30">
            <h6 class="mb-10">🗺️ Google Maps (lieu des missions)</h6>
            <p class="text-sm mb-20">
              État : <strong><?= $cle !== '' ? 'carte interactive (clé enregistrée)' : 'carte intégrée simple (sans clé)' ?></strong>.<br>
              Pour la carte interactive (marqueurs, position de l'étudiant, recherche d'adresse) : Google Cloud Console → créer un projet →
              activer <em>Maps JavaScript API</em> et <em>Geocoding API</em> → Identifiants → Créer une clé API,
              puis la restreindre aux sites <code>http://localhost/*</code>.
            </p>
            <form method="post" action="index.php?page=admin-parametres" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
              <div class="input-style-1" style="flex:1;min-width:280px;margin:0">
                <label for="google_maps_cle">Clé API Google Maps</label>
                <input id="google_maps_cle" name="google_maps_cle" type="text" autocomplete="off" spellcheck="false" placeholder="AIza…" value="<?= e($cle) ?>">
              </div>
              <button type="submit" class="main-btn primary-btn">Enregistrer</button>
            </form>
            <p class="text-sm text-gray mt-10">Laisser vide puis enregistrer pour revenir à la carte simple.</p>
          </div>
        </div>
      </section>
