<?php

namespace App\Controllers;

use App\Models\Paiement;
use PDOException;

class PayerController extends Controller
{
    public function index(): void
    {
        // Verifier la connexion
        $this->requireLogin('payer');

        $user = currentUser();

        // Verifier que l'utilisateur est un client
        if (($user['role'] ?? '') !== 'client') {
            header('Location: index.php?page=accueil');
            exit;
        }

        // Recuperer l'identifiant de la candidature
        $idCandidature = filter_input(
            INPUT_GET,
            'id_candidature',
            FILTER_VALIDATE_INT
        );

        if (!$idCandidature || $idCandidature <= 0) {
            http_response_code(400);
            exit('Identifiant de candidature invalide.');
        }

        // Verifier la candidature et le proprietaire
        $candidature = Paiement::findCandidatureForPayment(
            (int) $idCandidature,
            (int) $user['id']
        );

        if (!$candidature) {
            http_response_code(404);
            exit('Candidature introuvable ou non acceptee.');
        }

        // Verifier si un paiement existe deja
        $paiementExistant = Paiement::findByCandidature(
            (int) $idCandidature
        );

        if ($paiementExistant) {
            header(
                'Location: index.php?page=facture&id=' .
                (int) $paiementExistant['id_paiement']
            );
            exit;
        }

        $erreur = null;

        // Traiter le formulaire de paiement
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();

            $mode = $_POST['mode_paiement'] ?? '';

            $modesValides = [
                'carte',
                'virement',
                'especes'
            ];

            if (!in_array($mode, $modesValides, true)) {

                $erreur = 'Veuillez choisir un mode de paiement valide.';

            } else {

                try {
                    // Recuperer le montant depuis la base de donnees
                    $montant = (float) $candidature['prix_propose'];

                    // Enregistrer le paiement
                    $idPaiement = Paiement::createForClient(
                        (int) $idCandidature,
                        $montant,
                        $mode
                    );

                    if ($idPaiement > 0) {
                        header(
                            'Location: index.php?page=facture&id=' .
                            $idPaiement
                        );
                        exit;
                    }

                    $erreur = "Impossible d'enregistrer le paiement.";

                } catch (PDOException $e) {

                    // Verifier si un paiement existe deja
                    $paiementExistant = Paiement::findByCandidature(
                        (int) $idCandidature
                    );

                    if ($paiementExistant) {
                        header(
                            'Location: index.php?page=facture&id=' .
                            (int) $paiementExistant['id_paiement']
                        );
                        exit;
                    }

                    $erreur = 'Une erreur est survenue lors du paiement.';
                }
            }
        }

        // Afficher le formulaire
        $this->renderFront('payer', [
            'candidature' => $candidature,
            'erreur' => $erreur
        ]);
    }
}
