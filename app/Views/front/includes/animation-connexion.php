<?php
/**
 * Animation d'accueil après la connexion (inspirée des « preloaders » d'Awwwards, version Mahara) :
 * une grille de vignettes (compétences, villes, missions) s'allume, puis « MAHARA » apparaît en très grand
 * avec « Bonjour {prénom} », et la page se dévoile. Affichée UNE SEULE FOIS, juste après la connexion
 * (drapeau posé par AuthController, consommé ici). 100 % CSS : fonctionne aussi dans le back office.
 * Clic ou touche Échap : passer l'animation (assets/js/metiers.js).
 */
if (empty($_SESSION['animation_connexion']) || !isLoggedIn()) {
    return;
}
unset($_SESSION['animation_connexion']);

$u = currentUser();
$phrases = [
    'etudiant'  => 'Vos missions vous attendent.',
    'client'    => 'Les talents étudiants sont prêts.',
    'recruteur' => 'Découvrez les talents de Mahara.',
    'admin'     => 'Le tableau de bord est prêt.',
];
// 24 vignettes : quelques-unes « allumées » (couleur), les autres en filigrane, comme une planche contact
$vignettes = [
    ['🎨', 'Design'], ['💻', 'Code'], ['🌍', 'Traduction'], ['📱', 'Réseaux'], ['🎬', 'Vidéo'], ['📚', 'Cours'],
    ['📍', 'Tunis'], ['📍', 'Sfax'], ['📍', 'Sousse'], ['📍', 'Bizerte'], ['📍', 'Nabeul'], ['📍', 'Gabès'],
    ['📋', 'Missions'], ['💬', 'Messages'], ['⭐', 'Avis'], ['🏛️', 'Citoyen'], ['🎓', 'Formations'], ['💳', 'Paiement'],
    ['🔥', 'Urgent'], ['🤝', 'Clients'], ['🏆', 'Badges'], ['🔐', 'Sécurité'], ['📈', 'Progrès'], ['✨', 'Talent'],
];
$allumees = [3, 8, 13, 16, 21];
?>
    <link href="app/Views/front/assets/css/animation-connexion.css" rel="stylesheet">
    <div class="anim-connexion" data-anim-connexion role="status" aria-label="Connexion réussie, bienvenue <?= e($u['prenom']) ?>">
        <div class="anim-grille" aria-hidden="true">
<?php foreach ($vignettes as $i => [$icone, $mot]): ?>
            <span class="anim-vignette<?= in_array($i, $allumees, true) ? ' allumee' : '' ?>" style="--i:<?= $i ?>"><b><?= $icone ?></b><small><?= e($mot) ?></small></span>
<?php endforeach; ?>
        </div>
        <div class="anim-titre" aria-hidden="true">
<?php foreach (str_split('MAHARA') as $i => $lettre): ?>
            <span style="--l:<?= $i ?>"><?= $lettre ?></span>
<?php endforeach; ?>
        </div>
        <p class="anim-bonjour">Bonjour <strong><?= e($u['prenom']) ?></strong> 👋 <span><?= e($phrases[$u['role']] ?? '') ?></span></p>
        <span class="anim-passer" aria-hidden="true">Cliquer pour passer</span>
    </div>
