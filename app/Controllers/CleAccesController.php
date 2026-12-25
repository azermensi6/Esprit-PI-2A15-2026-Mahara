<?php

namespace App\Controllers;

use App\Models\Notification;
use App\Models\WebAuthn;
use PDOException;
use RuntimeException;

/**
 * Métier avancé · Face ID / empreinte / Windows Hello (WebAuthn) : échanges JSON avec assets/js/webauthn.js.
 *   cle-acces-options      (GET)  : options pour créer une clé sur cet appareil
 *   cle-acces-enregistrer  (POST) : enregistre la clé publique après vérification
 *   biometrie-options      (POST) : défi à signer pour confirmer une action (ex : « paiement-12 »)
 *   biometrie-verifier     (POST) : vérifie la signature ; l'action est alors confirmée 2 minutes en session
 */
class CleAccesController extends Controller
{
    /** Durée de validité d'une confirmation biométrique (secondes) */
    public const VALIDITE = 120;

    private function json(array $data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** Membre connecté + (pour les POST) jeton CSRF valide dans le corps JSON ; renvoie [utilisateur, corps] */
    private function controler(bool $post): array
    {
        $user = currentUser();
        if ($user === null) {
            $this->json(['ok' => false, 'erreur' => 'Connectez-vous d\'abord.'], 401);
        }
        $corps = [];
        if ($post) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->json(['ok' => false, 'erreur' => 'Méthode non autorisée.'], 405);
            }
            $corps = json_decode((string) file_get_contents('php://input'), true);
            if (!is_array($corps) || !AuthController::verifyCsrfToken($corps['csrf_token'] ?? null)) {
                $this->json(['ok' => false, 'erreur' => 'Jeton de sécurité invalide : rechargez la page.'], 403);
            }
        }
        return [$user, $corps];
    }

    private static function texte(array $corps, string $cle): string
    {
        return is_string($corps[$cle] ?? null) ? $corps[$cle] : '';
    }

    public function options(): void
    {
        [$user] = $this->controler(false);
        try {
            $this->json(['ok' => true, 'options' => WebAuthn::optionsCreation($user)]);
        } catch (PDOException) {
            $this->json(['ok' => false, 'erreur' => 'Base pas encore mise à jour.'], 500);
        }
    }

    public function enregistrer(): void
    {
        [$user, $c] = $this->controler(true);
        try {
            WebAuthn::enregistrer($user['id'], self::texte($c, 'id'), self::texte($c, 'clientDataJSON'),
                self::texte($c, 'attestationObject'), self::texte($c, 'nom'));
            Notification::envoyer($user['id'], 'securite', 'Nouvelle clé d\'accès (Face ID / empreinte) ajoutée à votre compte.', 'index.php?page=parametres');
            $this->json(['ok' => true]);
        } catch (RuntimeException $e) {
            $this->json(['ok' => false, 'erreur' => $e->getMessage()], 400);
        } catch (PDOException) {
            $this->json(['ok' => false, 'erreur' => 'Cette clé est déjà enregistrée ou la base n\'est pas à jour.'], 400);
        }
    }

    public function optionsVerification(): void
    {
        [$user, $c] = $this->controler(true);
        $motif = self::texte($c, 'motif');
        if (!preg_match('/^[a-z]+-\d+$/', $motif)) {
            $this->json(['ok' => false, 'erreur' => 'Action inconnue.'], 400);
        }
        if (!WebAuthn::aDesCles($user['id'])) {
            $this->json(['ok' => false, 'erreur' => 'Aucune clé d\'accès sur ce compte.'], 400);
        }
        $this->json(['ok' => true, 'options' => WebAuthn::optionsVerification($user['id'], $motif)]);
    }

    public function verifier(): void
    {
        [$user, $c] = $this->controler(true);
        try {
            $motif = WebAuthn::verifier($user['id'], self::texte($c, 'id'), self::texte($c, 'clientDataJSON'),
                self::texte($c, 'authenticatorData'), self::texte($c, 'signature'));
            $_SESSION['biometrie_ok'][$motif] = time();
            $this->json(['ok' => true]);
        } catch (RuntimeException $e) {
            $this->json(['ok' => false, 'erreur' => $e->getMessage()], 400);
        }
    }

    /** Pour les contrôleurs : l'action $motif a-t-elle été confirmée par Face ID / empreinte il y a moins de 2 minutes ? (usage unique) */
    public static function confirme(string $motif): bool
    {
        $temps = $_SESSION['biometrie_ok'][$motif] ?? 0;
        unset($_SESSION['biometrie_ok'][$motif]);
        return $temps > 0 && time() - $temps <= self::VALIDITE;
    }
}
