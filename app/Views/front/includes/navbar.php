<?php
// $currentPage est défini en haut de chaque page (ex : 'accueil')
$currentPage = $currentPage ?? 'accueil';

// Visiteur : liens vers les sections de l'accueil (défilement sur l'accueil, sinon retour à l'accueil)
$sectionsAccueil = [
    'comment-ca-marche' => t('nav.comment'),
    'missions-ville'    => t('nav.ville'),
];
$ancre = fn(string $id): string => ($currentPage === 'accueil' ? '' : 'index.php?page=accueil') . '#' . $id;

// Membre connecté : liens de son espace selon son rôle (page => libellé)
$liensParRole = [
    'etudiant'  => ['missions' => t('nav.missions'), 'offres' => t('nav.offres'), 'formations' => t('nav.formations'), 'portfolio' => t('nav.portfolio'), 'mes-candidatures' => t('nav.mes_candidatures'), 'messages' => t('nav.messages'), 'mes-reclamations' => t('nav.reclamations')],
    'client'    => ['missions' => t('nav.missions'), 'publier-mission' => t('nav.publier_mission'), 'mes-missions' => t('nav.mes_missions'), 'candidatures-recues' => t('nav.candidatures_recues'), 'mes-paiements' => t('nav.mes_paiements'), 'messages' => t('nav.messages'), 'mes-reclamations' => t('nav.reclamations')],
    'recruteur' => ['offres' => t('nav.offres'), 'publier-offre' => t('nav.publier_offre'), 'mon-entreprise' => t('nav.mon_entreprise'), 'talents' => t('nav.talents'), 'mes-reclamations' => t('nav.reclamations')],
    'admin'     => ['missions' => t('nav.missions'), 'offres' => t('nav.offres'), 'formations' => t('nav.formations'), 'dashboard' => t('nav.back_office')],
];
// Bouton de langue : revient sur la même page après le changement
$retourLangue = http_build_query(['page' => 'langue', 'l' => langue() === 'fr' ? 'en' : 'fr', 'retour' => $currentPage] + safeRedirectParams($_GET));
$liensMembre = isLoggedIn() ? ($liensParRole[currentUser()['role']] ?? []) : [];
// Action principale du rôle : le seul bouton orange de la barre (dans le menu sur téléphone)
$actionPrincipale = isLoggedIn() ? (['client' => 'publier-mission', 'recruteur' => 'publier-offre'][currentUser()['role']] ?? null) : null;
?>
    <a href="#contenu" class="lien-evitement"><?= langue() === 'en' ? 'Skip to content' : 'Aller au contenu' ?></a>
    <!-- Navbar Start -->
    <nav class="navbar<?= count($liensMembre) >= 6 ? ' navbar-chargee' : '' ?>">
        <div class="container">
            <a href="index.php?page=accueil" class="navbar-brand">
                <img src="app/Views/front/assets/img/logo-icone.png" alt="">
                <span>MAHARA</span>
            </a>
            <button type="button" class="navbar-toggler" aria-label="<?= e(t('nav.menu')) ?>" aria-expanded="false">
                <svg class="icon" width="28" height="28" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/></svg>
            </button>
            <div class="navbar-collapse">
                <ul class="navbar-nav">
<?php if (!isLoggedIn()): ?>
                    <li><a href="<?= $ancre('haut') ?>" class="nav-link <?= isActive('accueil', $currentPage) ?>"><?= e(t('nav.accueil')) ?></a></li>
                    <li><a href="index.php?page=missions" class="nav-link <?= isActive('missions', $currentPage) ?>"><?= e(t('nav.missions')) ?></a></li>
<?php foreach ($sectionsAccueil as $id => $libelle): ?>
                    <li><a href="<?= $ancre($id) ?>" class="nav-link"><?= e($libelle) ?></a></li>
