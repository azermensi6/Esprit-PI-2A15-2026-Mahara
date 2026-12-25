<?php

namespace App\Controllers;

use App\Models\Historique;
use App\Models\Paiement;
use PDOException;

/**
 * Back office · P4 : ajouter ou modifier un paiement.
 * Jointure du module : un paiement appartient à UNE candidature acceptée (id_candidature unique).
 */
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

        // Vérifier si le paiement existe
        if ($id && !$paiement) {
            header('Location: index.php?page=admin-paiements');
            exit;
        }

        // Lien « Créer le paiement » de la page Candidatures : candidature choisie et montant proposé
        $idChoisie = (int) input($_GET, 'candidature');
        if (!$id && $idChoisie > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            foreach ($candidatures as $c) {
                if ((int) $c['id_candidature'] === $idChoisie) {
                    $paiement = ['id_candidature' => $idChoisie, 'montant' => $c['prix_propose'], 'statut' => 'bloque'];
                }
            }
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

            $modesValides = array_keys(Paiement::MODES);
            $statutsValides = array_keys(Paiement::STATUTS);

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
                            $statut,
                            (int) $_SESSION['user_id']             // P4 · auteur du changement (historique)
                        );
                    } else {
                        // Ajouter un nouveau paiement
                        $success = Paiement::create(
                            (float) $montant,
                            $mode,
                            $statut,
                            (int) $idCandidature,
                            (int) $_SESSION['user_id']             // P4 · auteur de l'ajout (historique)
                        );
                    }

                    if ($success) {
                        setFlash('success', $id ? 'Paiement modifié.' : 'Paiement ajouté.');
                        $this->redirect('admin-paiements');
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

        $this->render('paiement-form', [
            'historique'   => $id ? Historique::pourPaiement((int) $id) : [],   // P4 · bloqué → libéré / remboursé
            'paiement'     => $paiement,
            'candidatures' => $candidatures,
            'erreur'       => $erreur,
            'statuts'      => Paiement::STATUTS,
            'modes'        => Paiement::MODES,
        ]);
    }
}
