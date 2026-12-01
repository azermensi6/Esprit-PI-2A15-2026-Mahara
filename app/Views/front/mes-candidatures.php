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
                                <?= number_format((float) $c['prix_propose'], 2) ?> TND
                            </td>

                            <td>
                                <?= date('d/m/Y', strtotime($c['date_candidature'])) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($labelsStatut[$c['statut']] ?? $c['statut']) ?>
                            </td>

                            <td>
                                <?php if ($c['statut_paiement']): ?>
                                    <?= htmlspecialchars($c['statut_paiement']) ?>
                                    (<?= number_format((float) $c['montant'], 2) ?> TND)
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
                                <?php else: ?>
                                    —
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