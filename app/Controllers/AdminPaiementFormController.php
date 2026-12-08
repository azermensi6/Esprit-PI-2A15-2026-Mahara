<?php

namespace App\Controllers;

use App\Models\Paiement;
use PDOException;

class AdminPaiementFormController extends Controller
{
    protected string $page = 'admin-paiement-form';
    protected string $title = 'Gestion d\'un paiement | Mahara Admin';

    public function index(): void
    {
        // Vérifier les droits d'accès (AuthController::requireRole('admin'))
        $this->requireAdmin();
        $this->page  = 'admin-paiement-form';
        $this->title = 'Modifier un paiement | Mahara Admin';

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

        $paiement = $id ? Paiement::find($id) : null;
        $candidatures = Paiement::candidaturesDisponibles();
        $erreur = null;

        if ($paiement && (int) ($paiement['mode_test'] ?? 1) === 0) {
            setFlash('danger', 'Les transactions réelles sont immuables depuis le formulaire admin; leur statut dépend du fournisseur.');
            $this->redirect('admin-paiements');
        }

        // Vérifier si le paiement existe
        if ($id && !$paiement) {
            header('Location: index.php?page=admin-paiements');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $montant = filter_input(
                INPUT_POST,
                'montant',
                FILTER_VALIDATE_FLOAT
            );

            $mode = $_POST['mode_paiement'] ?? '';
            $statut = $_POST['statut'] ?? '';

            $idCandidature = filter_input(
                INPUT_POST,
                'id_candidature',
                FILTER_VALIDATE_INT
            );

            $modesValides = ['carte', 'virement', 'especes'];
            $statutsValides = ['bloque', 'libere', 'rembourse'];

            // Vérifier les données saisies
            if (
                $montant === false
                || $montant === null
                || $montant <= 0
                || !in_array($mode, $modesValides, true)
                || !in_array($statut, $statutsValides, true)
            ) {
                $erreur = 'Vérifiez les informations saisies.';
            } elseif (!$id && !$idCandidature) {
                $erreur = 'Veuillez choisir une candidature.';
            } else {
                try {
                    if ($id) {
                        // Modifier un paiement existant
                        $success = Paiement::update(
                            (int) $id,
                            (float) $montant,
                            $mode,
                            $statut
                        );
                    } else {
                        // Ajouter un nouveau paiement
                        $success = Paiement::create(
                            (float) $montant,
                            $mode,
                            $statut,
                            (int) $idCandidature,
                            (int) $_SESSION['user_id']
                        );
                    }

                    if ($success) {
                        header('Location: index.php?page=admin-paiements');
                        exit;
                    }

                    $erreur = 'Impossible d\'enregistrer le paiement.';
                } catch (PDOException $e) {
                    $erreur = 'Cette candidature possède déjà un paiement ou les données sont invalides.';
                }
            }

            // Conserver les valeurs saisies
            $paiement = array_merge($paiement ?? [], [
                'montant' => $montant ?: '',
                'mode_paiement' => $mode,
                'statut' => $statut,
                'id_candidature' => $idCandidature
            ]);
        }

        $this->render('paiement-form', compact(
            'paiement',
            'candidatures',
            'erreur'
        ));
    }
}
