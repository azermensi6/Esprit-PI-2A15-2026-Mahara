<?php
$pageTitle = 'Mahara | Notifications';
$currentPage = 'notifications';
$notifications = $notifications ?? [];
$user = $user ?? currentUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once __DIR__ . '/includes/head.php'; ?></head>
<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>
<section class="page-header"><div class="container">
  <ol class="breadcrumb"><li><a href="index.php?page=accueil">Accueil</a></li><li>Notifications</li></ol>
  <h1>Centre de notifications</h1>
  <p>Vos mises à jour de compte et d’activité Mahara.</p>
</div></section>
<section class="section"><div class="container">
  <?php if (!empty($nonLues)): ?>
    <form method="post" action="index.php?page=notifications" style="margin-bottom:18px">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
      <button class="btn btn-outline" type="submit" name="tout_lire" value="1">Tout marquer comme lu</button>
    </form>
  <?php endif; ?>
  <div class="stack">
  <?php foreach ($notifications as $notification): ?>
    <?php
      $target = safeRedirectPage($notification['page_cible'] ?? null);
      $params = [];
      if (!empty($notification['id_cible'])) {
          if ($target === 'admin-reclamation-form') {
              $params = ['id' => (int) $notification['id_cible']];
          } elseif (in_array($target, ['candidatures-recues', 'mes-candidatures'], true)) {
              $params = ['id_candidature' => (int) $notification['id_cible']];
          } elseif ($target === 'admin-securite-detail') {
              $params = ['id' => (int) $notification['id_cible']];
          } elseif ($target === 'admin-commandes') {
              $params = ['id_candidature' => (int) $notification['id_cible']];
          } elseif ($target === 'messages-commande') {
              $params = ['id' => (int) $notification['id_cible']];
          }
      }
    ?>
    <article class="card" style="border-left:4px solid <?= empty($notification['date_lecture']) ? '#2f6fed' : '#d9e2ef' ?>">
      <div class="top"><h3><?= e($notification['titre']) ?></h3><span class="badge"><?= e($notification['categorie']) ?></span></div>
      <p><?= e($notification['message']) ?></p>
      <p class="text-muted"><?= e(dateFr($notification['date_creation'], true)) ?><?php if (!empty($notification['acteur'])): ?> · <?= e($notification['acteur']) ?><?php endif; ?></p>
      <div class="card-actions">
        <?php if (!empty($notification['page_cible'])): ?><a class="btn btn-primary btn-sm" href="index.php?<?= e(http_build_query(['page' => $target] + $params)) ?>">Voir le détail</a><?php endif; ?>
        <?php if (empty($notification['date_lecture'])): ?>
          <form method="post" action="index.php?page=notifications">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
            <input type="hidden" name="id_notification" value="<?= (int) $notification['id_notification'] ?>">
            <button class="btn btn-outline btn-sm" type="submit">Marquer comme lue</button>
          </form>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
  <?php if (!$notifications): ?><article class="card"><p>Aucune notification pour le moment.</p></article><?php endif; ?>
  </div>
  <?php if ($page > 1): ?><a class="btn btn-outline" href="index.php?page=notifications&amp;p=<?= $page - 1 ?>">Plus récentes</a><?php endif; ?>
  <?php if ($page * $limit < $total): ?><a class="btn btn-outline" href="index.php?page=notifications&amp;p=<?= $page + 1 ?>">Notifications précédentes</a><?php endif; ?>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body></html>
