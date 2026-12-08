<?php

namespace App\Controllers;

use App\Models\Notification;
use App\Models\Totp;
use App\Models\Tunisie;
use App\Models\Visage;
use App\Models\WebAuthn;
use PDOException;

/**
 * Métier avancé · Panneau Paramètres (index.php?page=parametres), ouvert à tous :
 *   - visiteur et membre : accessibilité, thème clair / sombre, langue, devise (réglages gardés sur l'appareil) ;
 *   - membre connecté : ville, mot de passe, double authentification, Face ID / empreinte, statut organisme (client).
 * index.php?page=langue&l=en : change la langue (cookie) puis revient sur la page d'origine.
 */
class ParametresController extends Controller
{
    public function index(): void
    {
        autoriserService('visage');                                   // Face ID par caméra (face-api sur jsDelivr)
        $user = currentUser();
        $infos = null;
        $erreurs = [];
        $succes = null;

        if ($user !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            try {
                [$succes, $erreurs] = $this->traiter($user, input($_POST, 'action'));
            } catch (PDOException) {
                $erreurs[] = 'La base n\'est pas encore à jour : un administrateur doit lancer la mise à jour (back office > Mise à jour de la base).';
            }
        }

        if ($user !== null) {
            try {
                $stmt = $this->db->prepare('SELECT ville, totp_actif, organisme, nom_organisme FROM utilisateur WHERE id_utilisateur = :id');
                $stmt->execute(['id' => $user['id']]);
                $infos = $stmt->fetch() ?: null;
                $infos['cles'] = WebAuthn::liste($user['id']);
                $infos['visage'] = Visage::infos($user['id']);
            } catch (PDOException) {
                $infos = null;                                        // base pas encore mise à jour : seules les préférences s'affichent
                $erreurs[] = 'Certaines options (ville, double authentification, Face ID) seront disponibles après la mise à jour de la base.';
            }
        }

        $secret2fa = $_SESSION['2fa_secret'] ?? null;
        $this->renderFront('parametres', [
            'user'      => $user,
            'infos'     => $infos,
            'erreurs'   => $erreurs,
            'succes'    => $succes,
            'secret2fa' => $secret2fa,
            'lien2fa'   => $secret2fa && $user ? Totp::lienApplication($secret2fa, $user['email']) : null,
            'villes'    => Tunisie::listeVilles(),
            'mdpMin'    => AuthController::MDP_MIN,
            'langue'    => langue(),
        ]);
    }

