<?php
namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

final class InvoicePdf
{
    public static function render(array $invoice): string
    {
        $status=$invoice['paiement_statut']??$invoice['statut_paiement']??'';
        if ((int)($invoice['mode_test']??1)!==0 || empty($invoice['id_prestataire'])
            || empty($invoice['date_confirmation_fournisseur'])
            || !in_array($status,['bloque','libere'],true)) {
            throw new \InvalidArgumentException('Aucune facture payée ne peut être générée sans confirmation réelle du fournisseur.');
        }
        if (!class_exists(Dompdf::class)) {
            throw new \RuntimeException('Dompdf is not installed. Run composer install.');
        }
        $e = static fn(mixed $value): string => htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $invoiceNumber = 'MAH-' . date('Y', strtotime((string)$invoice['date_paiement'])) . '-' . str_pad((string)$invoice['id_paiement'], 8, '0', STR_PAD_LEFT);
        $date = date('d/m/Y H:i', strtotime((string)$invoice['date_paiement']));
        $company = !empty($invoice['nom_entreprise']) ? '<br>'.$e($invoice['nom_entreprise']) : '';
        $html = '<!doctype html><html lang="fr"><meta charset="utf-8"><style>
            @page{margin:32px}body{font:12px "DejaVu Sans",sans-serif;color:#223047}h1{color:#203b68;margin-bottom:4px}h2{color:#203b68}table{width:100%;border-collapse:collapse;margin-top:24px}th,td{border:1px solid #d7dfeb;padding:10px;text-align:left}th{background:#f0f5fb}.total{font-size:16px;font-weight:bold;text-align:right;margin-top:22px}.muted{color:#65758b}.grid{width:100%;margin-top:28px}.grid td{width:50%;vertical-align:top}.foot{margin-top:42px;border-top:1px solid #d7dfeb;padding-top:12px}
            </style><h1>MAHARA</h1><p class="muted">Marketplace de services étudiants · Ariana, Tunisie · contact@mahara.tn · +216 70 000 000</p><hr><h2>FACTURE</h2><p><b>Numéro :</b> '.$e($invoice['numero_facture']??$invoiceNumber).'<br><b>Date de paiement :</b> '.$e($date).'<br><b>Référence de transaction :</b> '.$e($invoice['reference_transaction']).'<br><b>Statut :</b> Confirmé par le fournisseur</p>
            <table class="grid"><tr><td><b>Client</b><br>'.$e(trim(($invoice['prenom_client']??'').' '.($invoice['nom_client']??''))).$company.'<br>'.$e($invoice['email_client']??'').'</td><td><b>Étudiant freelance</b><br>'.$e(trim(($invoice['prenom_etudiant']??'').' '.($invoice['nom_etudiant']??''))).'</td></tr></table>
            <table><thead><tr><th>Prestation</th><th>Prix étudiant</th><th>Commission Mahara ('.$e(number_format((float)$invoice['taux_commission'],2,',',' ')).' %)</th><th>Total client</th></tr></thead><tbody><tr><td>'.$e($invoice['mission_titre']).'</td><td>'.$e(number_format((float)$invoice['prix_etudiant'],2,',',' ')).' TND</td><td>'.$e(number_format((float)$invoice['montant_commission'],2,',',' ')).' TND</td><td>'.$e(number_format((float)$invoice['montant'],2,',',' ')).' TND</td></tr></tbody></table>
            <p class="total">Total payé : '.$e(number_format((float)$invoice['montant'],2,',',' ')).' TND</p><p class="foot muted">Document généré par Mahara après confirmation du paiement par le fournisseur.</p></html>';
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return $dompdf->output();
    }
}
