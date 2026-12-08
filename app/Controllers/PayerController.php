<?php

namespace App\Controllers;

use App\Models\Paiement;
use App\Models\PaymentOtp;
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
            $prix = [
                'prix_etudiant' => $paiementExistant['prix_etudiant'] ?? $candidature['prix_propose'],
                'taux_commission' => $paiementExistant['taux_commission'] ?? 0,
                'montant_commission' => $paiementExistant['montant_commission'] ?? 0,
                'montant_final' => $paiementExistant['montant'] ?? 0,
            ];
            $securityEventId = PaymentOtp::securityEventForCandidature((int) $user['id'], (int) $idCandidature);
            $this->renderFront('payer', [
                'candidature' => $candidature,
                'prix' => $prix,
                'erreur' => null,
                'otpRequired' => false,
                'securityEventId' => $securityEventId,
                'paymentAlreadyExists' => true,
                'existingPayment' => $paiementExistant,
            ]);
            return;
        }

        $prix = Paiement::calculerPrix((string) $candidature['prix_propose'], (int) $candidature['id_categorie']);
        if ($prix === null) {
            http_response_code(422);
            exit('Prix de candidature invalide.');
        }

        $erreur = null;
        $securityEventId = null;
        $otpRequested = isset($_GET['otp']);
        $pendingChallenge = PaymentOtp::actif((int)$user['id'],(int)$idCandidature);
        $otpRequired = $otpRequested && $pendingChallenge !== null;
        $otpId = (int)($pendingChallenge['id_otp'] ?? 0);
        if ($pendingChallenge !== null) {
            // Restore the account-bound database challenge when the PHP session pointer is missing.
            $_SESSION['payment_otp'][$idCandidature] = [
                'id' => $otpId,
                'mode' => $pendingChallenge['mode_paiement'],
            ];
            $securityEventId = PaymentOtp::securityEventForCandidature((int) $user['id'], (int) $idCandidature);
        } else {
            unset($_SESSION['payment_otp'][$idCandidature]);
            if ($otpRequested) $erreur = 'Le code est expiré ou déjà utilisé. Demande un nouveau code pour continuer.';
        }
        $mailConfig = new \App\Services\SmtpMailer();
        $otpTtl = max(1,min(30,(int)($mailConfig->configValue('MAHARA_OTP_TTL_MINUTES') ?: 5)));
        $blockMinutes = max(1,min(1440,(int)($mailConfig->configValue('MAHARA_OTP_BLOCK_MINUTES') ?: 15)));
        $prix = Paiement::calculerPrix((string) $candidature['prix_propose'], (int) $candidature['id_categorie']);
        if ($prix === null) {
            http_response_code(422);
            exit('Le prix proposé est invalide.');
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

            if (isset($_POST['renvoyer_otp']) && $pendingChallenge === null) {
                $erreur = 'Aucun défi OTP actif à renvoyer. Demande un nouveau code.';
                $otpRequired = false;
            } elseif (isset($_POST['renvoyer_otp'])) {
                $mode=$pendingChallenge['mode_paiement'];
                $challenge=PaymentOtp::issue((int)$user['id'],(int)$idCandidature,$mode,$prix);
                if($challenge['ok']){$_SESSION['payment_otp'][$idCandidature]['id']=$challenge['id'];$this->redirect('payer',['id_candidature'=>(int)$idCandidature,'otp'=>1]);}
                $erreur=match($challenge['reason']){'rate'=>'Trop de demandes; réessayez plus tard.','blocked'=>'La vérification est temporairement bloquée.','unverified'=>'Adresse courriel non vérifiée.','inactive'=>'Votre compte est en attente d’activation par l’administration. La vérification de paiement sera disponible après activation.','account'=>'Compte utilisateur introuvable.',default=>'Impossible d’envoyer le code. Vérifiez la configuration SMTP.'};
                $pendingChallenge=PaymentOtp::actif((int)$user['id'],(int)$idCandidature);
                $otpRequired=$pendingChallenge!==null;
                if($pendingChallenge){$_SESSION['payment_otp'][$idCandidature]=['id'=>(int)$pendingChallenge['id_otp'],'mode'=>$pendingChallenge['mode_paiement']];}
                else unset($_SESSION['payment_otp'][$idCandidature]);
            } elseif (isset($_POST['code_otp'])) {
                $code = trim((string)($_POST['code_otp'] ?? ''));
                if (!$otpId || !preg_match('/^\d{6}$/', $code)) {
                    $erreur = 'Code invalide ou expiré. Recommencez la demande de code.';
                } else {
                    $check = PaymentOtp::verify($otpId, (int)$user['id'], (int)$idCandidature, $code);
                    if (!$check['ok']) {
                        $erreur = match($check['reason']) { 'blocked' => 'Vérification temporairement bloquée pendant '.$blockMinutes.' minutes.', 'expired' => 'Code expiré ou déjà utilisé. Demandez-en un nouveau.', default => 'Code incorrect.' };
                        $securityEventId = $check['event_id'] ?? null;
                    } else {
                        unset($_SESSION['payment_otp'][$idCandidature]);
                        $snapshot=$check['payment']??[];
                        if(!in_array($snapshot['mode']??'',['carte','virement','especes'],true)||!isset($snapshot['prix_etudiant'],$snapshot['taux_commission'],$snapshot['montant_commission'],$snapshot['montant_final'])){$erreur='Le devis OTP est incomplet. Demandez un nouveau code avant de continuer.';$otpRequired=false;} else {
                        $idPaiement = Paiement::createForClient((int)$idCandidature,$snapshot['prix_etudiant'],(float)$snapshot['taux_commission'],$snapshot['montant_commission'],$snapshot['montant_final'],$snapshot['mode'],(int)$user['id']);
                        $this->redirect('facture',['id'=>$idPaiement]);
                        }
                    }
                }
                $otpRequired = $pendingChallenge !== null;
            } elseif (!in_array($mode, $modesValides, true)) {

                $erreur = 'Veuillez choisir un mode de paiement valide.';

            } else {

                try {
                    // Sans prestataire configuré, créer uniquement une intention de test non encaissée.
                    $challenge=PaymentOtp::issue((int)$user['id'],(int)$idCandidature,$mode,$prix);
                    if(!$challenge['ok']){
                        $erreur=match($challenge['reason']){'unverified'=>'Vérifiez votre adresse courriel avant de continuer.','inactive'=>'Votre compte est en attente d’activation par l’administration. La vérification de paiement sera disponible après activation.','account'=>'Compte utilisateur introuvable.','blocked'=>'La vérification est temporairement bloquée. Réessayez plus tard.','rate'=>'Trop de demandes. Réessayez dans 15 minutes.',default=>'Le courriel OTP n’a pas pu être envoyé. Vérifiez la configuration SMTP.'};
                    } else {
                        $_SESSION['payment_otp'][$idCandidature]=['id'=>$challenge['id'],'mode'=>$mode];
                        $this->redirect('payer',['id_candidature'=>(int)$idCandidature,'otp'=>1]);
                    }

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
            'prix' => $prix,
            'erreur' => $erreur
            ,'otpRequired'=>$otpRequired,'securityEventId'=>$securityEventId,'otpTtl'=>$otpTtl,'blockMinutes'=>$blockMinutes
        ]);
    }
}
