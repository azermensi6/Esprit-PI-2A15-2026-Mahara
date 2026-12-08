<?php
$pageTitle = 'Mahara | ' . ($service['titre'] ?? 'Service');
$currentPage = 'services';
$e = fn($value) => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
$isOwner = $role === 'etudiant' && (int)currentUser()['id'] === (int)$service['id_etudiant'];
?>
<!DOCTYPE html><html lang="fr"><head><?php require_once __DIR__ . '/includes/head.php'; ?></head><body>
<?php require_once __DIR__ . '/includes/spinner.php'; require_once __DIR__ . '/includes/navbar.php'; ?>
<section class="page-header"><div class="container"><ol class="breadcrumb"><li><a href="index.php?page=services">Services étudiants</a></li><li><?= $e($service['categorie']) ?></li></ol><h1><?= $e($service['titre']) ?></h1><p>Service proposé par <?= $e($service['prenom'] . ' ' . $service['nom_etudiant']) ?></p></div></section>
<section class="section"><div class="container detail-grid">
<main class="card"><span class="badge"><?= $e($service['categorie']) ?></span><p>Étudiant : <?= $e($service['niveau_etude'] ?: 'formation non renseignée') ?> · disponibilité <?= $e($service['disponibilite'] ?: 'non renseignée') ?><?php if((int)$service['nb_notes']>0): ?> · <?= number_format((float)$service['note_moyenne'],1,',',' ') ?>/5 (<?= (int)$service['nb_notes'] ?>)<?php else: ?> · aucune évaluation publiée<?php endif; ?></p><p><?= nl2br($e($service['description'])) ?></p>
<h2>Compétences</h2><p><?php if ($service['competences']): foreach ($service['competences'] as $skill): ?><span class="badge badge-outline"><?= $e($skill['nom']) ?></span> <?php endforeach; else: ?>Non renseignées<?php endif; ?></p>
<h2>Portfolio public</h2><?php if ($service['portfolio']): ?><ul><?php foreach ($service['portfolio'] as $work): ?><li><strong><?= $e($work['titre']) ?></strong> · <?= $e($work['competence']) ?><?php if ($work['description']): ?><br><?= $e(mb_substr($work['description'], 0, 240)) ?><?php endif; ?><?php if (filter_var($work['lien'] ?? '', FILTER_VALIDATE_URL) && in_array(parse_url($work['lien'], PHP_URL_SCHEME), ['http','https'], true)): ?> · <a href="<?= $e($work['lien']) ?>" rel="noopener noreferrer" target="_blank">Voir le projet</a><?php endif; ?></li><?php endforeach; ?></ul><?php else: ?><p>Aucune réalisation publique pour le moment.</p><?php endif; ?></main>
<aside class="card"><h2>Prix et délai</h2><p>Prix étudiant : <strong><?= number_format((float)$service['prix'], 2, ',', ' ') ?> TND</strong></p><p>Commission Mahara (<?= number_format((float)$service['taux_commission'], 2, ',', ' ') ?> %) : <?= number_format((float)$service['commission'], 2, ',', ' ') ?> TND</p><p>Prix client : <strong><?= number_format((float)$service['prix_final'], 2, ',', ' ') ?> TND</strong></p><p>Délai indicatif : <?= (int)$service['delai_jours'] ?> jours</p>
<?php if ($flash): ?><div class="alert alert-<?= $e($flash['type']) ?>"><?= $e($flash['message']) ?></div><?php endif; ?>
<?php if ($role === 'client' && $emailVerified && (int)currentUser()['id'] !== (int)$service['id_etudiant']): ?><form method="post" action="index.php?page=service-detail&amp;id=<?= (int)$service['id_service'] ?>"><input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>"><input type="hidden" name="service_order_key" value="<?= $e($serviceOrderKey) ?>"><button class="btn btn-primary" data-confirm="Créer la commande puis poursuivre la vérification sécurisée ?">Commander ce service</button></form>
<?php elseif ($role === 'client' && !$emailVerified): ?><p>Vérifiez votre adresse email avant de commander.</p><a class="btn btn-outline" href="index.php?page=profil">Vérifier mon email</a>
<?php elseif ($isOwner): ?><a class="btn btn-outline" href="index.php?page=service-form&amp;id=<?= (int)$service['id_service'] ?>">Modifier mon offre</a>
<?php elseif ($role === ''): ?><a class="btn btn-primary" href="index.php?<?= $e(http_build_query(['page'=>'connexion','redirect'=>'service-detail','id'=>(int)$service['id_service']])) ?>">Connectez-vous pour commander</a>
<?php endif; ?></aside></div></section>
<?php require_once __DIR__ . '/includes/footer.php'; require_once __DIR__ . '/includes/scripts.php'; ?></body></html>
