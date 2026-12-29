<?php
$pageTitle = 'Mahara | Facture';
$currentPage = 'mes-paiements';

$facture = $facture ?? [];
$historique = $historique ?? [];   // P4 · séquestre : bloqué -> libéré / remboursé
$flash = $flash ?? null;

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

// P4 · montants figés au moment du paiement (si la base est à jour), sinon calculés comme avant
$prixEtudiant = ($facture['prix_etudiant'] ?? null) ?: ($facture['prix_propose'] ?? $facture['montant']);
$netEtudiant  = ($facture['montant_net_etudiant'] ?? null) ?: ((float) ($facture['prix_propose'] ?? 0) - (float) ($facture['commission'] ?? 0));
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

<?php if ($flash): ?>
        <div class="alert alert-info" role="status" style="max-width:850px;margin:0 auto"><?= $e($flash['message']) ?></div>
<?php endif; ?>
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
<?php if (!empty($facture['reference_transaction'])): ?>
                    <p><strong>Référence :</strong> <?= $e($facture['reference_transaction']) ?></p>
<?php endif; ?>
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
                        <td><?= number_format((float) $prixEtudiant, 2, ',', ' ') ?> TND</td>
                    </tr>
<?php if ((float) ($facture['frais_urgence'] ?? 0) > 0): ?>
                    <tr>
                        <td>Frais d'urgence (mission prioritaire)</td>
                        <td><?= number_format((float) $facture['frais_urgence'], 2, ',', ' ') ?> TND</td>
                    </tr>
<?php endif; ?>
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

<?php if ((float) ($facture['commission'] ?? 0) > 0): ?>
            <p class="text-muted" style="margin-top:14px;font-size:14px">
                Répartition : l'étudiant reçoit <?= number_format((float) $netEtudiant, 2, ',', ' ') ?> TND ;
                commission Mahara <?= $e(rtrim(rtrim(number_format((float) $facture['taux_commission'], 2, ',', ''), '0'), ',')) ?> % (<?= number_format((float) $facture['commission'], 2, ',', ' ') ?> TND) prélevée sur sa part<?= (float) $facture['frais_urgence'] > 0 ? ', frais d\'urgence conservés par Mahara' : '' ?>.
<?php if (!empty($facture['confirme_biometrie'])): ?>
                <br>👆 Paiement confirmé par Face ID / empreinte.
<?php endif; ?>
            </p>
<?php endif; ?>
<?php if ($historique !== []): ?>
            <!-- P4 · séquestre : suivi de l'argent (bloqué chez Mahara -> libéré à l'étudiant / remboursé au client) -->
            <h3 style="margin-top:28px">Suivi du paiement (séquestre)</h3>
            <ol class="p4-timeline" style="margin-top:10px;padding-left:20px;font-size:14px">
<?php foreach ($historique as $h): ?>
                <li><strong><?= $e(App\Models\Historique::transition($h)) ?></strong>
                    · <?= $e(date('d/m/Y H:i', strtotime($h['date_action']))) ?>
                    · <?= $e(App\Models\Historique::acteur($h)) ?>
<?php if (!empty($h['raison'])): ?>
                    <br><span class="text-muted"><?= $e($h['raison']) ?></span>
<?php endif; ?>
                </li>
<?php endforeach; ?>
            </ol>
<?php endif; ?>

            <p style="text-align:center;margin-top:30px">
                Merci d'avoir utilisé Mahara !
            </p>

            <p class="text-muted" style="text-align:center;font-size:13px">
                Facture générée automatiquement par la plateforme Mahara.
                Paiement enregistré : <?= $e($date) ?>.
            </p>

        </div>

        <div class="invoice-actions">
            <!-- P4 · vrai fichier PDF généré par le serveur (App\Services\FacturePdf) -->
            <a href="index.php?page=facture-pdf&amp;id=<?= (int) $facture['id_paiement'] ?>" class="btn btn-primary">
                ⬇ Télécharger la facture PDF
            </a>
            <button type="button" class="btn btn-outline"
                    data-print>
                Imprimer
            </button>

            <a href="index.php?page=mes-paiements"
               class="btn btn-outline">
                Mes paiements
            </a>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
