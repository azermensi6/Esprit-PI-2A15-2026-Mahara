<?php

namespace App\Controllers;

use App\Models\Remboursement;

/**
 * Back office · P4 : demandes de remboursement des clients.
 * L'administrateur accepte ou refuse avec une réponse motivée (envoyée au client et à l'étudiant).
 * Jointure : remboursement -> paiement -> candidature -> mission.
 */
class AdminRemboursementsController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $this->page  = 'admin-remboursements';
        $this->title = 'Remboursements | Mahara Admin';

        $statut = input($_GET, 'statut');
        $statut = isset(Remboursement::STATUTS[$statut]) ? $statut : '';

        $erreur = null;
        $idEnErreur = 0;
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['decision'])) {
            $this->verifierCsrf();
            $idEnErreur = (int) filter_input(INPUT_POST, 'id_remboursement', FILTER_VALIDATE_INT);
            $decision   = input($_POST, 'decision');
            $erreur = Remboursement::traiter($idEnErreur, (int) $_SESSION['user_id'], $decision, input($_POST, 'reponse_admin'));
            if ($erreur === null) {
                setFlash('success', $decision === 'accepte'
                    ? 'Remboursement accepté : le paiement est marqué « Remboursé » et la mission annulée.'
                    : 'Demande refusée : le client et l\'étudiant ont été prévenus.');
                $this->redirect('admin-remboursements', $statut !== '' ? ['statut' => $statut] : []);
            }
        }

        $demandes = Remboursement::adminListe($statut);

        $this->render('remboursements', [
            'demandes'     => $demandes ?? [],
            'tableAbsente' => $demandes === null && !Remboursement::disponible(),
            'tableAncienne'=> $demandes === null && Remboursement::disponible(),   // table d'une autre version : colonnes manquantes
            'compteurs'    => Remboursement::compteurs(),
            'statuts'      => Remboursement::STATUTS,
            'motifs'       => Remboursement::LIBELLES_MOTIFS,
            'statut'       => $statut,
            'erreur'       => $erreur,
            'idEnErreur'   => $erreur !== null ? $idEnErreur : 0,
            'reponseSaisie'=> $erreur !== null ? input($_POST, 'reponse_admin') : '',
            'flash'        => takeFlash(),
        ]);
    }
}