<?php endforeach; ?>
<?php else: ?>
<?php foreach ($liensMembre as $page => $libelle): ?>
                    <li<?= $page === $actionPrincipale ? ' class="nav-mobile"' : '' ?>><a href="index.php?page=<?= $page ?>" class="nav-link <?= isActive($page, $currentPage) ?>"><?= e($libelle) ?></a></li>
<?php endforeach; ?>
<?php endif; ?>
                    <!-- Téléphone : tout ce qui ne tient pas dans la barre -->
<?php if (isLoggedIn()): ?>
                    <li class="nav-mobile nav-separateur"><a href="index.php?page=profil" class="nav-link <?= isActive('profil', $currentPage) ?>"><?= e(t('nav.profil')) ?></a></li>
<?php else: ?>
                    <li class="nav-mobile nav-separateur"><a href="index.php?page=connexion" class="nav-link <?= isActive('connexion', $currentPage) ?>"><?= e(t('nav.connexion')) ?></a></li>
<?php endif; ?>
                    <li class="nav-mobile"><a href="index.php?page=parametres" class="nav-link <?= isActive('parametres', $currentPage) ?>"><?= e(t('nav.parametres')) ?></a></li>
                    <li class="nav-mobile"><a href="index.php?<?= e($retourLangue) ?>" class="nav-link" lang="<?= langue() === 'fr' ? 'en' : 'fr' ?>"><?= e(t('nav.langue')) ?></a></li>
<?php if (isLoggedIn()): ?>
                    <li class="nav-mobile"><a href="index.php?page=deconnexion" class="nav-link"><?= e(t('nav.deconnexion')) ?></a></li>
<?php endif; ?>
                </ul>
            </div>
            <div class="navbar-actions">
                <a href="index.php?<?= e($retourLangue) ?>" class="navbar-outil" title="<?= e(t('nav.langue_titre')) ?>" lang="<?= langue() === 'fr' ? 'en' : 'fr' ?>"><?= langue() === 'fr' ? 'EN' : 'FR' ?></a>
                <a href="index.php?page=mahara-pass" class="navbar-outil pass-chapeau js-pass" title="Mahara Pass" aria-label="<?= langue() === 'en' ? 'Open the Mahara Pass' : 'Ouvrir le Mahara Pass' ?>"><?php require __DIR__ . '/chapeau.php'; ?></a>
                <a href="index.php?page=parametres" class="navbar-outil js-reglages" title="<?= e(t('nav.parametres')) ?>" aria-label="<?= e(t('nav.parametres')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg></a>
<?php if (isLoggedIn()): ?>
<?php require __DIR__ . '/cloche.php'; ?>
<?php if ($actionPrincipale !== null): ?>
                <a href="index.php?page=<?= $actionPrincipale ?>" class="btn btn-primary btn-sm btn-action-role"><?= e($liensMembre[$actionPrincipale]) ?></a>
<?php endif; ?>
                <details class="menu-compte">
                    <summary class="btn btn-outline btn-sm lien-profil"><?= avatar((int) currentUser()['id'], currentUser()['prenom'], currentUser()['nom'], 'avatar-mini') ?><?= e(currentUser()['prenom']) ?><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></summary>
                    <div class="menu-compte-panneau">
                        <a href="index.php?page=profil"><?= e(t('nav.profil')) ?></a>
                        <a href="index.php?page=parametres"><?= e(t('nav.parametres')) ?></a>
                        <a href="index.php?page=deconnexion"><?= e(t('nav.deconnexion')) ?></a>
                    </div>
                </details>
<?php else: ?>
                <a href="index.php?page=connexion" class="btn btn-outline btn-sm"><?= e(t('nav.connexion')) ?></a>
                <a href="index.php?page=inscription" class="btn btn-primary btn-sm"><?= e(t('nav.inscription')) ?></a>
<?php endif; ?>
            </div>
        </div>
    </nav>
    <!-- Navbar End -->
    <span id="contenu" tabindex="-1"></span>
