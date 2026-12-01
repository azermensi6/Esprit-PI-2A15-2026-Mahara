<?php

namespace App\Controllers;

use App\Models\Paiement;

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

        $this->renderFront('facture', [
            'facture' => $facture
        ]);
    }
}
