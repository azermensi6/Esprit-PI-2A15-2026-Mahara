<?php

namespace App\Controllers;

use App\Models\Historique;
use App\Models\Paiement;
use App\Services\FacturePdf;

/**
 * P4 · Facture d'un paiement : page HTML (imprimable) et fichier PDF téléchargeable.
 * Accès : le client propriétaire de la mission, ou un administrateur.
 */
class FactureController extends Controller
{
    public function index(): void
    {
        $facture = $this->factureDemandee('facture');

        $this->renderFront('facture', [
            'facture'    => $facture,
            'historique' => Historique::pourPaiement((int) $facture['id_paiement']),   // bloqué -> libéré / remboursé
            'flash'      => takeFlash(),
        ]);
    }

    /** Téléchargement de la facture au format PDF (index.php?page=facture-pdf&id=12) */
    public function pdf(): void
    {
        $facture = $this->factureDemandee('facture-pdf');
        $nom = 'facture-MAH-' . str_pad((string) $facture['id_paiement'], 6, '0', STR_PAD_LEFT) . '.pdf';
        $pdf = FacturePdf::generer($facture);

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $nom . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, no-store');
        echo $pdf;
        exit;
    }

    /** Facture de l'URL (?id=) si l'utilisateur connecté y a droit ; sinon arrêt 400 / 404 */
    private function factureDemandee(string $page): array
    {
        $idPaiement = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $this->requireLogin($page, $idPaiement ? ['id' => (int) $idPaiement] : []);
        $user = currentUser();

        if (!$idPaiement) {
            http_response_code(400);
            exit('Identifiant de facture invalide.');
        }

        $facture = Paiement::findInvoiceForUser((int) $idPaiement, $user['role'] === 'admin' ? null : (int) $user['id']);

        if (!$facture) {
            http_response_code(404);
            exit('Facture introuvable ou accès non autorisé.');
        }
        return $facture;
    }
}
