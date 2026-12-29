<?php
/**
 * Vue : tableau de bord admin EN DIRECT (métier avancé). Les données arrivent en JSON toutes les 10 s
 * (index.php?page=admin-live-data) et sont dessinées par assets/js/admin-live.js (SVG, aucune bibliothèque).
 */
?>
<style>
.live-grille { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 18px; }
.live-kpi { background: var(--white); border: 1px solid var(--border); border-radius: 14px; padding: 16px 18px; }
.live-kpi small { display: block; color: #5b6b86; font-weight: 700; font-size: 13px; }
.live-kpi strong { display: block; font-family: 'Baloo 2', sans-serif; font-size: 30px; line-height: 1.1; color: #1C335F; transition: color .4s; }
.live-kpi span { font-size: 12px; color: #5b6b86; }
.live-kpi strong.flash { color: #F3852C; }
.live-deux { display: grid; grid-template-columns: 1.4fr 1fr; gap: 16px; margin-bottom: 18px; }
.live-titre { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 10px; }
.live-point { display: inline-flex; align-items: center; gap: 6px; font-weight: 800; font-size: 13px; color: #1b6b3a; }
.live-point::before { content: ""; width: 9px; height: 9px; border-radius: 50%; background: #22A55B; animation: live-pulse 1.6s infinite; }
@keyframes live-pulse { 0% { box-shadow: 0 0 0 0 rgba(34,165,91,.6); } 70% { box-shadow: 0 0 0 8px rgba(34,165,91,0); } 100% { box-shadow: 0 0 0 0 rgba(34,165,91,0); } }
.live-svg { width: 100%; height: auto; display: block; }
.live-legende { display: flex; gap: 14px; flex-wrap: wrap; font-size: 13px; margin-top: 6px; }
.live-legende i { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-right: 5px; vertical-align: -1px; }
.live-carte svg { max-height: 520px; }
.live-carte .carte-gouvernorats path { fill: #E6EEF8; stroke: #fff; stroke-width: 1.2; transition: fill .5s; cursor: default; }
.live-fil { list-style: none; margin: 0; padding: 0; max-height: 520px; overflow-y: auto; }
.live-fil li { display: flex; gap: 10px; padding: 9px 0; border-bottom: 1px solid var(--border); font-size: 14px; }
.live-fil li small { color: #5b6b86; white-space: nowrap; }
.live-fil li.nouveau { animation: live-nouveau 1.5s ease; }
@keyframes live-nouveau { from { background: #FFF1E3; } to { background: transparent; } }
.live-info-gouv { min-height: 44px; font-size: 14px; margin-top: 8px; }
@media (max-width: 1100px) { .live-grille { grid-template-columns: repeat(2, 1fr); } .live-deux { grid-template-columns: 1fr; } }
/* Mode sombre : textes en blanc, repères des graphiques discrets */
html[data-theme="sombre"] .live-kpi small,
html[data-theme="sombre"] .live-kpi strong,
html[data-theme="sombre"] .live-kpi span,
html[data-theme="sombre"] .live-fil li small,
html[data-theme="sombre"] .live-carte .text-muted { color: #FFFFFF !important; }
html[data-theme="sombre"] .live-kpi strong.flash { color: #F3852C !important; }
html[data-theme="sombre"] .live-svg text { fill: #FFFFFF; }
html[data-theme="sombre"] .live-svg line { stroke: #2B3854; }
html[data-theme="sombre"] .live-point { color: #6FD69A; }
html[data-theme="sombre"] .live-fil li.nouveau { animation-name: live-nouveau-sombre; }
@keyframes live-nouveau-sombre { from { background: #3A2816; } to { background: transparent; } }
</style>
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Tableau de bord en direct</h2>
                <p>Mis à jour automatiquement toutes les 10 secondes · <span class="live-point" data-live-heure>connexion…</span></p>
              </div>
            </div>
          </div>

          <div class="live-grille" data-live-kpis>
            <div class="live-kpi"><small>Utilisateurs</small><strong data-kpi="utilisateurs">–</strong><span><b data-kpi="nouveaux_7j">–</b> nouveaux (7 j) · <b data-kpi="comptes_attente">–</b> à valider</span></div>
            <div class="live-kpi"><small>Missions ouvertes</small><strong data-kpi="missions_ouvertes">–</strong><span><b data-kpi="missions_en_cours">–</b> en cours · 🔥 <b data-kpi="missions_urgentes">–</b> urgentes</span></div>
            <div class="live-kpi"><small>Volume des paiements (TND)</small><strong data-kpi="volume" data-format="tnd">–</strong><span>Bloqué : <b data-kpi="bloque" data-format="tnd">–</b></span></div>
            <div class="live-kpi"><small>Marge Mahara encaissée (TND)</small><strong data-kpi="marge" data-format="tnd">–</strong><span>commissions + frais d'urgence</span></div>
            <div class="live-kpi"><small>Candidatures (7 jours)</small><strong data-kpi="candidatures_7j">–</strong><span>💬 <b data-kpi="messages_24h">–</b> messages (24 h)</span></div>
            <div class="live-kpi"><small>Réclamations ouvertes</small><strong data-kpi="reclamations">–</strong><span>🤖 <b data-kpi="reclamations_auto">–</b> automatiques</span></div>
            <div class="live-kpi"><small>Formations</small><strong data-kpi="inscriptions">–</strong><span>inscriptions · 🎓 <b data-kpi="certificats">–</b> certificats</span></div>
            <div class="live-kpi"><small>Note moyenne des avis</small><strong data-kpi="note_moyenne">–</strong><span>sur 5 étoiles</span></div>
          </div>

          <div class="live-deux">
            <div class="card-style">
              <div class="live-titre"><h3>Activité des 14 derniers jours</h3></div>
              <svg class="live-svg" viewBox="0 0 640 260" data-graph-jours role="img" aria-label="Inscriptions, missions et candidatures par jour"></svg>
              <div class="live-legende"><span><i style="background:#2675B8"></i>Inscriptions</span><span><i style="background:#F3852C"></i>Missions</span><span><i style="background:#22A55B"></i>Candidatures</span></div>
            </div>
            <div class="card-style">
              <div class="live-titre"><h3>Missions par catégorie</h3></div>
              <svg class="live-svg" viewBox="0 0 400 260" data-graph-categories role="img" aria-label="Nombre de missions par catégorie"></svg>
            </div>
          </div>

          <div class="live-deux">
            <div class="card-style live-carte">
              <div class="live-titre"><h3>Activité par gouvernorat</h3><small class="text-muted">missions + étudiants + offres</small></div>
              <div style="display:grid;grid-template-columns:minmax(200px,320px) 1fr;gap:16px;align-items:start">
                <svg class="live-svg" viewBox="0 0 305 620" role="img" aria-label="Carte de la Tunisie : activité par gouvernorat" data-carte-live>
                  <?php require __DIR__ . '/../../front/carte-tunisie.php'; ?>
                </svg>
                <div>
                  <p class="text-muted" style="font-size:14px">Plus le gouvernorat est foncé, plus il y a d'activité. Survolez un gouvernorat.</p>
                  <div class="live-info-gouv" data-info-gouv></div>
                  <ol data-top-gouv style="margin-top:10px;padding-left:20px;font-size:14px;line-height:1.9"></ol>
                </div>
              </div>
            </div>
            <div class="card-style">
              <div class="live-titre"><h3>Fil d'activité</h3><span class="live-point">en direct</span></div>
              <ul class="live-fil" data-fil></ul>
            </div>
          </div>
        </div>
      </section>
