<?php
$pageTitle = 'Mahara | Candidatures reçues';
$currentPage = 'candidatures-recues';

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
            <li>Candidatures reçues</li>
        </ol>

        <h1>Candidatures reçues</h1>
        <p>Consulte les propositions des étudiants et gère les candidatures.</p>
    </div>
</section>

<section class="section">
    <div class="container">

        <?php if ($message): ?>
            <div class="alert alert-info">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div class="stack">

            <?php if (empty($candidatures)): ?>

                <div class="card">
                    <p>Aucune candidature reçue pour le moment.</p>
                </div>

            <?php else: ?>

                <?php foreach ($candidatures as $c): ?>

                    <article class="card candidate-card">

                        <span class="avatar">
                            <?= e(mb_strtoupper(
                                mb_substr($c['prenom_etudiant'], 0, 1) .
                                mb_substr($c['nom_etudiant'], 0, 1)
                            )) ?>
                        </span>

                        <div class="candidate-body">

                            <div class="top">
                                <h3>
                                    <?= htmlspecialchars(
                                        $c['prenom_etudiant'] . ' ' . $c['nom_etudiant'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </h3>

<?php $profil = $profils[$c['id_etudiant']] ?? null; ?>
<?php if ($profil && $profil['verifie']): ?>
                                <span class="verified-tag" title="Carte étudiante vérifiée">✓ Étudiant vérifié</span>
<?php endif; ?>
<?php if ($profil): ?>
                                <span class="badge badge-outline" title="Niveau Mahara (<?= (int) $profil['points'] ?> points)"><?= e($profil['niveau']) ?> · <?= (int) $profil['points'] ?> pts</span>
<?php endif; ?>
                                <span class="badge">
                                    <?= htmlspecialchars(
                                        $labelsStatut[$c['statut']] ?? $c['statut'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </span>
                            </div>

                            <p class="text-muted">
                                <?= nl2br(htmlspecialchars(
                                    $c['message'] ?? 'Aucun message',
                                    ENT_QUOTES,
                                    'UTF-8'
                                )) ?>
                            </p>

                            <div class="meta">

                                <span>
                                    Mission :
                                    <strong>
                                        <?= htmlspecialchars(
                                            $c['mission'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </strong>
                                </span>

                                <span>
                                    Prix proposé :
                                    <strong>
                                        <?= number_format(
                                            (float) $c['prix_propose'],
                                            2,
                                            ',',
                                            ' '
                                        ) ?> TND
                                    </strong>
                                </span>

                                <span>
                                    <?= date(
                                        'd/m/Y',
                                        strtotime($c['date_candidature'])
                                    ) ?>
                                </span>

                            </div>
                        </div>

                        <?php if ($c['statut'] === 'en_attente'): ?>

                            <div class="card-actions">

                                <form method="post"
                                      action="index.php?page=candidatures-recues">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">

                                    <input type="hidden"
                                           name="id_candidature"
                                           value="<?= (int) $c['id_candidature'] ?>">

                                    <input type="hidden"
                                           name="statut"
                                           value="acceptee">

                                    <button type="submit"
                                            name="changer_statut"
                                            class="btn btn-primary btn-sm">
                                        Accepter
                                    </button>
                                </form>

                                <form method="post"
                                      action="index.php?page=candidatures-recues">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">

                                    <input type="hidden"
                                           name="id_candidature"
                                           value="<?= (int) $c['id_candidature'] ?>">

                                    <input type="hidden"
                                           name="statut"
                                           value="refusee">

                                    <button type="submit"
                                            name="changer_statut"
                                            class="btn btn-outline btn-sm">
                                        Refuser
                                    </button>
                                </form>

                            </div>

                        <?php elseif ($c['statut'] === 'acceptee'): ?>

                            <div class="card-actions">

                                <a href="index.php?page=payer&id_candidature=<?= (int) $c['id_candidature'] ?>"
                                   class="btn btn-primary btn-sm">
                                    Payer
                                </a>

                            </div>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>

</body>
</html>
