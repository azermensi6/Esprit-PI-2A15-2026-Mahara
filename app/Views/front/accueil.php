<?php
/**
 * Vue : page d'accueil.
 * Reçoit : $user (null = visiteur), $stats (chiffres publics), $missions (3 dernières missions ouvertes),
 *          $espace (tableau de bord du membre : stats + actions), $flash
 *
 * Règle de conception : un membre connecté ne voit QUE son espace.
 * Le choix « étudiant / client / recruteur » n'est proposé qu'aux visiteurs (inscription).
 */
$pageTitle   = 'Mahara | Accueil';
$currentPage = 'accueil';

$role = $user['role'] ?? null;

$nomsRoles = ['etudiant' => 'Étudiant freelance', 'client' => 'Client', 'recruteur' => 'Recruteur', 'admin' => 'Administrateur'];

/** Lien vers une page membre : connecté -> la page, visiteur -> connexion puis retour sur la page */
$lien = fn(string $page, array $params = []): string => $user
    ? 'index.php?' . http_build_query(['page' => $page] + $params)
    : 'index.php?' . http_build_query(['page' => 'connexion', 'redirect' => $page]);

// Recherche du hero : missions pour tous, sauf recruteur (offres d'emploi)
$pageRecherche = $role === 'recruteur' ? 'offres' : 'missions';

// Phrases qui défilent dans le titre (selon le rôle)
$motsHero = match ($role) {
    'client'    => ['votre besoin.', 'votre vitrine en ligne.', 'votre prochain logo.'],
    'recruteur' => ['votre prochain stagiaire.', 'vos futurs talents.', 'votre équipe.'],
    'admin'     => ['la communauté.', 'la plateforme.'],
    default     => ['votre avenir.', 'votre premier client.', 'votre expérience.', 'votre stage.'],
};

// Étapes « Comment ça marche » pour chaque espace
$etapes = [
    'etudiant'  => [
        ['Créez votre profil vérifié', 'Inscrivez-vous avec votre email universitaire, ajoutez vos compétences et votre portfolio.'],
        ['Choisissez une mission', 'Filtrez les missions par compétence, par budget et par ville, puis envoyez votre proposition.'],
        ['Soyez payé en dinars', 'Le paiement est bloqué sur la plateforme, puis versé dès que le client valide votre travail.'],
    ],
    'client'    => [
        ['Publiez votre besoin', 'Titre, budget, délai : votre mission est en ligne en deux minutes.'],
        ['Choisissez votre étudiant', 'Comparez les propositions, les prix et les portfolios des candidats.'],
        ['Payez après validation', 'Votre paiement reste bloqué jusqu\'à ce que vous validiez le travail livré.'],
    ],
    'recruteur' => [
        ['Présentez votre entreprise', 'Créez votre fiche entreprise : l\'équipe Mahara la vérifie.'],
        ['Publiez vos offres', 'Stages et emplois, avec ville, salaire et date limite.'],
        ['Rencontrez les talents', 'Des étudiants qui ont déjà fait leurs preuves sur de vraies missions.'],
    ],
];
$ongletsEtapes = $role !== null && isset($etapes[$role]) ? [$role => $etapes[$role]] : $etapes;

// Compétences mises en avant (recherche par mot-clé dans les missions)
$competences = [
    ['Développement web', 'Sites vitrines, boutiques en ligne', 'développement', '<path d="M8 6l-6 6 6 6"/><path d="M16 6l6 6-6 6"/>'],
    ['Design graphique', 'Logos, affiches, visuels', 'design', '<path d="M4 20l4-1 11-11-3-3L5 16z"/><path d="M14 6l3 3"/>'],
    ['Réseaux sociaux', 'Pages Facebook et Instagram', 'réseaux', '<path d="M4 4h16v12H8l-4 4z"/>'],
    ['Cours particuliers', 'Soutien scolaire, langues', 'cours', '<path d="M3 5h7a2 2 0 0 1 2 2v13a2 2 0 0 0-2-2H3z"/><path d="M21 5h-7a2 2 0 0 0-2 2v13a2 2 0 0 1 2-2h7z"/>'],
    ['Traduction', 'Arabe, français, anglais', 'traduction', '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a14 14 0 0 1 0 18"/><path d="M12 3a14 14 0 0 0 0 18"/>'],
    ['Saisie et Excel', 'Tableaux, données, factures', 'excel', '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18"/><path d="M9 10v10"/>'],
    ['Vidéo et photo', 'Montage, reels, retouche', 'vidéo', '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="M16 10l5-3v10l-5-3"/>'],
    ['Missions Ville', 'Pour votre municipalité et les associations', 'ville', '<path d="M3 21h18"/><path d="M5 21V10l7-5 7 5v11"/><path d="M10 21v-5h4v5"/>'],
];

