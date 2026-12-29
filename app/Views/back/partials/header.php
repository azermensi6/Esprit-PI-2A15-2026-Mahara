      <!-- ========== header start ========== -->
      <header class="header">
        <div class="container-fluid">
          <div class="header-left">
            <button type="button" class="menu-toggle-btn" aria-label="Ouvrir le menu" aria-expanded="false"><svg class="icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/></svg></button>
            <!-- Recherche globale : page « admin-recherche » (RechercheController) -->
            <form class="header-search" action="index.php" method="get" role="search">
              <input type="hidden" name="page" value="admin-recherche">
              <svg class="icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="6"/><path d="M15 15l6 6"/></svg>
              <label for="header-search" style="position:absolute;left:-9999px">Rechercher</label>
              <input id="header-search" type="search" name="q" minlength="2" maxlength="100" placeholder="Rechercher un utilisateur, une mission, une offre…" value="<?= ($currentPage ?? '') === 'admin-recherche' ? e(input($_GET, 'q')) : '' ?>" />
            </form>
          </div>
          <div class="header-right">
<?php
// Notifications : les mêmes compteurs que les pastilles du menu ($aTraiter, calculé dans Controller::render)
$sourcesNotifs = [
    'admin-utilisateurs'  => ['compte à valider', 'comptes à valider', 'index.php?page=admin-utilisateurs&statut=en_attente'],
    'admin-reclamations'  => ['réclamation en attente', 'réclamations en attente', 'index.php?page=admin-reclamations&statut=en_attente'],
    'admin-entreprises'   => ['entreprise à vérifier', 'entreprises à vérifier', 'index.php?page=admin-entreprises&statut=en_attente'],
    'admin-verifications' => ['carte étudiante à vérifier', 'cartes étudiantes à vérifier', 'index.php?page=admin-verifications&statut=en_attente'],
    'admin-paiements'     => ['paiement bloqué', 'paiements bloqués', 'index.php?page=admin-paiements'],
    'admin-organismes'    => ['demande d\'organisme', 'demandes d\'organisme', 'index.php?page=admin-organismes'],
];
$notifs = [];
foreach ($sourcesNotifs as $cle => [$un, $plusieurs, $lien]) {
    $nb = (int) ($aTraiter[$cle] ?? 0);
    if ($nb > 0) {
        $notifs[] = ['nb' => $nb, 'libelle' => $nb > 1 ? $plusieurs : $un, 'href' => $lien];
    }
}
$totalNotifs = array_sum(array_column($notifs, 'nb'));
?>
            <div class="notif-box">
              <button type="button" class="header-icon-btn notif-toggle" aria-label="Notifications<?= $totalNotifs ? ' : ' . $totalNotifs . ' à traiter' : '' ?>" aria-haspopup="true" aria-expanded="false" aria-controls="notif-panel"><svg class="icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/></svg><?php if ($totalNotifs): ?><span class="dot"></span><?php endif; ?></button>
              <div class="notif-panel" id="notif-panel" hidden>
                <strong class="notif-titre">Notifications</strong>
<?php if (!$notifs): ?>
                <p class="notif-vide">Rien à traiter pour le moment.</p>
<?php else: ?>
                <ul>
<?php foreach ($notifs as $n): ?>
                  <li><a href="<?= e($n['href']) ?>"><span class="notif-nb"><?= (int) $n['nb'] ?></span><?= e($n['libelle']) ?></a></li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
              </div>
            </div>
<?php $notifsAdmin = isLoggedIn() ? \App\Models\Notification::nonLues((int) currentUser()['id']) : 0; ?>
            <!-- Messages et notifications du compte admin (mes-notifications, métier avancé) -->
            <a href="index.php?page=mes-notifications" class="header-icon-btn" aria-label="<?= $notifsAdmin ?> notification(s) non lue(s)" title="Mes notifications : <?= $notifsAdmin ?> non lue(s)"><svg class="icon" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg><?php if ($notifsAdmin > 0): ?><span class="dot"></span><?php endif; ?></a>
            <div class="profile-box">
<?php $admin = currentUser(); ?>
              <a href="index.php?page=profil" title="Mon profil" style="text-decoration:none"><?= avatar((int) ($admin['id'] ?? 0), $admin['prenom'] ?? 'A', $admin['nom'] ?? 'D') ?></a>
              <div class="info"><strong><?= e(trim(($admin['prenom'] ?? '') . ' ' . ($admin['nom'] ?? ''))) ?: 'Administrateur' ?></strong><a href="index.php?page=deconnexion">Se déconnecter</a></div>
            </div>
          </div>
        </div>
      </header>
      <!-- ========== header end ========== -->
