<?php
$pageTitle   = 'Mahara | Postuler';
$currentPage = 'postuler';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <!-- ========== Contenu spécifique de la page : début ========== -->

    <!-- Header Start -->
    <section class="page-header">
        <div class="container">
            <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li><a href="index.php?page=missions">Missions</a></li><li>Postuler</li></ol>
            <h1>Postuler à une mission</h1>
            <p><?= $citoyenne ? 'Mission citoyenne bénévole : présentez-vous à l\'organisme.' : 'Présentez-vous au client et proposez votre prix.' ?></p>
        </div>
    </section>
    <!-- Header End -->

<?php
use App\Models\Tunisie;
// Données de la carte : position de chaque ville sur carte-tunisie.php + coordonnées pour calculer la distance
$pointsVilles = [];
foreach (Tunisie::VILLES as $cle => $v) {
    $pos = Tunisie::position($cle);
    $pointsVilles[$cle] = ['nom' => $v[0], 'lat' => $v[1], 'lon' => $v[2], 'x' => $pos['x'], 'y' => $pos['y']];
}
$cleMission = Tunisie::connue($mission['ville']) ? Tunisie::cle($mission['ville']) : '';
?>
    <!-- Form Start -->
    <section class="section">
        <div class="container">
            <div class="detail-grid">
                <form class="card" action="index.php?page=postuler&amp;id_mission=<?= (int) $idMission ?>" method="post" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                    <input type="hidden" name="id_mission" value="<?= (int) $idMission ?>">
                    <h3 style="margin-bottom:20px">Votre candidature</h3>
