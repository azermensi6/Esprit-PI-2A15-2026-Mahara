<?php

namespace App\Controllers;

use App\Models\Paiement;
use PDOException;

/**
 * Back office · P4 : liste des paiements.
 * Jointure du module : paiement.id_candidature -> candidature (-> mission, étudiant, client).
 */
class AdminPaiementsController extends Controller
{
    protected string $page = 'admin-paiements';
    protected string $title = 'Paiements | Mahara Admin';

    public function index(): void
    {
        // Vérifier les droits d'accès (AuthController::requireRole('admin'))
        $this->requireAdmin();
        $this->page  = 'admin-paiements';
        $this->title = 'Paiements | Mahara Admin';

        // Filtre par statut (la pastille du menu mène aux paiements « bloqués »)
        $statut = input($_GET, 'statut');
        $statut = isset(Paiement::STATUTS[$statut]) ? $statut : '';

        // Supprimer un paiement
        if (
            $_SERVER['REQUEST_METHOD'] === 'POST'
            && isset($_POST['supprimer'])
        ) {
            $this->verifierCsrf();
            $id = filter_input(
                INPUT_POST,
                'id_paiement',
                FILTER_VALIDATE_INT
            );

            if ($id) {
                try {
                    $success = Paiement::delete((int) $id);

                    setFlash(
                        $success ? 'success' : 'danger',
                        $success ? 'Paiement supprimé avec succès.' : 'Impossible de supprimer ce paiement.'
                    );
                } catch (PDOException $e) {
                    setFlash('danger', 'Erreur lors de la suppression du paiement.');
                }
            } else {
                setFlash('danger', 'Identifiant du paiement invalide.');
            }

            // Redirection après le POST : un rechargement de la page ne renvoie pas le formulaire
            $this->redirect('admin-paiements', $statut !== '' ? ['statut' => $statut] : []);
        }

        $this->render('paiements', [
            'paiements' => Paiement::allWithDetails($statut),
            'totaux'    => Paiement::totauxParStatut(),
            'statuts'   => Paiement::STATUTS,
            'modes'     => Paiement::MODES,
            'statut'    => $statut,
            'flash'     => takeFlash(),
        ]);
    }
}
