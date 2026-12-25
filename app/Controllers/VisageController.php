<?php

namespace App\Controllers;

use App\Models\Notification;
use App\Models\Securite;
use App\Models\Visage;
use PDOException;
use RuntimeException;

/**
 * Métier avancé · Face ID par caméra (sans Windows Hello) : échanges JSON avec assets/js/visage.js.
 *   visage-enregistrer (POST) : enregistre le visage du membre connecté (mot de passe + consentement demandés)
 *   visage-defi        (POST) : prépare une vérification (connexion ou « paiement-12 ») : jeton à usage unique, 2 minutes
 *   visage-verifier    (POST) : compare deux captures de face (prises à quelques dixièmes de seconde) au visage enregistré
 *
 * Corrections de conception :
 *   - vérification 1 pour 1 (l'email désigne le compte), jamais une recherche du visage parmi tous les membres ;
 *   - deux captures prises à des moments différents (deux images identiques = rejouées, refusées) ;
 *   - les échecs comptent dans l'anti force brute (même compteur que le mot de passe) ;
 *   - si la double authentification est active, le code à 6 chiffres reste demandé ;
 *   - le mot de passe reste toujours possible (caméra absente, mauvaise lumière…).
 */
class VisageController extends Controller
{
    private const VALIDITE_DEFI = 120;

