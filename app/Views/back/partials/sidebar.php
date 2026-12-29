<?php
// $currentPage est fourni par le Controller (voir app/Controllers/Controller.php)
// $aTraiter : nombre d'éléments en attente par page (calculé dans Controller::render)
$currentPage = $currentPage ?? 'dashboard';
$aTraiter    = $aTraiter ?? [];

// Icônes SVG (traits) utilisées dans le menu
$icones = [
    'users'    => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6"/><path d="M16 4a4 4 0 0 1 0 8"/><path d="M22 21c0-3-1.5-5-4-5.7"/>',
    'help'     => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.7"/><path d="M12 17h.01"/>',
    'star'     => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
    'shield'   => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
    'image'    => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
    'tag'      => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="7.5" r="1.2"/>',
    'list'     => '<path d="M9 6h11"/><path d="M9 12h11"/><path d="M9 18h11"/><path d="M4 6h.01"/><path d="M4 12h.01"/><path d="M4 18h.01"/>',
    'building' => '<path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"/><path d="M16 9h3a2 2 0 0 1 2 2v10"/><path d="M8 7h4"/><path d="M8 11h4"/><path d="M8 15h4"/><path d="M3 21h18"/>',
    'brief'    => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 13h18"/>',
    'chart'    => '<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>',
    'send'     => '<path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4z"/>',
    'card'     => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M6 15h4"/>',
    'folder'   => '<path d="M3 6a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
    'book'     => '<path d="M4 19V5a2 2 0 0 1 2-2h14v16H6a2 2 0 0 0-2 2z"/><path d="M8 7h8"/>',
    'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
];

// Tous les modules, chacun avec toutes ses pages : [libellé, page de la liste, pages actives (liste + formulaire), icône]
$modules = [
    'Commun' => [
        ['Utilisateurs', 'admin-utilisateurs', ['admin-utilisateurs', 'admin-utilisateur-form'], 'users'],
        ['Réclamations', 'admin-reclamations', ['admin-reclamations', 'admin-reclamation-form'], 'help'],
        ['Mise à jour de la base', 'admin-migrations', ['admin-migrations'], 'folder'],
        ['Paramètres du site', 'admin-parametres', ['admin-parametres'], 'list'],
        ['Affichage (thème, accessibilité)', 'admin-affichage', ['admin-affichage'], 'settings'],
    ],
    'Candidatures' => [
        ['Candidatures', 'admin-candidatures', ['admin-candidatures'], 'send'],
        ['Historique des candidatures', 'admin-historique-candidatures', ['admin-historique-candidatures'], 'list'],
    ],
    'Missions' => [
        ['Missions', 'admin-missions', ['admin-missions', 'admin-mission-form'], 'list'],
        ['Catégories', 'admin-categories', ['admin-categories', 'admin-categorie-form'], 'tag'],
        ['Organismes (citoyennes)', 'admin-organismes', ['admin-organismes'], 'building'],
    ],
    'Paiements' => [
        ['Paiements', 'admin-paiements', ['admin-paiements', 'admin-paiement-form'], 'card'],
        ['Remboursements', 'admin-remboursements', ['admin-remboursements'], 'help'],
        ['Journal de sécurité', 'admin-journal-securite', ['admin-journal-securite'], 'shield'],
    ],
    'Portfolio' => [
        ['Compétences', 'admin-competences', ['admin-competences', 'admin-competence-form'], 'star'],
        ['Réalisations', 'admin-realisations', ['admin-realisations', 'admin-realisation-form'], 'image'],
        ['Vérifications étudiantes', 'admin-verifications', ['admin-verifications', 'admin-verification-form'], 'shield'],
    ],
    'Recrutement' => [
        ['Entreprises', 'admin-entreprises', ['admin-entreprises', 'admin-entreprise-form'], 'building'],
        ['Offres d\'emploi', 'admin-offres', ['admin-offres', 'admin-offre-form'], 'brief'],
        ['Statistiques', 'admin-statistiques-recrutement', ['admin-statistiques-recrutement'], 'chart'],
    ],
    'Formations' => [
        ['Catégories de formation', 'admin-categories-formation', ['admin-categories-formation', 'admin-categorie-formation-form'], 'folder'],
        ['Formations', 'admin-formations', ['admin-formations', 'admin-formation-form'], 'book'],
    ],
];
?>
    <!-- ======== sidebar-nav start =========== -->
    <aside class="sidebar-nav-wrapper">
      <div class="navbar-logo">
        <a href="index.php?page=dashboard">
          <img src="app/Views/back/assets/images/logo/logo-icone.png" alt="" />
          <span class="brand"><strong>MAHARA</strong><small>BACK OFFICE</small></span>
        </a>
      </div>
      <nav class="sidebar-nav" aria-label="Menu du back office">
        <ul>
          <li class="nav-item <?= isActive('dashboard', $currentPage) ?>">
            <a href="index.php?page=dashboard"><svg class="icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/></svg><span class="text">Tableau de bord</span></a>
          </li>
          <li class="nav-item <?= isActive('admin-live', $currentPage) ?>">
            <a href="index.php?page=admin-live"><svg class="icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg><span class="text">En direct</span><span class="count" title="Mis à jour en temps réel" style="background:#22A55B">LIVE</span></a>
          </li>

<?php foreach ($modules as $titre => $liens): ?>
          <li class="nav-title"><?= e($titre) ?></li>
<?php foreach ($liens as [$libelle, $page, $pages, $icone]): ?>
          <li class="nav-item <?= in_array($currentPage, $pages, true) ? 'active' : '' ?>">
            <a href="index.php?page=<?= $page ?>"<?= in_array($currentPage, $pages, true) ? ' aria-current="page"' : '' ?>>
              <svg class="icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><?= $icones[$icone] ?></svg><span class="text"><?= e($libelle) ?></span>
<?php if (!empty($aTraiter[$page])): ?>
              <span class="count" title="À traiter"><?= (int) $aTraiter[$page] ?></span>
<?php endif; ?>
            </a>
          </li>
<?php endforeach; ?>
<?php endforeach; ?>

          <span class="divider"></span>
          <li class="nav-item">
            <a href="index.php?page=accueil"><svg class="icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a14 14 0 0 1 0 18"/><path d="M12 3a14 14 0 0 0 0 18"/></svg><span class="text">Voir le site</span></a>
          </li>
          <li class="nav-item">
            <a href="index.php?page=deconnexion"><svg class="icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg><span class="text">Se déconnecter</span></a>
          </li>
        </ul>
      </nav>
    </aside>
    <!-- ======== sidebar-nav end =========== -->
