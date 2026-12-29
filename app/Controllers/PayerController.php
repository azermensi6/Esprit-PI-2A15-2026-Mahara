<?php

namespace App\Controllers;

use App\Models\JournalSecurite;
use App\Models\Notification;
use App\Models\Paiement;
use App\Models\PaiementOtp;
use App\Models\Visage;
use App\Models\WebAuthn;
use PDOException;

/**
 * P4 · Paiement d'une mission par le client.
 * Parcours sécurisé : 1. choisir le mode  2. recevoir un code OTP par email  3. saisir le code
 *                     (4. Face ID / empreinte si activé)  5. paiement bloqué chez Mahara (séquestre).
 * Doublons impossibles : jeton d'idempotence du formulaire + verrou + contraintes UNIQUE (Paiement::createForClient).
 */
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
        $idCandidature = (int) $idCandidature;
        $idClient      = (int) $user['id'];

        // Verifier la candidature et le proprietaire
        $candidature = Paiement::findCandidatureForPayment($idCandidature, $idClient);

        if (!$candidature) {
            http_response_code(404);
            exit('Candidature introuvable ou non acceptee.');
        }

        // Détection des doublons (1re barrière) : la mission est déjà payée => on montre la facture, sans nouveau débit
        $paiementExistant = Paiement::findByCandidature($idCandidature);
        if ($paiementExistant) {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                JournalSecurite::ajouter('paiement_double', $idClient, $idCandidature, 'Formulaire renvoyé alors que la mission est déjà payée');
                setFlash('info', 'Cette mission est déjà payée : aucun second paiement n\'a été effectué.');
            }
            $this->redirect('facture', ['id' => (int) $paiementExistant['id_paiement']]);
        }

        $erreur = null;
        $info   = null;
        $detail = Paiement::calculer((float) $candidature['prix_propose'], (bool) $candidature['urgente']);
        // Face ID par caméra (prioritaire) ou clé d'accès Windows Hello / empreinte, activés dans Paramètres
        $modeBiometrie = Visage::actif($idClient) ? 'visage' : (WebAuthn::aDesCles($idClient) ? 'cle' : null);
        $avecBiometrie = $modeBiometrie !== null;
        if ($modeBiometrie === 'visage') {
            autoriserService('visage');
        }
        $otpDisponible = PaiementOtp::disponible();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $action = input($_POST, 'action');

            if (!$otpDisponible) {
                $erreur = 'La vérification par code n\'est pas encore installée : un administrateur doit exécuter « Paiement sécurisé » dans Mise à jour de la base.';
            } elseif ($action === 'envoyer_code') {
                // Étape 2 : générer et envoyer le code OTP (limité : 1 par minute, 5 par heure)
                $envoi = PaiementOtp::envoyer($idClient, $idCandidature, (string) $candidature['mission_titre'], (float) $detail['total']);
                if ($envoi['ok']) {
                    $info = $envoi['message'];
                    if ($envoi['code_test'] !== null) {
                        $_SESSION['otp_test'][$idCandidature] = ['code' => $envoi['code_test'], 'temps' => time()];
                    }
                } else {
                    $erreur = $envoi['message'];
                }
            } elseif ($action === 'payer') {
                $erreur = $this->payer($idCandidature, $idClient, $candidature, $detail, $avecBiometrie);
            }
        }

        // Mode test (SMTP non configuré) : le dernier code reste affiché pendant sa durée de validité
        $codeTest = $_SESSION['otp_test'][$idCandidature] ?? null;
        if ($codeTest && time() - $codeTest['temps'] > PaiementOtp::VALIDITE_MINUTES * 60) {
            unset($_SESSION['otp_test'][$idCandidature]);
            $codeTest = null;
        }

        // Afficher le formulaire
        $this->renderFront('payer', [
            'candidature'   => $candidature,
            'erreur'        => $erreur,
            'info'          => $info,
            'detail'        => $detail,
            'avecBiometrie' => $avecBiometrie,
            'modeBiometrie' => $modeBiometrie,
            'otpDisponible' => $otpDisponible,
            'bloqueJusqua'  => $otpDisponible ? PaiementOtp::bloqueJusqua($idClient) : null,
            'codeTest'      => $codeTest['code'] ?? null,
            'jeton'         => Paiement::jetonFormulaire($idCandidature),
            'modeChoisi'    => in_array($_POST['mode_paiement'] ?? '', array_keys(Paiement::MODES), true) ? $_POST['mode_paiement'] : 'carte',
        ]);
    }

    /**
     * Étapes 3 à 5 : vérifier le code, la biométrie, puis créer le paiement (une seule fois).
     * Ne revient que s'il y a une erreur (message renvoyé) ; en cas de succès, redirige vers la facture.
     */
    private function payer(int $idCandidature, int $idClient, array $candidature, array $detail, bool $avecBiometrie): string
    {
        $mode = $_POST['mode_paiement'] ?? '';
        if (!isset(Paiement::MODES[$mode])) {
            return 'Veuillez choisir un mode de paiement valide.';
        }

        // Jeton d'idempotence : celui du formulaire envoyé (un renvoi du même formulaire garde la même clé)
        $jeton = (string) ($_POST['jeton'] ?? '');
        if (!preg_match('/^[a-f0-9]{32}$/', $jeton)) {
            return 'Formulaire expiré : rechargez la page puis réessayez.';
        }
        $cle = Paiement::cleIdempotence($idClient, $idCandidature, $jeton);
        $dejaFait = Paiement::findByCle($cle);
        if ($dejaFait) {
            JournalSecurite::ajouter('paiement_double', $idClient, $idCandidature, 'Même formulaire envoyé deux fois (clé d\'idempotence)');
            $this->redirect('facture', ['id' => (int) $dejaFait['id_paiement']]);
        }

        // Code OTP vérifié sans être consommé (la biométrie peut encore échouer)
        $otp = PaiementOtp::verifier($idClient, $idCandidature, input($_POST, 'code_otp'));
        if (!$otp['ok']) {
            return $otp['message'];
        }

        // Métier avancé : une clé d'accès existe -> le paiement doit aussi être confirmé par Face ID / empreinte
        if ($avecBiometrie && !CleAccesController::confirme('paiement-' . $idCandidature)) {
            return 'Confirmez le paiement avec votre visage (Face ID) avant de payer.';
        }

        if (!PaiementOtp::consommer((int) $otp['id_otp'])) {
            // le code vient de servir à une autre requête (double clic) : on retrouve son paiement
            $existant = Paiement::findByCandidature($idCandidature);
            if ($existant) {
                $this->redirect('facture', ['id' => (int) $existant['id_paiement']]);
            }
            return 'Ce code a déjà été utilisé : demandez-en un nouveau.';
        }
        JournalSecurite::ajouter('otp_valide', $idClient, $idCandidature, 'Code correct' . ($avecBiometrie ? ' + biométrie' : ''));

        try {
            // Montants recalculés côté serveur (jamais envoyés par le formulaire)
            $resultat = Paiement::createForClient($idCandidature, $detail, $mode, $avecBiometrie, $idClient, $cle);
        } catch (PDOException) {
            return 'Une erreur est survenue lors du paiement. Aucun montant n\'a été bloqué.';
        }
        if ($resultat['id'] <= 0) {
            return 'Impossible d\'enregistrer le paiement.';
        }

        unset($_SESSION['otp_test'][$idCandidature]);
        if ($resultat['doublon']) {
            setFlash('info', 'Cette mission était déjà payée : aucun second paiement n\'a été effectué.');
        } else {
            Notification::envoyer((int) $candidature['id_etudiant'], 'paiement',
                '💳 Le client a payé « ' . $candidature['mission_titre'] . ' » : le montant est bloqué chez Mahara jusqu\'à votre livraison.',
                'index.php?page=mes-candidatures');
        }
        $this->redirect('facture', ['id' => $resultat['id']]);
    }
}
