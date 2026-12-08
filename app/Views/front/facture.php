<?php
$pageTitle = 'Mahara | Facture';
$currentPage = 'mes-candidatures';
$facture = $facture ?? [];
$e = static fn($value): string => htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$paiementConfirme = (int)($facture['mode_test'] ?? 1) === 0
    && !empty($facture['date_confirmation_fournisseur'])
    && !empty($facture['id_prestataire'])
    && in_array($facture['paiement_statut'] ?? '', ['bloque', 'libere'], true);
$dateSource = $paiementConfirme ? $facture['date_confirmation_fournisseur'] : ($facture['date_paiement'] ?? null);
$date = $dateSource ? date('d/m/Y H:i', strtotime((string)$dateSource)) : '—';
$numero = $facture['numero_facture'] ?? ($paiementConfirme
    ? 'MAH-' . date('Y', strtotime((string)$dateSource)) . '-' . str_pad((string)$facture['id_paiement'], 8, '0', STR_PAD_LEFT)
    : (!empty($facture['mode_test']) ? 'TEST-' : 'ATTENTE-') . str_pad((string)$facture['id_paiement'], 6, '0', STR_PAD_LEFT));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
<style>
.invoice{max-width:850px;margin:30px auto;padding:40px;border:1px solid #d9e2ef;border-radius:14px;background:#fff}
.invoice-header,.invoice-section{display:flex;justify-content:space-between;gap:24px;flex-wrap:wrap;padding-bottom:22px;border-bottom:1px solid #d9e2ef}
.invoice h1,.invoice h2{color:#203b68}.invoice-section{padding:22px 0}.invoice table{width:100%;border-collapse:collapse;margin-top:18px}.invoice th,.invoice td{border:1px solid #d9e2ef;padding:12px;text-align:left}.invoice-total{margin-top:24px;padding:20px;background:#f0f5fb;border-radius:10px;display:flex;justify-content:space-between;font-size:20px;font-weight:800}.invoice-actions{display:flex;justify-content:center;gap:12px;flex-wrap:wrap;margin:24px auto}.invoice-notice{padding:12px;border-radius:8px;background:#e8f2ff;color:#173d69}
@media print{nav,footer,.invoice-actions,.page-header{display:none!important}body{background:#fff!important}.invoice{margin:0;max-width:100%;border:0}}
@media(max-width:600px){.invoice{padding:20px}.invoice-section{display:block}}
</style>
</head>
<body>
<?php require_once __DIR__ . '/includes/spinner.php'; require_once __DIR__ . '/includes/navbar.php'; ?>
<section class="section"><div class="container">
  <article class="invoice">
    <div class="invoice-header"><div><h1>MAHARA</h1><p>Marketplace de services étudiants · Ariana, Tunisie</p><p>Contact : contact@mahara.tn · +216 70 000 000</p></div>
      <div><h2><?= !empty($facture['mode_test']) ? 'RÉCAPITULATIF DE TEST' : ($paiementConfirme ? 'FACTURE PAYÉE' : 'PAIEMENT NON CONFIRMÉ') ?></h2>
        <p><strong><?= $paiementConfirme ? 'N° facture' : 'Référence' ?> :</strong> <?= $e($numero) ?></p>
        <p><strong>Date :</strong> <?= $e($date) ?></p>
      </div>
    </div>
    <div class="invoice-section"><div><h3>Client</h3><p><?= $e(trim(($facture['prenom_client'] ?? '') . ' ' . ($facture['nom_client'] ?? ''))) ?></p><?php if(!empty($facture['nom_entreprise'])): ?><p><?= $e($facture['nom_entreprise']) ?></p><?php endif; ?><p><?= $e($facture['email_client'] ?? '') ?></p></div>
      <div><h3>Étudiant freelance</h3><p><?= $e(trim(($facture['prenom_etudiant'] ?? '') . ' ' . ($facture['nom_etudiant'] ?? ''))) ?></p></div>
    </div>
    <h3>Détails de la prestation</h3>
    <table><thead><tr><th>Prestation</th><th>Prix étudiant</th><th>Commission Mahara (<?= $e(number_format((float)($facture['taux_commission'] ?? 0), 2, ',', ' ')) ?> %)</th><th>Total client</th></tr></thead>
      <tbody><tr><td><?= $e($facture['mission_titre'] ?? '') ?></td><td><?= $e(number_format((float)($facture['prix_etudiant'] ?? 0), 2, ',', ' ')) ?> TND</td><td><?= $e(number_format((float)($facture['montant_commission'] ?? 0), 2, ',', ' ')) ?> TND</td><td><?= $e(number_format((float)($facture['montant'] ?? 0), 2, ',', ' ')) ?> TND</td></tr></tbody>
    </table>
    <div class="invoice-section"><div><h3>Mode de paiement</h3><p><?= $e(ucfirst((string)($facture['mode_paiement'] ?? ''))) ?></p></div>
      <div><h3>Statut du paiement</h3><p><?= $e(ucfirst((string)($facture['paiement_statut'] ?? ''))) ?></p><p>Référence de transaction : <?= $e($facture['reference_transaction'] ?? '') ?></p></div>
    </div>
    <?php if (!empty($facture['mode_test'])): ?><p class="invoice-notice" role="status">Intention de paiement de test : aucun paiement encaissé et aucun fonds réservé. Ce document n’est pas une facture payée.</p>
    <?php elseif (!$paiementConfirme): ?><p class="invoice-notice" role="status">Le fournisseur n’a pas confirmé ce paiement. Aucune facture payée n’est disponible.</p><?php endif; ?>
    <div class="invoice-total"><span><?= $paiementConfirme ? 'Total payé' : 'Montant demandé' ?></span><span><?= $e(number_format((float)($facture['montant'] ?? 0), 2, ',', ' ')) ?> TND</span></div>
    <p style="text-align:center;margin-top:28px"><?= $paiementConfirme ? 'Facture générée après confirmation du fournisseur.' : 'Récapitulatif interne Mahara — ne vaut pas preuve de paiement.' ?></p>
  </article>
  <div class="invoice-actions">
    <?php if ($paiementConfirme): ?><a class="btn btn-primary" href="index.php?page=facture-pdf&amp;id=<?= (int)$facture['id_paiement'] ?>">Télécharger la facture PDF</a><?php endif; ?>
    <button type="button" class="btn btn-outline" data-print><?= !empty($facture['mode_test']) ? 'Imprimer le récapitulatif' : 'Imprimer' ?></button>
    <a href="index.php?page=mes-candidatures" class="btn btn-outline">Retour</a>
  </div>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; require_once __DIR__ . '/includes/scripts.php'; ?>
</body></html>