<?php if ($erreur !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= e($erreur) ?></div>
<?php endif; ?>
                    <div class="form-grid">
                        <div class="form-group full">
                            <label for="message">Message <?= $citoyenne ? 'à l\'organisme' : 'au client' ?></label>
                            <textarea id="message" name="message" class="form-control" required minlength="10" placeholder="Pourquoi vous ? Vos expériences proches, votre organisation, le délai que vous proposez…"><?= e($old['message']) ?></textarea>
                        </div>
<?php if (!$citoyenne): ?>
                        <div class="form-group">
                            <label for="prix">Prix proposé (TND)</label>
                            <input id="prix" name="prix_propose" type="number" min="1" step="0.5" class="form-control" value="<?= e($old['prix_propose']) ?>" required>
                            <span class="form-help">Budget du client : <?= prix($mission['budget']) ?>. Mahara prélève 10 % de commission sur ce montant au paiement.</span>
                        </div>
<?php endif; ?>
                        <div class="form-group">
                            <label for="ville-etudiant">Votre ville</label>
                            <select id="ville-etudiant" name="ville" class="form-control" data-carte-ville>
                                <option value="">Je préfère ne pas l'indiquer</option>
<?php foreach ($villes as $cle => $nom): ?>
                                <option value="<?= e($cle) ?>" <?= $cle === $old['ville'] ? 'selected' : '' ?>><?= e($nom) ?></option>
<?php endforeach; ?>
                            </select>
                            <span class="form-help">Seule votre ville est partagée avec le client, jamais votre adresse.</span>
                        </div>
                    </div>

                    <!-- Métier avancé : carte et distance entre l'étudiant et la mission -->
<?php if ($cleMission !== ''): ?>
                    <div class="carte-candidature" data-carte-candidature data-villes="<?= e(json_encode($pointsVilles, JSON_UNESCAPED_UNICODE)) ?>" data-mission="<?= e($cleMission) ?>">
                        <svg viewBox="0 0 305 620" role="img" aria-label="Carte : votre ville et celle de la mission">
                            <?php require __DIR__ . '/carte-tunisie.php'; ?>
                            <line class="trajet" data-trajet x1="0" y1="0" x2="0" y2="0" visibility="hidden"></line>
                            <circle class="pt-mission" cx="<?= $pointsVilles[$cleMission]['x'] ?>" cy="<?= $pointsVilles[$cleMission]['y'] ?>" r="9"><title>Mission : <?= e($pointsVilles[$cleMission]['nom']) ?></title></circle>
                            <circle class="pt-etudiant" data-pt-etudiant cx="0" cy="0" r="8" visibility="hidden"><title>Vous</title></circle>
                        </svg>
                        <div>
                            <p class="text-muted" style="margin-bottom:6px">Distance à vol d'oiseau</p>
                            <p class="distance" data-distance>—</p>
                            <p class="text-muted" style="margin-top:8px;font-size:14px"><span style="color:var(--orange)">●</span> Mission à <?= e($pointsVilles[$cleMission]['nom']) ?><br><span style="color:#1C335F">●</span> Vous</p>
                        </div>
                    </div>
<?php endif; ?>

<?php if (!empty($pointCarte)): ?>
                    <!-- Métier avancé : Google Maps, lieu de la mission + ta position -->
                    <h4 style="margin:22px 0 10px">📍 Où se passe la mission ?</h4>
<?php $point = $pointCarte; $cle = $cleCartes; $titreCarte = $mission['titre']; $adresseCarte = $pointCarte['exact'] ? $mission['adresse'] : null; require __DIR__ . '/includes/carte-mission.php'; ?>
<?php endif; ?>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Envoyer ma candidature</button>
                        <a href="index.php?page=missions" class="btn btn-outline">Annuler</a>
                    </div>
                </form>
                <aside class="card">
                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                        <span class="badge"><?= e($mission['categorie'] ?? '') ?></span>
<?php if ($citoyenne): ?>
                        <span class="badge badge-citoyen">🏛️ Citoyenne · +<?= (int) $mission['points'] ?> pts</span>
<?php endif; ?>
<?php if (!empty($mission['urgente'])): ?>
                        <span class="badge badge-urgent">🔥 Urgente</span>
<?php endif; ?>
                    </div>
                    <h3 style="margin:12px 0 8px"><?= e($mission['titre']) ?></h3>
                    <p class="text-muted" style="margin-bottom:16px;white-space:pre-line"><?= e($mission['description'] ?? '') ?></p>
                    <div class="info-row"><span>Budget</span><strong><?= $citoyenne ? 'Bénévole' : prix($mission['budget']) ?></strong></div>
                    <div class="info-row"><span>Délai</span><strong><?= (int) $mission['delai_jours'] ?> jour<?= (int) $mission['delai_jours'] > 1 ? 's' : '' ?></strong></div>
                    <div class="info-row"><span>Ville</span><strong><?= e($mission['ville'] ?: (!empty($pointCarte) ? 'Sur place' : 'À distance')) ?></strong></div>
                    <div class="info-row"><span>Lieu</span><strong><?= !empty($pointCarte) ? '📍 Sur place' : '💻 À distance' ?></strong></div>
                    <div class="info-row"><span><?= $citoyenne ? 'Organisme' : 'Client' ?></span><strong><?= e($mission['nom_organisme'] ?: $mission['client']) ?></strong></div>
                    <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border)">
                        <span class="score-match"><span class="jauge"><i style="width:<?= (int) $match['score'] ?>%"></i></span><?= (int) $match['score'] ?> % adaptée à votre profil</span>
<?php if ($match['raisons'] !== []): ?>
                        <ul class="raisons"><?php foreach ($match['raisons'] as $raison): ?><li><?= e($raison) ?></li><?php endforeach; ?></ul>
<?php else: ?>
                        <p class="form-help">Ajoutez des réalisations à votre <a href="index.php?page=portfolio">portfolio</a> pour améliorer ce score.</p>
<?php endif; ?>
                    </div>
                    <p class="form-help" style="margin-top:16px"><?= $citoyenne
                        ? 'Quand l\'organisme valide votre participation, vous gagnez vos points et le badge « Citoyen engagé ».'
                        : 'Le paiement est bloqué par Mahara quand votre candidature est acceptée, puis versé quand le client confirme la livraison.' ?></p>
                </aside>
            </div>
        </div>
    </section>
    <!-- Form End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
    <script src="app/Views/front/assets/js/carte-google.js"></script>
</body>

</html>