    /** Traite une action du formulaire ; renvoie [message de succès, erreurs] */
    private function traiter(array $user, string $action): array
    {
        switch ($action) {
            case 'ville':
                $ville = input($_POST, 'ville');
                if ($ville !== '' && !isset(Tunisie::VILLES[$ville])) {
                    return [null, ['Choisis une ville dans la liste.']];
                }
                $this->db->prepare('UPDATE utilisateur SET ville = :v WHERE id_utilisateur = :id')
                    ->execute(['v' => $ville === '' ? null : Tunisie::VILLES[$ville][0], 'id' => $user['id']]);
                return ['Ta ville a été enregistrée.', []];

            case 'mot_de_passe':
                $actuel  = input($_POST, 'mdp_actuel', false);
                $nouveau = input($_POST, 'mdp_nouveau', false);
                $stmt = $this->db->prepare('SELECT mot_de_passe FROM utilisateur WHERE id_utilisateur = :id');
                $stmt->execute(['id' => $user['id']]);
                if (!password_verify($actuel, (string) $stmt->fetchColumn())) {
                    return [null, ['Le mot de passe actuel est incorrect.']];
                }
                if (mb_strlen($nouveau) < AuthController::MDP_MIN) {
                    return [null, ['Le nouveau mot de passe doit contenir au moins ' . AuthController::MDP_MIN . ' caractères.']];
                }
                if ($nouveau !== input($_POST, 'mdp_confirmation', false)) {
                    return [null, ['Les deux nouveaux mots de passe ne correspondent pas.']];
                }
                if ($nouveau === $actuel) {
                    return [null, ['Choisis un mot de passe différent de l\'actuel.']];
                }
                $this->db->prepare('UPDATE utilisateur SET mot_de_passe = :m WHERE id_utilisateur = :id')
                    ->execute(['m' => password_hash($nouveau, PASSWORD_DEFAULT), 'id' => $user['id']]);
                session_regenerate_id(true);
                Notification::envoyer($user['id'], 'securite', 'Ton mot de passe a été modifié. Ce n\'était pas toi ? Contacte l\'administration.', 'index.php?page=parametres');
                return ['Mot de passe modifié.', []];

            case '2fa_preparer':
                $_SESSION['2fa_secret'] = Totp::nouveauSecret();
                return [null, []];

            case '2fa_annuler':
                unset($_SESSION['2fa_secret']);
                return [null, []];

            case '2fa_activer':
                $secret = $_SESSION['2fa_secret'] ?? null;
                if (!$secret || !Totp::verifier($secret, input($_POST, 'code'))) {
                    return [null, ['Code incorrect : vérifie l\'heure de ton téléphone et saisis le code affiché maintenant.']];
                }
                $this->db->prepare('UPDATE utilisateur SET totp_secret = :s, totp_actif = 1 WHERE id_utilisateur = :id')
                    ->execute(['s' => $secret, 'id' => $user['id']]);
                unset($_SESSION['2fa_secret']);
                Notification::envoyer($user['id'], 'securite', 'Double authentification activée sur ton compte.', 'index.php?page=parametres');
                return ['Double authentification activée : le code te sera demandé à chaque connexion.', []];

            case '2fa_desactiver':
                $stmt = $this->db->prepare('SELECT totp_secret FROM utilisateur WHERE id_utilisateur = :id');
                $stmt->execute(['id' => $user['id']]);
                $secret = (string) $stmt->fetchColumn();
                if ($secret === '' || !Totp::verifier($secret, input($_POST, 'code'))) {
                    return [null, ['Code incorrect : la double authentification reste active.']];
                }
                $this->db->prepare('UPDATE utilisateur SET totp_secret = NULL, totp_actif = 0 WHERE id_utilisateur = :id')
                    ->execute(['id' => $user['id']]);
                Notification::envoyer($user['id'], 'securite', 'Double authentification désactivée sur ton compte.', 'index.php?page=parametres');
                return ['Double authentification désactivée.', []];

            case 'cle_supprimer':
                $id = filter_var($_POST['id_cle'] ?? null, FILTER_VALIDATE_INT);
                if ($id) {
                    WebAuthn::supprimer($user['id'], $id);
                }
                return ['Clé d\'accès supprimée.', []];

            case 'visage_supprimer':
                Visage::supprimer($user['id']);
                Notification::envoyer($user['id'], 'securite', 'Face ID par caméra supprimé de ton compte.', 'index.php?page=parametres');
                return ['Face ID par caméra supprimé : ton empreinte de visage a été effacée.', []];

            case 'organisme':
                if ($user['role'] !== 'client') {
                    return [null, ['Seul un compte client peut devenir organisme.']];
                }
                $nom = input($_POST, 'nom_organisme');
                if (mb_strlen($nom) < 3 || mb_strlen($nom) > 120) {
                    return [null, ['Indique le nom de la municipalité ou de l\'association (3 à 120 caractères).']];
                }
                $this->db->prepare("UPDATE utilisateur SET organisme = 'demande', nom_organisme = :n WHERE id_utilisateur = :id AND organisme <> 'verifie'")
                    ->execute(['n' => $nom, 'id' => $user['id']]);
                Notification::envoyerAuxAdmins('info', 'Demande de statut organisme : ' . $nom, 'index.php?page=admin-organismes');
                return ['Demande envoyée : un administrateur va vérifier ton organisme.', []];
        }
        return [null, ['Action inconnue.']];
    }

    /** index.php?page=langue&l=en&retour=missions */
    public function langue(): void
    {
        $l = input($_GET, 'l');
        if (in_array($l, ['fr', 'en'], true)) {
            setcookie('mahara_lang', $l, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true]);
        }
        $this->redirect(safeRedirectPage(input($_GET, 'retour') ?: null), safeRedirectParams($_GET));
    }
}