// Icônes des raccourcis de l'espace membre
$icones = [
    'search'    => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
    'star'      => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
    'list'      => '<path d="M9 6h11"/><path d="M9 12h11"/><path d="M9 18h11"/><path d="M4 6h.01"/><path d="M4 12h.01"/><path d="M4 18h.01"/>',
    'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 13h18"/>',
    'book'      => '<path d="M4 19V5a2 2 0 0 1 2-2h14v16H6a2 2 0 0 0-2 2z"/><path d="M8 7h8"/>',
    'help'      => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.7"/><path d="M12 17h.01"/>',
    'plus'      => '<path d="M12 5v14"/><path d="M5 12h14"/>',
    'users'     => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6"/><path d="M16 4a4 4 0 0 1 0 8"/><path d="M22 21c0-3-1.5-5-4-5.7"/>',
    'grid'      => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
<link rel="stylesheet" href="app/Views/front/assets/css/demo-video.css">
<link rel="stylesheet" href="app/Views/front/assets/css/morph3d.css">
</head>

<body class="page-accueil">
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <!-- ========== Contenu spécifique de la page : début ========== -->

    <!-- Hero Start -->
    <section class="hero hero-modern" id="haut">
        <div class="hero-bg" aria-hidden="true">
            <span class="blob blob-1" data-parallax="30"></span>
            <span class="blob blob-2" data-parallax="-20"></span>
            <span class="blob blob-3" data-parallax="15"></span>
            <span class="hero-grid"></span>
        </div>
        <div class="container">
            <div>
<?php if (!empty($flash)): ?>
                <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>" role="alert"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?php if ($user): ?>
                <span class="hero-tag reveal" data-reveal><span class="pulse-dot"></span> Espace <?= e($nomsRoles[$role] ?? $role) ?></span>
                <h1 class="reveal" data-reveal>Bonjour <?= e($user['prenom']) ?>,<br><span class="text-gradient" data-rotate="<?= e(json_encode($motsHero, JSON_UNESCAPED_UNICODE)) ?>"><?= e($motsHero[0]) ?></span><span class="caret" aria-hidden="true"></span></h1>
                <p class="lead reveal" data-reveal><?= match ($role) {
                    'client'    => 'Publiez vos besoins et choisissez l\'étudiant qui va les réaliser. Vous ne payez qu\'après validation.',
                    'recruteur' => 'Publiez vos offres de stage et d\'emploi et repérez les étudiants qui ont déjà fait leurs preuves.',
                    'admin'     => 'Suivez l\'activité de la plateforme et traitez les demandes des membres.',
                    default     => 'Trouvez une mission près de chez vous, enrichissez votre portfolio et gagnez de l\'expérience avant votre diplôme.',
                } ?></p>
<?php else: ?>
                <span class="hero-tag reveal" data-reveal><span class="pulse-dot"></span> La plateforme freelance des étudiants tunisiens</span>
                <h1 class="reveal" data-reveal>Votre mahara,<br><span class="text-gradient" data-rotate="<?= e(json_encode($motsHero, JSON_UNESCAPED_UNICODE)) ?>"><?= e($motsHero[0]) ?></span><span class="caret" aria-hidden="true"></span></h1>
                <p class="lead reveal" data-reveal>Trouvez des missions près de chez vous, gagnez de l'expérience avant votre diplôme et aidez les commerces de votre ville à passer au numérique.</p>
<?php endif; ?>

<?php if ($role !== 'admin'): ?>
                <form class="search-box reveal" data-reveal action="index.php" method="get">
                    <input type="hidden" name="page" value="<?= $user ? $pageRecherche : 'connexion' ?>">
<?php if (!$user): ?>
                    <input type="hidden" name="redirect" value="missions">
<?php endif; ?>
                    <label for="hero-search" class="visually-hidden"><?= $pageRecherche === 'offres' ? 'Rechercher une offre' : 'Rechercher une mission' ?></label>
                    <svg class="icon search-icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                    <input id="hero-search" type="search" name="q" maxlength="80" placeholder="<?= $pageRecherche === 'offres' ? 'Ex. développeur, stage marketing…' : 'Ex. logo, site web, cours de maths…' ?>">
                    <button type="submit" class="btn btn-dark">Rechercher</button>
                </form>
<?php endif; ?>

                <div class="hero-roles reveal" data-reveal>
<?php if (!$user): ?>
                    <a href="index.php?page=inscription&amp;role=etudiant" class="btn btn-primary magnetic">Je suis étudiant</a>
                    <a href="index.php?page=inscription&amp;role=client" class="btn btn-outline magnetic">Je suis client</a>
                    <a href="index.php?page=inscription&amp;role=recruteur" class="btn btn-outline magnetic">Je suis recruteur</a>
<?php else: ?>
<?php foreach (array_slice($espace['actions'], 0, 2) as $i => [$page, $libelle]): ?>
                    <a href="index.php?page=<?= $page ?>" class="btn <?= $i === 0 ? 'btn-primary' : 'btn-outline' ?> magnetic"><?= e($libelle) ?></a>
<?php endforeach; ?>
<?php endif; ?>
                </div>
<?php if (!$user): ?>
                <p class="hero-login reveal" data-reveal>Déjà membre ? <a href="index.php?page=connexion">Connectez-vous</a></p>
<?php endif; ?>
            </div>

            <div class="hero-visual hero-morph">
                <!-- Morph 3D en particules : toque → ordinateur → carte de la Tunisie (assets/js/morph3d.js) -->
                <div class="morph-scene" id="mahara-morph" aria-hidden="true"
                     data-villes="<?= e(json_encode($villesMissions ?? [], JSON_UNESCAPED_UNICODE)) ?>"
                     data-derniere="<?= (int) ($derniereMission ?? 0) ?>"></div>
                <div class="morph-caption" aria-live="polite">
                    <div class="morph-step" id="morph-step">01 · Étudiant</div>
                    <div class="morph-title" id="morph-title">Vous avez un talent</div>
                </div>
                <div class="morph-dots" id="morph-dots">
                    <button type="button" class="on" aria-label="Forme 1 : étudiant"></button>
                    <button type="button" aria-label="Forme 2 : compétences"></button>
                    <button type="button" aria-label="Forme 3 : missions en Tunisie"></button>
                </div>

                <!-- Affiché seulement si la 3D n'est pas disponible (navigateur sans WebGL) -->
                <div class="morph-fallback">
<?php $vedette = $missions[0] ?? null; ?>
                <article class="card card-shadow mission-card float-card" data-tilt>
<?php if ($vedette): ?>
                    <div class="top"><span class="badge"><?= e($vedette['categorie']) ?></span><span class="price"><?= e(0 + $vedette['budget']) ?> TND</span></div>
                    <h3><?= e($vedette['titre']) ?></h3>
                    <div class="meta"><span><?= e($vedette['ville'] ?: 'À distance') ?></span><span><?= (int) $vedette['delai_jours'] ?> jours</span><span>Nouvelle mission</span></div>
<?php if ($role === 'etudiant'): ?>
                    <a href="index.php?page=postuler&amp;id_mission=<?= (int) $vedette['id_mission'] ?>" class="btn btn-blue btn-block">Postuler</a>
<?php elseif ($user): ?>
                    <a href="index.php?page=missions" class="btn btn-blue btn-block">Voir les missions</a>
<?php else: ?>
                    <a href="index.php?page=inscription&amp;role=etudiant&amp;redirect=postuler&amp;id_mission=<?= (int) $vedette['id_mission'] ?>" class="btn btn-blue btn-block">Postuler</a>
<?php endif; ?>
<?php else: ?>
                    <div class="top"><span class="badge">Réseaux sociaux</span><span class="price">120 TND</span></div>
                    <h3>Créer la page Facebook d'une pâtisserie</h3>
                    <div class="meta"><span>La Marsa</span><span>3 jours</span><span>Exemple</span></div>
<?php endif; ?>
                </article>
                <div class="profile-strip float-card delay" data-tilt>
                    <div class="avatar"><?= $user ? e(mb_strtoupper(mb_substr($user['prenom'], 0, 1) . mb_substr($user['nom'], 0, 1))) : 'YB' ?></div>
                    <div style="flex:1">
                        <strong><?= $user ? e($user['prenom'] . ' ' . mb_substr($user['nom'], 0, 1) . '.') . ' · ' . e($nomsRoles[$role] ?? '') : 'Yasmine B. · Étudiante vérifiée' ?></strong>
                        <small><?= $user ? 'Connecté(e) · ' . e($user['email']) : 'Design graphique · Tunis' ?></small>
                    </div>
                    <span class="text-orange"><svg class="icon" width="26" height="26" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/></svg></span>
                </div>
                </div>
                <div class="floating-chip chip-1" aria-hidden="true"><span class="chip-dot green"></span> Paiement sécurisé</div>
                <div class="floating-chip chip-2" aria-hidden="true"><span class="chip-dot orange"></span> <span data-live-total><?= (int) $stats['missions'] ?></span> missions ouvertes</div>
            </div>
        </div>
        <a href="#<?= $user ? 'mon-espace' : 'espaces' ?>" class="scroll-hint" aria-label="Descendre"><span></span></a>
    </section>
    <!-- Hero End -->


    <!-- Marquee Start -->
    <div class="marquee" aria-hidden="true">
        <div class="marquee-track">
<?php for ($k = 0; $k < 2; $k++): ?>
<?php foreach (['Tunis', 'Design', 'Sfax', 'Développement web', 'Sousse', 'Traduction', 'Nabeul', 'Réseaux sociaux', 'Ariana', 'Cours particuliers', 'Bizerte', 'Vidéo et photo', 'Monastir', 'Missions Ville'] as $mot): ?>
            <span><?= $mot ?></span>
<?php endforeach; ?>
<?php endfor; ?>
        </div>
    </div>
    <!-- Marquee End -->


<?php if ($user): ?>
    <!-- Member space Start -->
    <section class="section" id="mon-espace">
        <div class="container">
            <div class="section-head reveal" data-reveal><div><h2>Mon espace</h2><p>Votre activité sur Mahara, en un coup d'œil.</p></div></div>
<?php if ($role === 'recruteur' && ($espace['entreprise'] ?? null) !== 'verifiee'): ?>
            <div class="alert alert-info reveal" data-reveal>
<?php if (($espace['entreprise'] ?? null) === null): ?>
                Vous n'avez pas encore de fiche entreprise : <a href="index.php?page=mon-entreprise">créez-la</a> pour pouvoir publier des offres.
<?php elseif ($espace['entreprise'] === 'en_attente'): ?>
                Votre fiche entreprise est en cours de vérification par l'équipe Mahara : vos offres seront visibles dès sa validation.
<?php else: ?>
                Votre fiche entreprise a été refusée : <a href="index.php?page=mon-entreprise">mettez-la à jour</a> ou contactez l'administration.
<?php endif; ?>
            </div>
<?php endif; ?>
<?php if ($espace['stats'] !== []): ?>
            <div class="grid grid-<?= min(4, count($espace['stats'])) ?> stat-grid">
<?php foreach ($espace['stats'] as $libelle => $valeur): ?>
                <div class="card stat-tile reveal" data-reveal>
                    <strong data-count="<?= (int) $valeur ?>"><?= (int) $valeur ?></strong>
                    <span><?= e($libelle) ?></span>
                </div>
<?php endforeach; ?>
            </div>
<?php endif; ?>
            <div class="grid grid-3 action-grid">
<?php foreach ($espace['actions'] as [$page, $libelle, $texte, $icone]): ?>
                <a href="index.php?page=<?= $page ?>" class="card action-card spotlight reveal" data-reveal>
                    <span class="action-icon"><svg class="icon" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><?= $icones[$icone] ?></svg></span>
                    <strong><?= e($libelle) ?></strong>
                    <small><?= e($texte) ?></small>
                    <span class="action-arrow" aria-hidden="true">→</span>
                </a>
<?php endforeach; ?>
            </div>
        </div>
    </section>
    <!-- Member space End -->
<?php else: ?>
    <!-- Roles Start -->
    <section class="section" id="espaces">
        <div class="container">
            <div class="section-head reveal" data-reveal><div><h2>Un espace pour chacun</h2><p>Trois types de comptes, une seule plateforme. Choisissez le vôtre à l'inscription.</p></div></div>
            <div class="grid grid-3">
                <article class="card role-card role-etudiant spotlight reveal" data-reveal data-tilt>
                    <svg class="icon" width="30" height="30" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c3 3 9 3 12 0v-5"/><path d="M22 9v6"/></svg>
                    <h3>Étudiant freelance</h3>
                    <p class="text-muted">Vous proposez vos compétences et vous réalisez des missions.</p>
                    <ul><li>Profil vérifié et portfolio</li><li>Missions adaptées à votre niveau</li><li>Paiement en dinars et avis clients</li></ul>
                    <a href="index.php?page=inscription&amp;role=etudiant" class="btn btn-primary btn-block">Créer mon profil étudiant</a>
                </article>
                <article class="card role-card role-client spotlight reveal" data-reveal data-tilt>
                    <svg class="icon" width="30" height="30" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9l1-5h14l1 5"/><path d="M4 9v11h16V9"/><path d="M4 9h16"/><path d="M10 20v-6h4v6"/></svg>
                    <h3>Client</h3>
                    <p class="text-muted">Vous avez un besoin ou un problème, vous le publiez et un étudiant le résout.</p>
                    <ul><li>Publiez votre besoin en quelques minutes</li><li>Recevez les offres des étudiants</li><li>Payez seulement après validation</li></ul>
                    <a href="index.php?page=inscription&amp;role=client" class="btn btn-blue btn-block">Créer un compte client</a>
                </article>
                <article class="card role-card role-recruteur spotlight reveal" data-reveal data-tilt>
                    <svg class="icon" width="30" height="30" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="6"/><path d="M15 15l6 6"/></svg>
                    <h3>Recruteur</h3>
                    <p class="text-muted">Vous cherchez des talents à embaucher en stage ou en emploi.</p>
                    <ul><li>Recherche par compétence et par ville</li><li>Missions réalisées visibles</li><li>Publiez vos offres de stage et d'emploi</li></ul>
                    <a href="index.php?page=inscription&amp;role=recruteur" class="btn btn-dark btn-block">Créer un compte recruteur</a>
                </article>
            </div>
        </div>
    </section>
    <!-- Roles End -->
<?php endif; ?>


    <!-- Stats Start -->
    <section class="section stats-band">
        <div class="container">
            <div class="grid grid-4">
                <div class="stat-big reveal" data-reveal><strong data-count="<?= $stats['etudiants'] ?>"><?= $stats['etudiants'] ?></strong><span>étudiants actifs</span></div>
                <div class="stat-big reveal" data-reveal><strong data-count="<?= $stats['missions'] ?>"><?= $stats['missions'] ?></strong><span>missions ouvertes</span></div>
                <div class="stat-big reveal" data-reveal><strong data-count="<?= $stats['offres'] ?>"><?= $stats['offres'] ?></strong><span>offres d'emploi</span></div>
                <div class="stat-big reveal" data-reveal><strong data-count="<?= $stats['formations'] ?>"><?= $stats['formations'] ?></strong><span>formations</span></div>
            </div>
        </div>
    </section>
    <!-- Stats End -->


<?php if ($role === null || $role === 'etudiant' || $role === 'client'): ?>
    <!-- Skills Start -->
    <section class="section" id="competences">
        <div class="container">
            <div class="section-head reveal" data-reveal><div><h2>Explorez par compétence</h2><p><?= $role === 'client' ? 'Trouvez la bonne compétence pour votre besoin.' : 'Des missions adaptées à votre niveau, dans votre quartier ou à distance.' ?></p></div></div>
            <div class="grid grid-4">
<?php foreach ($competences as $i => [$titre, $texte, $motCle, $svg]): ?>
                <a href="<?= e($lien('missions', ['q' => $motCle])) ?>" class="card skill-card spotlight reveal<?= $i === 7 ? ' highlight' : '' ?>" data-reveal><svg class="icon" width="26" height="26" viewBox="0 0 24 24" aria-hidden="true"><?= $svg ?></svg><strong><?= $titre ?></strong><small><?= $texte ?></small></a>
<?php endforeach; ?>
            </div>
        </div>
    </section>
    <!-- Skills End -->
<?php endif; ?>


<?php if ($role === null || $role === 'client'): ?>
    <!-- Vidéo animée Start -->
    <section class="section" id="en-video">
        <div class="container demo-video">
            <div class="reveal" data-reveal>
                <h2>Recevez des propositions <span>en quelques minutes</span></h2>
                <p class="text-muted">Décrivez votre besoin une seule fois : les étudiants qualifiés vous répondent avec leur prix, et vous choisissez.</p>
                <ul class="demo-liste">
                    <li><span class="step-num">1</span><div><strong>Publiez votre mission</strong><p>Description, budget en dinars et ville.</p></div></li>
                    <li><span class="step-num blue">2</span><div><strong>Les étudiants postulent</strong><p>Chacun envoie un message et son prix.</p></div></li>
                    <li><span class="step-num orange">3</span><div><strong>Choisissez et payez en sécurité</strong><p>Le paiement reste bloqué jusqu'à votre validation.</p></div></li>
                </ul>
                <a class="btn btn-primary" href="<?= e($role === 'client' ? 'index.php?page=publier-mission' : 'index.php?page=inscription') ?>">Publier une mission</a>
            </div>

            <div class="demo-ecran reveal" data-reveal data-demo>
                <div class="demo-fenetre" aria-hidden="true">
                    <div class="demo-barre"><i></i><i></i><i></i><span>mahara.tn/ma-mission</span></div>
                    <div class="demo-corps">
                        <div class="demo-mission">
                            <small>Ma mission</small>
                            <h4>Logo pour mon café à Sfax</h4>
                            <div class="demo-tags"><span>Design graphique</span><span>150 DT</span><span>Sfax</span></div>
                        </div>
                        <div class="demo-titre-props">3 propositions reçues</div>
                        <div class="demo-prop"><span class="demo-avatar">SA</span><div><strong>Sarra A.</strong><small>Étudiante en design · ★ 4,9</small></div><span class="demo-prix">120 DT</span></div>
                        <div class="demo-prop demo-p2 demo-choisi"><span class="demo-avatar">YB</span><div><strong>Youssef B.</strong><small>Infographiste · ★ 5,0</small></div><span class="demo-prix">140 DT</span></div>
                        <div class="demo-prop demo-p3"><span class="demo-avatar">MK</span><div><strong>Meriem K.</strong><small>Illustratrice · ★ 4,8</small></div><span class="demo-prix">150 DT</span></div>
                    </div>
                </div>
                <div class="demo-paiement" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                    <div><strong>Paiement sécurisé</strong><small>Versé après validation</small></div>
                </div>
                <div class="demo-curseur" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 2l16 10-7 1.5L9.5 21z"/></svg></div>
                <div class="demo-controles">
                    <button type="button" class="demo-play" aria-label="Mettre l'animation en pause" aria-pressed="false">
                        <svg class="ic-pause" viewBox="0 0 24 24"><rect x="6" y="5" width="4" height="14"/><rect x="14" y="5" width="4" height="14"/></svg>
                        <svg class="ic-play" viewBox="0 0 24 24"><path d="M7 4l13 8-13 8z"/></svg>
                    </button>
                    <div class="demo-progression"><span></span></div>
                    <span class="demo-temps">0:12</span>
                </div>
                <p class="sr-only">Animation : un client publie une mission de logo, reçoit trois propositions d'étudiants, en choisit une et paie de façon sécurisée.</p>
            </div>
        </div>
    </section>
    <!-- Vidéo animée End -->
<?php endif; ?>


<?php if ($role !== 'admin'): ?>
    <!-- Steps Start -->
    <section class="section section-alt" id="comment-ca-marche">
        <div class="container">
            <div class="section-head reveal" data-reveal><div><h2>Comment ça marche</h2><?php if (count($ongletsEtapes) === 1): ?><p>Trois étapes, pour votre espace <?= e(mb_strtolower($nomsRoles[$role])) ?>.</p><?php endif; ?></div>
<?php if (count($ongletsEtapes) > 1): ?>
                <div class="tabs" role="tablist" aria-label="Choisir un espace">
<?php foreach (array_keys($ongletsEtapes) as $i => $cle): ?>
                    <button type="button" class="tab<?= $i === 0 ? ' active' : '' ?>" role="tab" id="tab-<?= $cle ?>" aria-controls="steps-<?= $cle ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= e($nomsRoles[$cle]) ?></button>
<?php endforeach; ?>
                    <span class="tab-indicator" aria-hidden="true"></span>
                </div>
<?php endif; ?>
            </div>
<?php $i = 0; foreach ($ongletsEtapes as $cle => $liste): ?>
            <div class="grid grid-3 steps" id="steps-<?= $cle ?>" role="tabpanel" aria-labelledby="tab-<?= $cle ?>" <?= $i++ > 0 ? 'hidden' : '' ?>>
<?php foreach ($liste as $n => [$titre, $texte]): ?>
                <div class="card step-card reveal" data-reveal><span class="step-num <?= ['', 'blue', 'orange'][$n] ?>"><?= $n + 1 ?></span><h3><?= e($titre) ?></h3><p class="text-muted"><?= e($texte) ?></p></div>
<?php endforeach; ?>
            </div>
<?php endforeach; ?>
        </div>
    </section>
    <!-- Steps End -->
<?php endif; ?>


    <!-- Missions Start -->
    <section class="section" id="missions-recentes">
        <div class="container">
            <div class="section-head reveal" data-reveal><div><h2>Missions récentes</h2><p>Les derniers besoins publiés par les clients.</p></div><a href="<?= e($lien('missions')) ?>" class="link-arrow">Voir toutes les missions →</a></div>
<?php if ($missions === []): ?>
            <div class="card empty-state reveal" data-reveal>
                <h3>Aucune mission ouverte pour le moment</h3>
                <p class="text-muted">Les nouvelles missions apparaîtront ici dès leur publication.</p>
<?php if ($role === 'client'): ?>
                <a href="index.php?page=publier-mission" class="btn btn-primary">Publier la première</a>
<?php endif; ?>
            </div>
<?php else: ?>
            <div class="grid grid-3">
<?php foreach ($missions as $m): ?>
                <article class="card mission-card spotlight reveal" data-reveal data-tilt>
<?php $citoyenne = ($m['type_mission'] ?? 'standard') === 'citoyenne'; ?>
                    <div class="top"><span class="badge"><?= e($m['categorie']) ?></span><span class="price"><?= $citoyenne ? 'Bénévole' : prix($m['budget']) ?></span></div>
<?php if (!empty($m['urgente_active']) || $citoyenne): ?>
                    <div style="display:flex;gap:6px;flex-wrap:wrap"><?= !empty($m['urgente_active']) ? '<span class="badge badge-urgent">🔥 Urgente</span>' : '' ?><?= $citoyenne ? '<span class="badge badge-citoyen">🏛️ Citoyenne · +' . (int) $m['points'] . ' pts</span>' : '' ?></div>
<?php endif; ?>
                    <h3><?= e($m['titre']) ?></h3>
                    <div class="meta"><span><?= e($m['ville'] ?: 'À distance') ?></span><span><?= (int) $m['delai_jours'] ?> jours</span><span><?= dateFr($m['date_publication']) ?></span></div>
<?php if ($role === 'etudiant'): ?>
                    <a href="index.php?page=postuler&amp;id_mission=<?= (int) $m['id_mission'] ?>" class="btn btn-blue btn-sm" style="align-self:flex-start">Postuler</a>
<?php elseif ($role === null): ?>
                    <a href="index.php?page=inscription&amp;role=etudiant&amp;redirect=postuler&amp;id_mission=<?= (int) $m['id_mission'] ?>" class="btn btn-outline btn-sm" style="align-self:flex-start">Inscrivez-vous pour postuler</a>
<?php endif; ?>
                </article>
<?php endforeach; ?>
            </div>
<?php endif; ?>
        </div>
    </section>
    <!-- Missions End -->


    <!-- Smart City Start -->
    <section class="section city-band" id="missions-ville">
        <div class="container">
            <div class="reveal" data-reveal>
                <span class="badge badge-orange" style="margin-bottom:14px">Ville intelligente</span>
                <h2>Les talents étudiants au service de la ville</h2>
                <p style="margin:16px 0 24px">Municipalités et associations publient des missions citoyennes : enquêtes de terrain, aide numérique aux habitants, cartographie de quartier.</p>
                <a href="<?= e($lien('missions', ['q' => 'ville'])) ?>" class="btn btn-outline">Découvrir les Missions Ville</a>
            </div>
            <div class="grid grid-2">
                <div class="city-tile reveal" data-reveal><strong>Missions par quartier</strong><span>Trouver un étudiant près de chez soi.</span></div>
                <div class="city-tile reveal" data-reveal><strong>Commerces connectés</strong><span>Les étudiants digitalisent les boutiques locales.</span></div>
                <div class="city-tile reveal" data-reveal><strong>Paiement sécurisé</strong><span>En dinars, versé après validation.</span></div>
                <div class="city-tile reveal" data-reveal><strong>Formations</strong><span>Des parcours pour progresser à votre rythme.</span></div>
            </div>
        </div>
    </section>
    <!-- Smart City End -->


    <!-- CTA Start -->
    <section class="section" id="rejoindre">
        <div class="container">
            <div class="cta-box reveal" data-reveal>
<?php if (!$user): ?>
                <h2>Votre expérience commence avant votre diplôme</h2>
                <p>Inscription gratuite, en moins d'une minute.</p>
                <div class="actions">
                    <a href="index.php?page=inscription&amp;role=etudiant" class="btn btn-dark magnetic">Créer mon profil étudiant</a>
                    <a href="index.php?page=inscription&amp;role=client" class="btn btn-outline magnetic">Publier un besoin</a>
                    <a href="index.php?page=inscription&amp;role=recruteur" class="btn btn-outline magnetic">Recruter un talent</a>
                </div>
<?php else: ?>
<?php [$ctaTitre, $ctaTexte, $ctaPage, $ctaBouton] = match ($role) {
    'client'    => ['Un nouveau besoin ?', 'Publiez-le maintenant : les étudiants de votre ville vous répondent vite.', 'publier-mission', 'Publier une mission'],
    'recruteur' => ['Vous recrutez ?', 'Publiez une offre de stage ou d\'emploi en quelques minutes.', 'publier-offre', 'Publier une offre'],
    'admin'     => ['Back office', 'Gérez les comptes, les modules et les réclamations.', 'dashboard', 'Ouvrir le back office'],
    default     => ['Un portfolio complet attire plus de clients', 'Ajoutez vos dernières réalisations pour vous démarquer.', 'ajouter-realisation', 'Ajouter une réalisation'],
}; ?>
                <h2><?= e($ctaTitre) ?></h2>
                <p><?= e($ctaTexte) ?></p>
                <div class="actions">
                    <a href="index.php?page=<?= $ctaPage ?>" class="btn btn-dark magnetic"><?= e($ctaBouton) ?></a>
                    <a href="index.php?page=profil" class="btn btn-outline magnetic">Mon profil</a>
                </div>
<?php endif; ?>
            </div>
        </div>
    </section>
    <!-- CTA End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<?php if ($role === null || $role === 'client'): ?>
<div class="barre-cta" data-barre-cta hidden aria-hidden="true">
    <a class="barre-cta-lien" href="<?= e($role === 'client' ? 'index.php?page=publier-mission' : 'index.php?page=inscription') ?>">
        <span class="barre-cta-avatars" aria-hidden="true"><span>SA</span><span>YB</span><span>MK</span></span>
        <span class="barre-cta-texte">Trouvez un freelance <em>en 2 min</em></span>
        <span class="barre-cta-fleche" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg></span>
    </a>
    <button type="button" class="barre-cta-fermer" aria-label="Fermer la barre">×</button>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
<script src="app/Views/front/assets/js/accueil.js"></script>
<!-- 3D du hero en WebGL pur (aucune bibliothèque, fonctionne hors ligne) -->
<script src="app/Views/front/assets/js/morph3d.js"></script>
<script src="app/Views/front/assets/js/barre-cta.js"></script>
</body>

</html>