    private function json(array $data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** Corps JSON d'un POST avec jeton CSRF valide */
    private function corps(): array
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false, 'erreur' => 'Méthode non autorisée.'], 405);
        }
        $corps = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($corps) || !AuthController::verifyCsrfToken($corps['csrf_token'] ?? null)) {
            $this->json(['ok' => false, 'erreur' => 'Jeton de sécurité invalide : rechargez la page.'], 403);
        }
        return $corps;
    }

    public function enregistrer(): void
    {
        $user = currentUser();
        if ($user === null) {
            $this->json(['ok' => false, 'erreur' => 'Connectez-vous d\'abord.'], 401);
        }
        $c = $this->corps();
        if (($c['consentement'] ?? false) !== true) {
            $this->json(['ok' => false, 'erreur' => 'Cochez la case de consentement pour activer Face ID.'], 400);
        }
        $stmt = $this->db->prepare('SELECT mot_de_passe FROM utilisateur WHERE id_utilisateur = :id');
        $stmt->execute(['id' => $user['id']]);
        if (!password_verify(is_string($c['mot_de_passe'] ?? null) ? $c['mot_de_passe'] : '', (string) $stmt->fetchColumn())) {
            $this->json(['ok' => false, 'erreur' => 'Mot de passe incorrect.'], 400);
        }
        try {
            Visage::enregistrer($user['id'], is_array($c['captures'] ?? null) ? $c['captures'] : []);
        } catch (RuntimeException $e) {
            $this->json(['ok' => false, 'erreur' => $e->getMessage()], 400);
        } catch (PDOException) {
            $this->json(['ok' => false, 'erreur' => 'La base n\'est pas à jour : un administrateur doit lancer la mise à jour.'], 500);
        }
        Notification::envoyer($user['id'], 'securite', 'Face ID par caméra activé sur votre compte. Ce n\'était pas vous ? Supprimez-le dans Paramètres.', 'index.php?page=parametres');
        $this->json(['ok' => true]);
    }

    public function defi(): void
    {
        $c   = $this->corps();
        $but = is_string($c['but'] ?? null) ? $c['but'] : '';
        $user = currentUser();

        if ($but === 'connexion') {
            if ($user !== null) {
                $this->json(['ok' => false, 'erreur' => 'Vous êtes déjà connecté(e).'], 400);
            }
            $email = trim(is_string($c['email'] ?? null) ? $c['email'] : '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->json(['ok' => false, 'erreur' => 'Saisissez d\'abord votre email.'], 400);
            }
            $echecs = Securite::echecsRecents($email);
            if ($echecs >= Securite::ECHECS_AVANT_BLOCAGE) {
                $this->json(['ok' => false, 'erreur' => 'Trop de tentatives échouées : réessayez dans ' . Securite::FENETRE_MINUTES . ' minutes.'], 429);
            }
            if ($echecs >= Securite::ECHECS_AVANT_CAPTCHA) {
                $this->json(['ok' => false, 'erreur' => 'Plusieurs essais ont échoué : connectez-vous avec votre mot de passe et le code de vérification.'], 429);
            }
            $cible = ['email' => $email];
        } elseif (preg_match('/^paiement-\d+$/', $but)) {
            if ($user === null) {
                $this->json(['ok' => false, 'erreur' => 'Connectez-vous d\'abord.'], 401);
            }
            if (!Visage::actif($user['id'])) {
                $this->json(['ok' => false, 'erreur' => 'Face ID par caméra n\'est pas activé sur ce compte.'], 400);
            }
            $cible = ['id' => $user['id']];
        } else {
            $this->json(['ok' => false, 'erreur' => 'Action inconnue.'], 400);
        }

        $nonce = bin2hex(random_bytes(16));
        $_SESSION['visage_defi'] = ['but' => $but, 'nonce' => $nonce, 'temps' => time()] + $cible;
        $this->json(['ok' => true, 'nonce' => $nonce]);
    }

    public function verifier(): void
    {
        $c     = $this->corps();
        $defi  = $_SESSION['visage_defi'] ?? null;
        unset($_SESSION['visage_defi']);                               // usage unique
        $nonce = is_string($c['nonce'] ?? null) ? $c['nonce'] : '';
        if (!$defi || !hash_equals($defi['nonce'], $nonce) || time() - $defi['temps'] > self::VALIDITE_DEFI) {
            $this->json(['ok' => false, 'erreur' => 'Vérification expirée : recommencez.'], 400);
        }
        $captures = is_array($c['captures'] ?? null) ? array_values($c['captures']) : [];
        if (count($captures) !== 2) {
            $this->json(['ok' => false, 'erreur' => 'Vérification incomplète : recommencez.'], 400);
        }

        try {
            if ($defi['but'] === 'connexion') {
                $this->verifierConnexion($defi['email'], $captures, $c);
            }
            // Confirmation d'un paiement : même mécanisme que la clé d'accès (CleAccesController::confirme)
            $user = currentUser();
            if ($user === null || $user['id'] !== $defi['id']) {
                $this->json(['ok' => false, 'erreur' => 'Session changée : rechargez la page.'], 400);
            }
            if (!Visage::correspond($user['id'], $captures)) {
                $this->json(['ok' => false, 'erreur' => 'Visage non reconnu. Recommencez, bien éclairé(e) et face à la caméra.'], 400);
            }
            $_SESSION['biometrie_ok'][$defi['but']] = time();
            $this->json(['ok' => true]);
        } catch (RuntimeException $e) {
            $this->json(['ok' => false, 'erreur' => $e->getMessage()], 400);
        } catch (PDOException) {
            $this->json(['ok' => false, 'erreur' => 'La base n\'est pas à jour : un administrateur doit lancer la mise à jour.'], 500);
        }
    }

    private function verifierConnexion(string $email, array $captures, array $c): never
    {
        if (Securite::echecsRecents($email) >= Securite::ECHECS_AVANT_CAPTCHA) {
            $this->json(['ok' => false, 'erreur' => 'Plusieurs essais ont échoué : connectez-vous avec votre mot de passe.'], 429);
        }
        $auth = new AuthController();
        $user = $auth->findByEmail($email);
        // Message volontairement général : on ne révèle pas si le compte existe ni s'il a activé Face ID
        if ($user === null || !Visage::actif($user->getId()) || !Visage::correspond($user->getId(), $captures)) {
            Securite::enregistrerEchec($email);
            // Reste général (ne révèle pas si ce compte a activé Face ID), mais dit quoi faire dans les deux cas
            $this->json(['ok' => false, 'erreur' => 'Visage non reconnu pour ce compte. Avez-vous déjà activé Face ID ? '
                . 'Connectez-vous avec votre mot de passe puis allez dans Paramètres › Sécurité › « Activer Face ID avec la caméra ». '
                . 'Si c\'est déjà fait, recommencez bien éclairé(e), face à la caméra.'], 400);
        }
        if ($user->getStatut() === 'suspendu') {
            $this->json(['ok' => false, 'erreur' => 'Ce compte est suspendu. Contactez l\'administration.'], 403);
        }
        Securite::effacerEchecs($email);
        $auth->ouvrirSession($user);
        $retour = safeRedirectPage(is_string($c['redirect'] ?? null) ? $c['redirect'] : null);
        $params = safeRedirectParams(is_array($c['retour'] ?? null) ? $c['retour'] : []);
        $this->json(['ok' => true, 'redirection' => AuthController::pageApresConnexion($retour, $params)]);
    }
}
