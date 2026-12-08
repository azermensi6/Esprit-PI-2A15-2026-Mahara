      <!-- ========== header start ========== -->
      <header class="header">
        <div class="container-fluid">
          <div class="header-left">
            <button type="button" class="menu-toggle-btn" aria-label="Ouvrir le menu" aria-expanded="false"><svg class="icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/></svg></button>
            <!-- Recherche rapide : liste des utilisateurs filtrée (nom, prénom ou email) -->
            <form class="header-search" action="index.php" method="get" role="search">
              <input type="hidden" name="page" value="admin-utilisateurs">
              <svg class="icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="6"/><path d="M15 15l6 6"/></svg>
              <label for="header-search" style="position:absolute;left:-9999px">Rechercher un utilisateur</label>
              <input id="header-search" type="search" name="q" maxlength="80" placeholder="Rechercher un utilisateur (nom, email)" value="<?= ($currentPage ?? '') === 'admin-utilisateurs' ? e(input($_GET, 'q')) : '' ?>" />
            </form>
          </div>
          <div class="header-right">
            <a href="index.php?page=notifications" class="header-icon-btn" data-notification-link data-count-url="index.php?page=notifications-count" aria-label="Notifications non lues : <?= (int) ($notificationsUnread ?? 0) ?>" title="Centre de notifications">
              <svg class="icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
              <span class="count" data-notification-badge <?= empty($notificationsUnread) ? 'hidden' : '' ?>><?= (int) ($notificationsUnread ?? 0) ?></span>
            </a>
<?php $enAttente = ($aTraiter['admin-reclamations'] ?? 0) + ($aTraiter['admin-utilisateurs'] ?? 0); ?>
            <a href="index.php?page=<?= ($aTraiter['admin-reclamations'] ?? 0) > 0 || ($aTraiter['admin-utilisateurs'] ?? 0) === 0 ? 'admin-reclamations' : 'admin-utilisateurs&amp;statut=en_attente' ?>" class="header-icon-btn" aria-label="<?= $enAttente ?> élément(s) à traiter" title="<?= (int) ($aTraiter['admin-reclamations'] ?? 0) ?> réclamation(s) · <?= (int) ($aTraiter['admin-utilisateurs'] ?? 0) ?> compte(s) à valider"><svg class="icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/></svg><?php if ($enAttente > 0): ?><span class="dot"></span><?php endif; ?></a>
            <div class="profile-box">
<?php $admin = currentUser(); ?>
              <div class="avatar"><?= e(mb_strtoupper(mb_substr($admin['prenom'] ?? 'A', 0, 1) . mb_substr($admin['nom'] ?? 'D', 0, 1))) ?></div>
              <div class="info"><strong><?= e(trim(($admin['prenom'] ?? '') . ' ' . ($admin['nom'] ?? ''))) ?: 'Administrateur' ?></strong><a href="index.php?page=deconnexion">Se déconnecter</a></div>
            </div>
          </div>
        </div>
      </header>
      <!-- ========== header end ========== -->
