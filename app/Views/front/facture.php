<?php
$pageTitle = 'Mahara | Facture';
$currentPage = 'mes-candidatures';

$facture = $facture ?? [];

$e = fn($value) => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$date = !empty($facture['date_paiement'])
    ? date('d/m/Y H:i', strtotime($facture['date_paiement']))
    : '—';

$numero = 'MAH-' . str_pad(
    (string) $facture['id_paiement'],
    6,
    '0',
    STR_PAD_LEFT
);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>

<style>
.invoice {
    max-width: 850px;
    margin: 30px auto;
    padding: 40px;
    border: 1px solid #d9e2ef;
    border-radius: 14px;
    background: white;
}
.invoice-header {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
    padding-bottom: 25px;
    border-bottom: 2px solid #203b68;
}
.invoice h1 { color: #203b68; }
.invoice-section {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
    margin: 30px 0;
}
.invoice-total {
    margin-top: 25px;
    padding: 20px;
    background: #f0f5fb;
    border-radius: 10px;
    display: flex;
    justify-content: space-between;
    font-size: 22px;
    font-weight: 800;
}
.invoice-actions {
    display: flex;
    justify-content: center;
    gap: 12px;
    margin: 25px auto;
}
@media print {
    nav, header, footer, .invoice-actions, .page-header {
        display: none !important;
    }
    body { background: white !important; }
    .invoice {
        margin: 0;
        max-width: 100%;
        border: 0;
        box-shadow: none;
    }
}
@media(max-width:600px) {
    .invoice { padding: 20px; }
    .invoice-section { grid-template-columns: 1fr; }
}
</style>
</head>

<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<section class="section">
    <div class="container">

        <div class="invoice">

            <div class="invoice-header">
                <div>
                    <h1>MAHARA</h1>
                    <p>Plateforme de missions freelance</p>
                </div>

                <div>
                    <h2>FACTURE</h2>
                    <p><strong>N° :</strong> <?= $e($numero) ?></p>
                    <p><strong>Date :</strong> <?= $e($date) ?></p>
                </div>
            </div>

            <div class="invoice-section">
                <div>
                    <h3>Client</h3>
                    <p>
                        <?= $e(
                            ($facture['prenom_client'] ?? '') . ' ' .
                            ($facture['nom_client'] ?? '')
                        ) ?>
                    </p>
                </div>

                <div>
                    <h3>Étudiant freelance</h3>
                    <p>
                        <?= $e(
                            ($facture['prenom_etudiant'] ?? '') . ' ' .
                            ($facture['nom_etudiant'] ?? '')
                        ) ?>
                    </p>
                </div>
            </div>

            <h3>Détails de la prestation</h3>

            <table class="data-table" style="width:100%;margin-top:15px">
                <thead>
                    <tr>
                        <th>Désignation</th>
                        <th>Montant</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?= $e($facture['mission_titre']) ?></td>
                        <td>
                            <?= number_format(
                                (float) $facture['montant'],
                                2,
                                ',',
                                ' '
                            ) ?> TND
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="invoice-section">
                <div>
                    <h3>Mode de paiement</h3>
                    <p><?= $e(ucfirst($facture['mode_paiement'])) ?></p>
                </div>

                <div>
                    <h3>Statut du paiement</h3>
                    <p><?= $e(ucfirst($facture['paiement_statut'])) ?></p>
                </div>
            </div>

            <div class="invoice-total">
                <span>Total payé</span>
                <span>
                    <?= number_format(
                        (float) $facture['montant'],
                        2,
                        ',',
                        ' '
                    ) ?> TND
                </span>
            </div>

            <p style="text-align:center;margin-top:30px">
                Merci d'avoir utilisé Mahara !
            </p>

            <p class="text-muted" style="text-align:center;font-size:13px">
                Facture générée automatiquement par la plateforme Mahara.
                Paiement enregistré : <?= $e($date) ?>.
            </p>

        </div>

        <div class="invoice-actions">
            <button type="button" class="btn btn-primary"
                    onclick="window.print()">
                Télécharger / Imprimer en PDF
            </button>

            <a href="index.php?page=mes-candidatures"
               class="btn btn-outline">
                Retour
            </a>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
