<?php

namespace App\Controllers;

use App\Models\Paiement;
use PDOException;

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

        $message = null;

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

                    $message = $success
                        ? 'Paiement supprimé avec succès.'
                        : 'Impossible de supprimer ce paiement.';
                } catch (PDOException $e) {
                    $message = 'Erreur lors de la suppression du paiement.';
                }
            } else {
                $message = 'Identifiant du paiement invalide.';
            }
        }

        // Charger les paiements
        $paiements = Paiement::allWithDetails();

        $this->render('paiements', compact(
            'paiements',
            'message'
        ));
    }
}
