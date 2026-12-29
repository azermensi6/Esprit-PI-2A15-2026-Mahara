<?php
/**
 * Vue : page d'accueil.
 * Reçoit : $user (null = visiteur), $missions (5 dernières missions ouvertes),
 *          $categories (catégories avec des missions ouvertes : id, nom, nb), $derniereMission, $espace (tableau de bord du membre : stats + actions), $flash
 *
 *          $galerie (images que des étudiants ont accepté d'afficher, sans leur nom), $formations et $offres (à venir)
 * Ordre : hero, (Mon espace), missions, galerie, démo du paiement bloqué, comment ça marche,
 *         formations et stages, ville, appel final.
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
        ['Soyez payé en dinars', 'Le paiement est bloqué sur la plateforme, puis versé dès que le client valide votre travail. Mahara garde 10 % de commission.'],
    ],
    'client'    => [
        ['Publiez votre besoin', 'Titre, budget en dinars, délai et ville : les étudiants voient votre mission tout de suite.'],
        ['Choisissez votre étudiant', 'Comparez les propositions, les prix et les portfolios des candidats.'],
        ['Payez en sécurité', 'Vous réglez le prix convenu. Il reste bloqué jusqu\'à ce que vous validiez le travail livré.'],
    ],
    'recruteur' => [
        ['Présentez votre entreprise', 'Créez votre fiche entreprise : l\'équipe Mahara la vérifie.'],
        ['Publiez vos offres', 'Stages et emplois, avec ville, salaire et date limite.'],
        ['Rencontrez les talents', 'Des étudiants qui ont déjà fait leurs preuves sur de vraies missions.'],
    ],
];
$ongletsEtapes = $role !== null && isset($etapes[$role]) ? [$role => $etapes[$role]] : $etapes;

// Présentation de chaque espace, à côté de ses étapes (visiteur)
$espaces = [
    'etudiant'  => ['Vous proposez vos compétences', 'Profil vérifié, portfolio et avis clients : chaque mission prépare la suivante.', 'Créer mon profil étudiant'],
    'client'    => ['Vous avez un besoin à confier', 'Commerce, association ou particulier : un étudiant près de chez vous peut s\'en charger.', 'Créer un compte client'],
    'recruteur' => ['Vous cherchez un stagiaire ou un employé', 'Recherchez par compétence et par ville, avec les missions déjà réalisées sous les yeux.', 'Créer un compte recruteur'],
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
<link rel="stylesheet" href="app/Views/front/assets/css/accueil.css?v=<?= @filemtime(__DIR__ . '/assets/css/accueil.css') ?>">
</head>

<body class="page-accueil">
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <!-- ========== Contenu spécifique de la page : début ========== -->

    <!-- Hero Start -->
    <section class="hero hero-modern hero-video<?= $user ? ' hero-membre' : '' ?>" id="haut">
        <div class="hero-bg" aria-hidden="true">
            <!-- Vidéo de fond : muette (obligatoire pour l'autoplay), hero.jpg s'affiche en attendant -->
            <video class="hero-video-media" autoplay muted loop playsinline tabindex="-1">
                <source src="app/Views/front/assets/video/hero.mp4" type="video/mp4">
            </video>
            <span class="hero-video-overlay"></span>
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
                    <input type="hidden" name="page" value="<?= $pageRecherche ?>">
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
        </div>
        <a href="#<?= $user ? 'mon-espace' : 'missions-recentes' ?>" class="scroll-hint" aria-label="Descendre"><span></span></a>
    </section>
    <!-- Hero End -->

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
<?php endif; ?>


    <!-- Missions Start -->
    <section class="section missions-panneau" id="missions-recentes">
        <div class="container">
            <div class="section-head"><h2>Missions ouvertes en ce moment</h2><a href="index.php?page=missions" class="link-arrow">Voir toutes les missions</a></div>
<?php if ($categories !== []): ?>
            <nav class="missions-filtres" aria-label="Missions par compétence">
<?php foreach ($categories as $c): ?>
                <a href="index.php?page=missions&amp;cat[]=<?= $c['id'] ?>"><?= e($c['nom']) ?> <span><?= $c['nb'] ?></span></a>
<?php endforeach; ?>
            </nav>
<?php endif; ?>
<?php if ($missions === []): ?>
            <div class="missions-liste missions-vide">
                <h3>Aucune mission ouverte pour le moment</h3>
                <p class="text-muted">Les nouvelles missions apparaîtront ici dès leur publication.</p>
<?php if ($role === 'client'): ?>
                <a href="index.php?page=publier-mission" class="btn btn-primary">Publier la première</a>
<?php endif; ?>
            </div>
<?php else: ?>
            <ul class="missions-liste">
<?php foreach ($missions as $m): ?>
<?php $citoyenne = ($m['type_mission'] ?? 'standard') === 'citoyenne'; ?>
                <li>
                    <div class="mission-ligne-texte">
                        <h3><?= e($m['titre']) ?> <?= badgeNouveau($m['date_publication']) ?></h3>
                        <p><span><?= e($m['categorie']) ?></span><span><?= e($m['ville'] ?: 'À distance') ?></span><span><?= (int) $m['delai_jours'] ?> jour<?= $m['delai_jours'] > 1 ? 's' : '' ?></span><?= !empty($m['urgente_active']) ? '<span class="mission-urgente">Urgente</span>' : '' ?><?= $citoyenne ? '<span>Mission citoyenne, ' . (int) $m['points'] . ' points</span>' : '' ?></p>
                    </div>
                    <strong class="mission-ligne-prix"><?= $citoyenne ? 'Bénévole' : prix($m['budget']) ?></strong>
<?php if ($role === 'etudiant' || $role === null): ?>
                    <a href="index.php?<?= $role === null ? 'page=inscription&amp;role=etudiant&amp;redirect=postuler' : 'page=postuler' ?>&amp;id_mission=<?= (int) $m['id_mission'] ?>" class="btn btn-outline btn-sm" aria-label="Postuler à la mission <?= e($m['titre']) ?>">Postuler</a>
<?php endif; ?>
                </li>
<?php endforeach; ?>
            </ul>
<?php endif; ?>
        </div>
    </section>
    <!-- Missions End -->


<?php if ($galerie !== []): ?>
    <!-- Galerie Start -->
    <section class="section galerie-section" id="realisations">
        <div class="container">
            <div class="section-head">
                <h2>Réalisé par des étudiants</h2>
<?php if ($role === 'etudiant'): ?>
                <a href="index.php?page=ajouter-realisation" class="btn btn-primary">Montrer mon travail</a>
<?php elseif ($role === null || $role === 'client'): ?>
                <a href="index.php?page=<?= $role === null ? 'inscription&amp;role=client' : 'publier-mission' ?>" class="btn btn-primary">Confier un projet</a>
<?php endif; ?>
            </div>
            <div class="galerie" tabindex="0" role="group" aria-label="Réalisations des étudiants">
<?php foreach ($galerie as $g): ?>
                <figure style="--r:<?= $g['ratio'] ?>">
                    <img src="<?= e($g['url']) ?>" width="<?= $g['largeur'] ?>" height="<?= $g['hauteur'] ?>" alt="<?= e($g['titre']) ?>" loading="lazy" decoding="async">
                    <figcaption><strong><?= e($g['titre']) ?></strong><span><?= e($g['competence']) ?></span></figcaption>
                </figure>
<?php endforeach; ?>
            </div>
        </div>
    </section>
    <!-- Galerie End -->
<?php endif; ?>


<?php if ($role === null): ?>
    <!-- Démo du paiement bloqué Start -->
    <section class="section" id="en-video">
        <div class="container demo-video">
            <div>
                <h2>Votre argent reste bloqué jusqu'à votre validation</h2>
                <p class="demo-texte">Vous publiez votre besoin, les étudiants proposent leur prix, vous choisissez. Le paiement attend sur Mahara et l'étudiant le reçoit quand vous confirmez la livraison.</p>
                <a class="btn btn-primary" href="index.php?page=inscription&amp;role=client">Publier une mission</a>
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
                    <span class="demo-temps">Exemple</span>
                </div>
                <p class="sr-only">Animation : un client publie une mission de logo, reçoit trois propositions d'étudiants, en choisit une et paie de façon sécurisée.</p>
            </div>
        </div>
    </section>
    <!-- Démo du paiement bloqué End -->
<?php endif; ?>


<?php if ($role !== 'admin'): ?>
    <!-- Steps Start -->
    <section class="section section-alt" id="comment-ca-marche">
        <div class="container">
            <div class="section-head"><h2>Comment ça marche</h2>
<?php if (count($ongletsEtapes) > 1): ?>
                <div class="tabs" role="tablist" aria-label="Choisir un espace">
<?php foreach (array_keys($ongletsEtapes) as $i => $cle): ?>
                    <button type="button" class="tab<?= $i === 0 ? ' active' : '' ?>" role="tab" id="tab-<?= $cle ?>" aria-controls="steps-<?= $cle ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= $cle === 'etudiant' ? 'Étudiant' : e($nomsRoles[$cle]) ?></button>
<?php endforeach; ?>
                    <span class="tab-indicator" aria-hidden="true"></span>
                </div>
<?php endif; ?>
            </div>
<?php $i = 0; foreach ($ongletsEtapes as $cle => $liste): ?>
            <div class="parcours<?= $user ? ' parcours-membre' : '' ?>" id="steps-<?= $cle ?>" <?= $user ? '' : 'role="tabpanel" aria-labelledby="tab-' . $cle . '"' ?> <?= $i++ > 0 ? 'hidden' : '' ?>>
<?php if (!$user): ?>
                <div class="parcours-intro">
                    <h3><?= e($espaces[$cle][0]) ?></h3>
                    <p><?= e($espaces[$cle][1]) ?></p>
                    <a href="index.php?page=inscription&amp;role=<?= $cle ?>" class="btn btn-dark"><?= e($espaces[$cle][2]) ?></a>
                </div>
<?php endif; ?>
                <ol class="parcours-etapes">
<?php foreach ($liste as [$titre, $texte]): ?>
                    <li><strong><?= e($titre) ?></strong><p><?= e($texte) ?></p></li>
<?php endforeach; ?>
                </ol>
            </div>
<?php endforeach; ?>
        </div>
    </section>
    <!-- Steps End -->
<?php endif; ?>


<?php if ($formations !== [] || $offres !== []): ?>
<?php
// Visiteur : l'inscription d'abord, puis retour sur la formation ou l'offre choisie
$lienDetail = fn(string $page, int $id): string => 'index.php?' . ($role === null ? 'page=inscription&amp;role=etudiant&amp;redirect=' : 'page=') . $page . '&amp;id=' . $id;
$modes = App\Controllers\FormationController::MODES;
?>
    <!-- Formations et stages Start -->
    <section class="section" id="formations-stages">
        <div class="container">
            <div class="avenir-tete">
                <h2>Apprendre, puis décrocher un stage</h2>
<?php if ($role === null): ?>
                <p>Un compte étudiant gratuit suffit pour s'inscrire et postuler.</p>
<?php endif; ?>
            </div>
            <div class="avenir<?= $formations === [] || $offres === [] ? ' avenir-seul' : '' ?>">
<?php if ($formations !== []): ?>
                <div class="avenir-bloc avenir-formations">
                    <h3>Prochaines formations</h3>
                    <ul>
<?php foreach ($formations as $f): ?>
                        <li><a href="<?= $lienDetail('formation-detail', (int) $f['id_formation']) ?>">
                            <span><strong><?= e($f['titre']) ?></strong><small><?= e($modes[$f['mode']] ?? $f['mode']) ?>, <?= (int) $f['duree_heures'] ?> h<?= $f['date_debut'] ? ', dès le ' . dateFr($f['date_debut']) : '' ?></small></span>
                            <b><?= (float) $f['prix'] > 0 ? prix($f['prix']) : 'Gratuit' ?></b>
                        </a></li>
<?php endforeach; ?>
                    </ul>
<?php if ($role !== null): ?>
                    <a href="index.php?page=formations" class="btn btn-dark">Toutes les formations</a>
<?php endif; ?>
                </div>
<?php endif; ?>
<?php if ($offres !== []): ?>
                <div class="avenir-bloc avenir-offres">
                    <h3>Stages et emplois</h3>
                    <ul>
<?php foreach ($offres as $o): ?>
                        <li><a href="<?= $lienDetail('offre-detail', (int) $o['id_offre']) ?>">
                            <span><strong><?= e($o['titre']) ?></strong><small><?= e($o['entreprise']) ?>, <?= e($o['ville']) ?><?= $o['date_limite'] ? ', jusqu\'au ' . dateFr($o['date_limite']) : '' ?></small></span>
                            <b><?= (float) $o['salaire'] > 0 ? prix($o['salaire']) . ' / mois' : ($o['type_offre'] === 'stage' ? 'Stage' : 'Emploi') ?></b>
                        </a></li>
<?php endforeach; ?>
                    </ul>
<?php if ($role !== null): ?>
                    <a href="index.php?page=offres" class="btn btn-dark">Toutes les offres</a>
<?php endif; ?>
                </div>
<?php endif; ?>
            </div>
        </div>
    </section>
    <!-- Formations et stages End -->
<?php endif; ?>


    <!-- Smart City Start -->
    <section class="section city-band" id="missions-ville">
        <div class="container">
            <h2>Les talents étudiants au service de la ville</h2>
            <div>
                <p>Municipalités et associations publient des missions citoyennes : enquêtes de terrain, aide numérique aux habitants, cartographie de quartier.</p>
                <a href="index.php?page=missions&amp;type=citoyenne" class="btn btn-outline">Voir les Missions Ville</a>
            </div>
        </div>
    </section>
    <!-- Smart City End -->


    <!-- CTA Start -->
    <section class="appel" id="rejoindre">
        <div class="container">
<?php if (!$user): ?>
                <h2>Votre expérience commence avant votre diplôme</h2>
                <div>
                    <p>L'inscription est gratuite.</p>
                    <a href="index.php?page=inscription&amp;role=etudiant" class="btn appel-bouton">Créer mon profil étudiant</a>
                    <p class="appel-autres">Vous êtes <a href="index.php?page=inscription&amp;role=client">client</a> ou <a href="index.php?page=inscription&amp;role=recruteur">recruteur</a> ?</p>
                </div>
<?php else: ?>
<?php [$ctaTitre, $ctaTexte, $ctaPage, $ctaBouton] = match ($role) {
    'client'    => ['Un nouveau besoin ?', 'Publiez-le maintenant : les étudiants de votre ville vous répondent vite.', 'publier-mission', 'Publier une mission'],
    'recruteur' => ['Vous recrutez ?', 'Publiez une offre de stage ou d\'emploi et recevez des candidatures.', 'publier-offre', 'Publier une offre'],
    'admin'     => ['Back office', 'Gérez les comptes, les modules et les réclamations.', 'dashboard', 'Ouvrir le back office'],
    default     => ['Un portfolio complet attire plus de clients', 'Ajoutez vos dernières réalisations pour vous démarquer.', 'ajouter-realisation', 'Ajouter une réalisation'],
}; ?>
                <h2><?= e($ctaTitre) ?></h2>
                <div>
                    <p><?= e($ctaTexte) ?></p>
                    <a href="index.php?page=<?= $ctaPage ?>" class="btn appel-bouton"><?= e($ctaBouton) ?></a>
                </div>
<?php endif; ?>
        </div>
    </section>
    <!-- CTA End -->

    <!-- ========== Contenu spécifique de la page : fin ========== -->

<!-- Annonce des missions publiées pendant la visite (missions-direct.js) -->
<div class="annonce-mission" data-missions-direct data-derniere="<?= (int) ($derniereMission ?? 0) ?>" role="status"></div>

<?php if ($role === null || $role === 'client'): ?>
<div class="barre-cta" data-barre-cta hidden aria-hidden="true">
    <a class="barre-cta-lien" href="<?= e($role === 'client' ? 'index.php?page=publier-mission' : 'index.php?page=inscription') ?>">
        <span class="barre-cta-avatars" aria-hidden="true"><span>SA</span><span>YB</span><span>MK</span></span>
        <span class="barre-cta-texte">Trouvez un freelance</span>
        <span class="barre-cta-fleche" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg></span>
    </a>
    <button type="button" class="barre-cta-fermer" aria-label="Fermer la barre">×</button>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
<script src="app/Views/front/assets/js/accueil.js"></script>
<script src="app/Views/front/assets/js/missions-direct.js"></script>
<script src="app/Views/front/assets/js/barre-cta.js"></script>
</body>

</html>
