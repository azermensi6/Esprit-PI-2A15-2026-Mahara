<?php
$pageTitle = 'Mahara | Mes candidatures';
$currentPage = 'mes-candidatures';

$candidatures = $candidatures ?? [];
$message = $message ?? null;

$labelsStatut = [
    'en_attente' => 'En attente',
    'acceptee' => 'Acceptée',
    'refusee' => 'Refusée',
    'livree' => 'Livrée'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<section class="page-header">
    <div class="container">
        <ol class="breadcrumb">
            <li><a href="index.php?page=accueil">Accueil</a></li>
            <li>Mes candidatures</li>
        </ol>
        <h1>Mes candidatures</h1>
        <p>Suis l'état de tes candidatures et de tes paiements.</p>
    </div>
</section>

<section class="section">
    <div class="container">

        <?php if ($message): ?>
            <div class="alert alert-info">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="card table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mission</th>
                        <th>Client</th>
                        <th>Prix proposé</th>
                        <th>Date</th>
                        <th>Candidature</th>
                        <th>Paiement</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>

                <?php if (empty($candidatures)): ?>
                    <tr>
                        <td colspan="7">Tu n'as envoyé aucune candidature.</td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($candidatures as $c): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($c['mission']) ?></strong>
                            </td>

                            <td>
                                <?= htmlspecialchars($c['prenom_client'] . ' ' . $c['nom_client']) ?>
                            </td>

                            <td>
                                <?= ($c['type_mission'] ?? '') === 'citoyenne' ? '🏛️ Bénévole (+' . (int) $c['points'] . ' pts)' : prix($c['prix_propose'], 2) ?>
                            </td>

                            <td>
                                <?= date('d/m/Y', strtotime($c['date_candidature'])) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($labelsStatut[$c['statut']] ?? $c['statut']) ?>
                            </td>

                            <td>
                                <?php if ($c['statut_paiement']): ?>
                                    <?= e(['bloque' => 'Bloqué chez Mahara', 'libere' => 'Versé ✓', 'rembourse' => 'Remboursé'][$c['statut_paiement']] ?? $c['statut_paiement']) ?>
                                    <br><small class="text-muted">Tu reçois <?= prix((float) $c['prix_propose'] - (float) $c['commission'], 2) ?> (commission Mahara : <?= e(number_format((float) $c['commission'], 2, ',', ' ')) ?> TND)</small>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($c['statut'] === 'en_attente'): ?>
                                    <form method="post"
                                          action="index.php?page=mes-candidatures">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                                        <input type="hidden"
                                               name="id_candidature"
                                               value="<?= (int) $c['id_candidature'] ?>">
                                        <button type="submit"
                                                name="retirer"
                                                data-confirm="Retirer cette candidature ?"
                                                class="btn btn-outline btn-sm">
                                            Retirer
                                        </button>
                                    </form>
                                <?php elseif ($c['statut'] === 'acceptee' && $c['statut_paiement'] === 'bloque'): ?>
                                    <form method="post" action="index.php?page=mes-candidatures">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="id_candidature" value="<?= (int) $c['id_candidature'] ?>">
                                        <button type="submit" name="livrer" data-confirm="Déclarer la mission livrée ? Le client devra confirmer pour libérer ton paiement." class="btn btn-primary btn-sm">J'ai livré</button>
                                    </form>
                                <?php elseif ($c['statut'] === 'acceptee' && !$c['statut_paiement'] && ($c['type_mission'] ?? '') !== 'citoyenne'): ?>
                                    <small class="text-muted">En attente du paiement du client</small>
                                <?php elseif ($c['statut'] === 'livree' && $c['statut_paiement'] === 'bloque'): ?>
                                    <small class="text-muted">En attente de la confirmation du client</small>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                                <?php if (in_array($c['statut'], ['acceptee', 'livree'], true) && !empty($c['latitude'])): ?>
                                    <a href="index.php?page=mission-lieu&amp;id_mission=<?= (int) $c['id_mission'] ?>" class="btn btn-outline btn-sm" style="margin-top:6px" title="Lieu exact et itinéraire">📍 Lieu</a>
                                <?php endif; ?>
                                <?php if ($c['statut'] !== 'refusee'): ?>
                                    <a href="index.php?page=conversation&amp;id=<?= (int) $c['id_candidature'] ?>" class="btn btn-outline btn-sm" style="margin-top:6px">💬<?= (int) $c['messages_non_lus'] > 0 ? ' ' . (int) $c['messages_non_lus'] : '' ?></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>
            </table>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>