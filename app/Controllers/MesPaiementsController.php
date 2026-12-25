<?php

namespace App\Controllers;

use App\Models\Paiement;
use App\Models\Remboursement;

/**
 * Front office · P4 : « Mes paiements » du client.
 * Liste de ses paiements (référence, facture, statut) et demande de remboursement tant que l'argent est bloqué chez Mahara.
 */
class MesPaiementsController extends Controller
{
    public function index(): void
    {
        $this->requireFrontRole(['client'], 'mes-paiements');
        $user = currentUser();

        $erreur = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['demander_remboursement'])) {
            $this->verifierCsrf();
            $idPaiement = (int) filter_input(INPUT_POST, 'id_paiement', FILTER_VALIDATE_INT);
            $erreur = Remboursement::demander(
                $idPaiement,
                (int) $user['id'],
                input($_POST, 'motif'),
                input($_POST, 'explication')
            );
            if ($erreur === null) {
                setFlash('success', 'Demande de remboursement envoyée : un administrateur va l\'examiner. Vous serez notifié de sa décision.');
                $this->redirect('mes-paiements');
            }
        }

        $this->renderFront('mes-paiements', [
            'paiements'      => Paiement::pourClient((int) $user['id']),
            'remboursements' => Remboursement::pourClient((int) $user['id']),
            'disponible'     => Remboursement::disponible(),
            'motifs'         => Remboursement::MOTIFS,
            'erreur'         => $erreur,
            'old'            => $erreur !== null ? ['id_paiement' => (int) input($_POST, 'id_paiement'), 'motif' => input($_POST, 'motif'), 'explication' => input($_POST, 'explication')] : [],
            'flash'          => takeFlash(),
        ]);
    }
}
