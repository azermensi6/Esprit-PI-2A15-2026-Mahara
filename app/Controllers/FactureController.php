<?php

namespace App\Controllers;

use App\Models\Paiement;
use App\Models\Facture;
use App\Services\InvoicePdf;

class FactureController extends Controller
{
    public function index(): void
    {
        $this->requireLogin('mes-candidatures');

        $user = currentUser();

        $idPaiement = filter_input(
            INPUT_GET,
            'id',
            FILTER_VALIDATE_INT
        );

        if (!$idPaiement) {
            http_response_code(400);
            exit('Identifiant de facture invalide.');
        }

        $facture = Paiement::findInvoiceForUser(
            (int) $idPaiement,
            (int) $user['id']
        );

        if (!$facture) {
            http_response_code(404);
            exit('Facture introuvable ou accès non autorisé.');
        }

        if ((int)($facture['mode_test'] ?? 1) === 0) {
            $snapshot = Facture::pourClient((int)$user['id'], (int)$idPaiement);
            if (!$snapshot) { http_response_code(409); exit('Le fournisseur n’a pas confirmé le paiement. Aucune facture payée n’est disponible.'); }
            $facture = $this->mergeSnapshot($facture, $snapshot);
        }

        $this->renderFront('facture', [
            'facture' => $facture
        ]);
    }

    public function pdf(): void
    {
        $this->requireLogin('mes-commandes');
        $user = currentUser();
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $payment = $id ? Paiement::findInvoiceForUser((int)$id,(int)$user['id']) : null;
        if (!$payment) { http_response_code(404); exit('Facture introuvable.'); }
        if ((int)$payment['mode_test'] !== 0) { http_response_code(409); exit('Une intention de test ne possède pas de facture PDF.'); }
        $invoice = Facture::pourClient((int)$user['id'],(int)$id);
        $this->sendPdf($invoice ? $this->mergeSnapshot($payment,$invoice) : null);
    }

    public function adminPdf(): void
    {
        $this->requireAdmin();
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $invoice = $id ? Facture::pourAdmin((int)$id) : null;
        $this->sendPdf($invoice ? $this->mergeSnapshot([], $invoice) : null);
    }

    public function liste(): void
    {
        $this->requireFrontRole(['client'],'mes-factures');
        $factures = Facture::pourClient((int)$_SESSION['user_id']);
        $this->renderFront('mes-factures',['factures'=>$factures]);
    }

    private function mergeSnapshot(array $payment, array $snapshot): array
    {
        return array_replace($payment, $snapshot, [
            'montant'=>$snapshot['montant_final'], 'mission_titre'=>$snapshot['prestation'],
            'date_confirmation_fournisseur'=>$snapshot['date_paiement'], 'mode_test'=>0,
            'id_prestataire'=>$snapshot['id_prestataire'], 'paiement_statut'=>$snapshot['statut_paiement'],
        ]);
    }

    private function sendPdf(?array $invoice): never
    {
        if (!$invoice) { http_response_code(404); exit('Facture introuvable.'); }
        $confirmed = (int)($invoice['mode_test'] ?? 1) === 0
            && !empty($invoice['date_confirmation_fournisseur'])
            && !empty($invoice['id_prestataire'])
            && in_array($invoice['paiement_statut'] ?? $invoice['statut_paiement'] ?? '', ['bloque','libere'], true);
        if (!$confirmed) { http_response_code(409); exit('Aucune facture PDF payée n’est disponible pour cette transaction.'); }
        try {
            $pdf = InvoicePdf::render($invoice);
        } catch (\RuntimeException $e) {
            http_response_code(503);
            exit('Le générateur PDF n’est pas installé. Installez les dépendances Composer puis réessayez.');
        }
        $year = date('Y',strtotime((string)$invoice['date_confirmation_fournisseur']));
        $number = $invoice['numero_facture'] ?? ('MAH-' . $year . '-' . str_pad((string)$invoice['id_paiement'],8,'0',STR_PAD_LEFT));
        header('Content-Type: application/pdf');
        header('Content-Length: ' . strlen($pdf));
        header('Content-Disposition: attachment; filename="' . $number . '.pdf"');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        echo $pdf;
        exit;
    }
}
