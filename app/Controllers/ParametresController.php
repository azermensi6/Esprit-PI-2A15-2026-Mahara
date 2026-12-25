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
 *   - visiteur et membre : thème (clair / sombre / automatique), taille du texte, accessibilité, langue, devise ;
 *     ces réglages d'affichage restent dans le navigateur (localStorage) : app/Views/front/assets/js/parametres.js
 *     les applique avant l'affichage de chaque page, au front office comme au back office ;
 *   - membre connecté : ville, mot de passe, double authentification, Face ID / empreinte, statut organisme (client).
 * index.php?page=langue&l=en : change la langue (cookie) puis revient sur la page d'origine.
 * index.php?page=admin-affichage : les mêmes réglages d'affichage dans le back office (+ tableaux compacts).
 *
 * Les valeurs ci-dessous doivent rester identiques à celles de parametres.js (objet VALEURS).
 */
class ParametresController extends Controller
{
    /** Thème : valeur => [libellé, description] (libellés du back office ; front office : app/lang) */
    public const THEMES = [
        'clair'  => ['Clair', 'Fond clair, idéal en journée.'],
        'sombre' => ['Sombre', 'Moins de lumière, repose les yeux le soir.'],
        'auto'   => ['Automatique', 'Suit le réglage clair / sombre de votre appareil.'],
    ];

    /** Taille du texte : valeur => [libellé, agrandissement] */
    public const TAILLES = [
        'normal'     => ['Normale', '100 %'],
        'grand'      => ['Grande', '112 %'],
        'tres-grand' => ['Très grande', '125 %'],
    ];

    /** Options d'accessibilité (cases à cocher) : nom => [valeur quand la case est cochée, libellé, description] */
    public const OPTIONS = [
        'contraste'  => ['eleve', 'Contraste élevé', 'Textes et bordures plus marqués, contour bien visible quand on navigue au clavier.'],
        'animations' => ['reduites', 'Réduire les animations', 'Supprime les effets de mouvement : apparitions, défilement doux, transitions.'],
        'liens'      => ['soulignes', 'Souligner les liens', 'Repérer les liens sans se fier seulement à la couleur.'],
        'lecture'    => ['facile', 'Lecture facilitée', 'Police simple, plus d\'espace entre les lettres, les mots et les lignes (utile en cas de dyslexie).'],
    ];

    /** Option réservée au back office */
    public const OPTIONS_ADMIN = [
        'densite' => ['compacte', 'Tableaux compacts', 'Lignes de tableau moins hautes : plus de données visibles à la fois.'],
    ];

    /** Devises d'affichage : code => symbole affiché sur la tuile (taux dans parametres.js) */
    public const DEVISES = ['TND' => 'DT', 'EUR' => '€', 'USD' => '$'];

    /** Langues du site */
    public const LANGUES = ['fr' => 'Français', 'en' => 'English'];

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

        // Réglages d'affichage : libellés traduits dans la langue choisie (app/lang/fr.php, app/lang/en.php)
        $themes = $tailles = $options = [];
        foreach (array_keys(self::THEMES) as $valeur) {
            $themes[$valeur] = [t('param.theme.' . $valeur), t('param.theme.' . $valeur . '.desc')];
        }
        foreach (self::TAILLES as $valeur => [, $pourcentage]) {
            $tailles[$valeur] = [t('param.taille.' . $valeur), $pourcentage];
        }
        foreach (self::OPTIONS as $nom => [$valeur]) {
            $options[$nom] = [$valeur, t('param.option.' . $nom), t('param.option.' . $nom . '.desc')];
        }

