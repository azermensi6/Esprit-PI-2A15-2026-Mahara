<?php

namespace App\Controllers;

use App\Models\Notification;
use App\Models\Paiement;
use App\Models\Visage;
use App\Models\WebAuthn;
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
        $detail = Paiement::calculer((float) $candidature['prix_propose'], (bool) $candidature['urgente']);
        // Face ID par caméra (prioritaire) ou clé d'accès Windows Hello / empreinte, activés dans Paramètres
        $modeBiometrie = Visage::actif((int) $user['id']) ? 'visage' : (WebAuthn::aDesCles((int) $user['id']) ? 'cle' : null);
        $avecBiometrie = $modeBiometrie !== null;
        if ($modeBiometrie === 'visage') {
            autoriserService('visage');
        }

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

            } elseif ($avecBiometrie && !CleAccesController::confirme('paiement-' . (int) $idCandidature)) {

                // Métier avancé : une clé d'accès existe -> le paiement doit être confirmé par Face ID / empreinte
                $erreur = 'Confirmez le paiement avec votre visage (Face ID) avant de payer.';

            } else {

                try {
                    // Montants recalculés côté serveur (jamais envoyés par le formulaire)
                    $idPaiement = Paiement::createForClient(
                        (int) $idCandidature,
                        $detail,
                        $mode,
                        $avecBiometrie,
                        (int) $user['id']                          // P4 · auteur du paiement (historique)
                    );

                    if ($idPaiement > 0) {
                        Notification::envoyer((int) $candidature['id_etudiant'], 'paiement',
                            '💳 Le client a payé « ' . $candidature['mission_titre'] . ' » : le montant est bloqué chez Mahara jusqu\'à votre livraison.',
                            'index.php?page=mes-candidatures');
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
            'candidature'   => $candidature,
            'erreur'        => $erreur,
            'detail'        => $detail,
            'avecBiometrie' => $avecBiometrie,
            'modeBiometrie' => $modeBiometrie,
        ]);
    }
}