        $secret2fa = $_SESSION['2fa_secret'] ?? null;
        $this->renderFront('parametres', [
            'themes'    => $themes,
            'tailles'   => $tailles,
            'options'   => $options,
            'devises'   => self::DEVISES,
            'langues'   => self::LANGUES,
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
                    return [null, ['Choisissez une ville dans la liste.']];
                }
                $this->db->prepare('UPDATE utilisateur SET ville = :v WHERE id_utilisateur = :id')
                    ->execute(['v' => $ville === '' ? null : Tunisie::VILLES[$ville][0], 'id' => $user['id']]);
                return ['Votre ville a été enregistrée.', []];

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
                    return [null, ['Choisissez un mot de passe différent de l\'actuel.']];
                }
                $this->db->prepare('UPDATE utilisateur SET mot_de_passe = :m WHERE id_utilisateur = :id')
                    ->execute(['m' => password_hash($nouveau, PASSWORD_DEFAULT), 'id' => $user['id']]);
                session_regenerate_id(true);
                Notification::envoyer($user['id'], 'securite', 'Votre mot de passe a été modifié. Ce n\'était pas vous ? Contactez l\'administration.', 'index.php?page=parametres');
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
                    return [null, ['Code incorrect : vérifiez l\'heure de votre téléphone et saisissez le code affiché maintenant.']];
                }
                $this->db->prepare('UPDATE utilisateur SET totp_secret = :s, totp_actif = 1 WHERE id_utilisateur = :id')
                    ->execute(['s' => $secret, 'id' => $user['id']]);
                unset($_SESSION['2fa_secret']);
                Notification::envoyer($user['id'], 'securite', 'Double authentification activée sur votre compte.', 'index.php?page=parametres');
                return ['Double authentification activée : le code vous sera demandé à chaque connexion.', []];

            case '2fa_desactiver':
                $stmt = $this->db->prepare('SELECT totp_secret FROM utilisateur WHERE id_utilisateur = :id');
                $stmt->execute(['id' => $user['id']]);
                $secret = (string) $stmt->fetchColumn();
                if ($secret === '' || !Totp::verifier($secret, input($_POST, 'code'))) {
                    return [null, ['Code incorrect : la double authentification reste active.']];
                }
                $this->db->prepare('UPDATE utilisateur SET totp_secret = NULL, totp_actif = 0 WHERE id_utilisateur = :id')
                    ->execute(['id' => $user['id']]);
                Notification::envoyer($user['id'], 'securite', 'Double authentification désactivée sur votre compte.', 'index.php?page=parametres');
                return ['Double authentification désactivée.', []];

            case 'cle_supprimer':
                $id = filter_var($_POST['id_cle'] ?? null, FILTER_VALIDATE_INT);
                if ($id) {
                    WebAuthn::supprimer($user['id'], $id);
                }
                return ['Clé d\'accès supprimée.', []];

            case 'visage_supprimer':
                Visage::supprimer($user['id']);
                Notification::envoyer($user['id'], 'securite', 'Face ID par caméra supprimé de votre compte.', 'index.php?page=parametres');
                return ['Face ID par caméra supprimé : votre empreinte de visage a été effacée.', []];

            case 'organisme':
                if ($user['role'] !== 'client') {
                    return [null, ['Seul un compte client peut devenir organisme.']];
                }
                $nom = input($_POST, 'nom_organisme');
                if (mb_strlen($nom) < 3 || mb_strlen($nom) > 120) {
                    return [null, ['Indiquez le nom de la municipalité ou de l\'association (3 à 120 caractères).']];
                }
                $this->db->prepare("UPDATE utilisateur SET organisme = 'demande', nom_organisme = :n WHERE id_utilisateur = :id AND organisme <> 'verifie'")
                    ->execute(['n' => $nom, 'id' => $user['id']]);
                Notification::envoyerAuxAdmins('info', 'Demande de statut organisme : ' . $nom, 'index.php?page=admin-organismes');
                return ['Demande envoyée : un administrateur va vérifier votre organisme.', []];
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

    // ==============================================================
    // BACK OFFICE : index.php?page=admin-affichage
    // ==============================================================

    /** Mêmes réglages d'affichage que la page « Paramètres » du site, avec une option en plus pour les tableaux */
    public function admin(): void
    {
        $this->requireAdmin();
        $this->page  = 'admin-affichage';
        $this->title = 'Affichage | Mahara Admin';

        $this->render('parametres', [
            'themes'       => self::THEMES,
            'tailles'      => self::TAILLES,
            'options'      => self::OPTIONS,
            'optionsAdmin' => self::OPTIONS_ADMIN,
        ]);
    }
}
