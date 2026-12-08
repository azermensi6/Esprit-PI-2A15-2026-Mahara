<?php

namespace App\Controllers;

use App\Models\Utilisateur;
use Database;

/**
 * Authentification : inscription, connexion, déconnexion, session, rôles et jeton CSRF.
 * Toute la logique (SQL préparé, hachage, validation, session) est ici, jamais dans le modèle ni la vue.
 */
class AuthController extends Controller
{
    /** Rôles qu'on peut choisir à l'inscription : jamais « admin » (pas d'auto-promotion) */
    public const ROLES_INSCRIPTION = ['etudiant' => 'Étudiant freelance', 'client' => 'Client', 'recruteur' => 'Recruteur'];

    /** Longueur minimale d'un mot de passe */
    public const MDP_MIN = 8;

    // ==============================================================
    // ÉTAT DE LA SESSION ET CONTRÔLE DES RÔLES
    // ==============================================================

    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function hasRole(string $role): bool
    {
        return self::isAuthenticated() && ($_SESSION['role'] ?? null) === $role;
    }

    /**
     * Arrête la page si personne n'est connecté (redirection vers la connexion).
     * Relit aussi le compte dans la base à CHAQUE page protégée :
     * un compte supprimé ou suspendu est déconnecté, un changement de rôle est pris en compte.
     */
    public static function requireAuth(string $retour = 'accueil', string $pageConnexion = 'connexion', array $params = []): void
    {
        if (self::isAuthenticated()) {
            $stmt = Database::getConnexion()->prepare('SELECT * FROM utilisateur WHERE id_utilisateur = :id LIMIT 1');
            $stmt->execute(['id' => (int) $_SESSION['user_id']]);
            $row = $stmt->fetch();

            if ($row && $row['statut'] !== 'suspendu') {
                self::remplirSession(Utilisateur::fromArray($row));
                return;
            }
            self::detruireSession();
            session_start();
        }
        // Les paramètres utiles (mission choisie, recherche…) suivent jusqu'à la connexion puis au retour
        header('Location: index.php?' . http_build_query(['page' => $pageConnexion, 'redirect' => $retour] + safeRedirectParams($params)));
        exit;
    }

    /** Arrête la page si l'utilisateur n'a pas le rôle exigé (erreur HTTP 403) */
    public static function requireRole(string $role): void
    {
        self::requireAuth('accueil', $role === 'admin' ? 'signin' : 'connexion');

        if (($_SESSION['role'] ?? null) !== $role) {
            http_response_code(403);
            die('Accès refusé : vous n\'avez pas les droits nécessaires. <a href="index.php">Retour au site</a>');
        }
    }

    // ==============================================================
    // CSRF : un jeton unique par session, vérifié à chaque envoi de formulaire
    // ==============================================================

    public static function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrfToken(mixed $token): bool
    {
        if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);   // comparaison à temps constant
    }

    // ==============================================================
    // ACCÈS AUX DONNÉES (requêtes préparées : protection contre l'injection SQL)
    // ==============================================================

    public function findByEmail(string $email): ?Utilisateur
    {
        $stmt = $this->db->prepare('SELECT * FROM utilisateur WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        return $row ? Utilisateur::fromArray($row) : null;
    }

    public function findById(int $id): ?Utilisateur
    {
        $stmt = $this->db->prepare('SELECT * FROM utilisateur WHERE id_utilisateur = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? Utilisateur::fromArray($row) : null;
    }

    /** Règle métier : l'email est-il déjà utilisé par un autre compte ? */
    public function emailExiste(string $email, int $exceptId = 0): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id_utilisateur FROM utilisateur WHERE email = :email AND id_utilisateur <> :id LIMIT 1'
        );
        $stmt->execute(['email' => $email, 'id' => $exceptId]);
        return (bool) $stmt->fetch();
    }

    /** Insère un utilisateur : le mot de passe de l'objet doit déjà être haché */
    public function insertUser(Utilisateur $user): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, telephone, role, statut, type_client, nom_entreprise, identifiant_fiscal)
             VALUES (:nom, :prenom, :email, :mdp, :telephone, :role, :statut, :type_client, :nom_entreprise, :identifiant_fiscal)'
        );
        return $stmt->execute([
            'nom'       => $user->getNom(),
            'prenom'    => $user->getPrenom(),
            'email'     => $user->getEmail(),
            'mdp'       => $user->getMotDePasse(),
            'telephone' => $user->getTelephone() !== '' ? $user->getTelephone() : null,
            'role'      => $user->getRole(),
            'statut'    => $user->getStatut(),
            'type_client' => $user->getTypeClient(),
            'nom_entreprise' => $user->getNomEntreprise(),
            'identifiant_fiscal' => $user->getIdentifiantFiscal(),
        ]);
    }

    /**
     * Validation commune (inscription, profil, back office) : renvoie [champ => message].
     * $d : nom, prenom, email, telephone (8 chiffres, facultatif).
     */
    public function validerIdentite(array $d, int $exceptId = 0): array
    {
        $errors = [];
        // 2 à 50 caractères, commence par une lettre (le client peut écrire le nom de son commerce)
        $nomValide = '/^\p{L}[\p{L}\p{N} \'.&-]{1,49}$/u';

        if ($d['nom'] === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (!preg_match($nomValide, $d['nom'])) {
            $errors['nom'] = 'Le nom doit contenir 2 à 50 caractères et commencer par une lettre.';
        }
        if ($d['prenom'] === '') {
            $errors['prenom'] = 'Le prénom est obligatoire.';
        } elseif (!preg_match($nomValide, $d['prenom'])) {
            $errors['prenom'] = 'Le prénom doit contenir 2 à 50 caractères et commencer par une lettre.';
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 100) {
            $errors['email'] = 'Adresse email invalide.';
        } elseif ($this->emailExiste($d['email'], $exceptId)) {
            $errors['email'] = 'Un compte existe déjà avec cet email.';
        }
        if ($d['telephone'] !== '' && !preg_match('/^[0-9]{8}$/', $d['telephone'])) {
            $errors['telephone'] = 'Le téléphone doit contenir exactement 8 chiffres.';
        }
        return $errors;
    }

    // ==============================================================
    // INSCRIPTION
    // ==============================================================

    /** Renvoie la liste des erreurs (tableau vide = compte créé) */
    public function register(array $post): array
    {
        if (!self::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide. Réessaie.'];
        }

        $d = [
            'role'      => input($post, 'role'),
            'type_client' => input($post, 'type_client'),
            'nom_entreprise' => trim(input($post, 'nom_entreprise')),
            'identifiant_fiscal' => trim(input($post, 'identifiant_fiscal')),
            'nom'       => input($post, 'nom'),
            'prenom'    => input($post, 'prenom'),
            'email'     => input($post, 'email'),
            'telephone' => str_replace(' ', '', input($post, 'telephone')),
        ];
        $password        = input($post, 'mot_de_passe', false);
        $passwordConfirm = input($post, 'confirmation', false);

        $errors = [];
        if (!isset(self::ROLES_INSCRIPTION[$d['role']])) {
            $errors[] = 'Type de compte invalide.';
        }
        if ($d['role'] === 'client') {
            if (!in_array($d['type_client'], ['particulier','entreprise'], true)) $errors[]='Choisissez un profil client particulier ou entreprise.';
            if ($d['type_client'] === 'entreprise' && (mb_strlen($d['nom_entreprise'])<2 || mb_strlen($d['nom_entreprise'])>150)) $errors[]='Le nom de l’entreprise doit contenir entre 2 et 150 caractères.';
            if ($d['identifiant_fiscal'] !== '' && !preg_match('/^[\p{L}\p{N} .\/-]{3,80}$/u',$d['identifiant_fiscal'])) $errors[]='Identifiant fiscal invalide.';
        }
        $errors = array_merge($errors, array_values($this->validerIdentite($d)));
        if (mb_strlen($password) < self::MDP_MIN) {
            $errors[] = 'Le mot de passe doit contenir au moins ' . self::MDP_MIN . ' caractères.';
        }
        if ($password !== $passwordConfirm) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        }
        if ($errors !== []) {
            return $errors;
        }

        // Construction de l'entité : mot de passe haché (bcrypt), rôle choisi parmi les rôles autorisés
        $user = new Utilisateur();
        $user->setNom($d['nom']);
        $user->setPrenom($d['prenom']);
        $user->setEmail($d['email']);
        $user->setTelephone($d['telephone']);
        $user->setRole($d['role']);
        $user->setStatut('en_attente');                       // l'admin validera le compte
        if($d['role']==='client'){$user->setTypeClient($d['type_client']);$user->setNomEntreprise($d['type_client']==='entreprise'?$d['nom_entreprise']:null);$user->setIdentifiantFiscal($d['identifiant_fiscal']!==''?$d['identifiant_fiscal']:null);}
        $user->setMotDePasse(password_hash($password, PASSWORD_DEFAULT));

        if (!$this->insertUser($user)) {
            $errors[] = 'Une erreur est survenue lors de la création du compte.';
        }
        return $errors;
    }

    // ==============================================================
    // CONNEXION / DÉCONNEXION
    // ==============================================================

    /** Renvoie la liste des erreurs (tableau vide = connecté) */
    public function login(array $post): array
    {
        if (!self::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide. Réessaie.'];
        }

        $email    = input($post, 'email');
        $password = input($post, 'mot_de_passe', false);

        if ($email === '' || $password === '') {
            return ['Saisis ton email et ton mot de passe.'];
        }

        $email = mb_strtolower(trim($email));
        $source = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: 'unknown';
        if (\App\Models\LoginRateLimit::bloquee($email, $source)) {
            return ['Email ou mot de passe incorrect.'];
        }

        $user = $this->findByEmail($email);

        // Message volontairement général : on ne révèle jamais si c'est l'email ou le mot de passe qui est faux
        if (!$user || !password_verify($password, $user->getMotDePasse())) {
            \App\Models\LoginRateLimit::echec($email, $source);
            return ['Email ou mot de passe incorrect.'];
        }
        \App\Models\LoginRateLimit::reussite($email, $source);
        if ($user->getStatut() === 'suspendu') {
            return ['Ce compte est suspendu. Contacte l\'administration.'];
        }

        // Nouvel identifiant de session : protège contre la fixation de session
        session_regenerate_id(true);
        self::remplirSession($user);

        return [];
    }

    public function logout(): void
    {
        self::detruireSession();
    }

    /** Copie dans la session les informations utiles (jamais le mot de passe) */
    private static function remplirSession(Utilisateur $user): void
    {
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['nom']     = $user->getNom();
        $_SESSION['prenom']  = $user->getPrenom();
        $_SESSION['email']   = $user->getEmail();
        $_SESSION['role']    = $user->getRole();   // le rôle vient de la base, jamais du formulaire
    }

    /** Vide la session, supprime le cookie PHPSESSID et le fichier de session sur le serveur */
    private static function detruireSession(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    /** Après connexion : l'admin va au back office, les autres au front office */
    private function redirigerSelonRole(string $retour, array $params = []): never
    {
        if (self::hasRole('admin')) {
            $this->redirect('dashboard');
        }
        $this->redirect($retour, $retour === 'accueil' ? [] : $params);
    }

    // ==============================================================
    // PAGES (appelées par le routeur)
    // ==============================================================

    /** index.php?page=connexion */
    public function connexion(): void
    {
        $redirect = safeRedirectPage(input($_POST, 'redirect') ?: input($_GET, 'redirect') ?: null);
        // Paramètres de la page de retour (q, id, id_mission), relus depuis le formulaire après envoi
        $retourSource = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['retour'] ?? []) : $_GET;
        $retourParams = safeRedirectParams(is_array($retourSource) ? $retourSource : []);

        if (self::isAuthenticated()) {
            $this->redirigerSelonRole($redirect, $retourParams);
        }

        $errors = [];
        $email  = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email  = input($_POST, 'email');
            $errors = $this->login($_POST);
            if ($errors === []) {
                $this->redirigerSelonRole($redirect, $retourParams);
            }
        } elseif (isset($_GET['redirect']) && !isset($_GET['registered'])) {
            $errors[] = 'Connecte-toi ou crée un compte pour accéder à cette page.';
        }

        $this->renderFront('connexion', [
            'errors'     => $errors,
            'email'      => $email,
            'redirect'   => $redirect,
            'retourParams' => $retourParams,
            'registered' => isset($_GET['registered']),
            'verificationSent' => input($_GET, 'verification_sent') === '1',
        ]);
    }

    /** index.php?page=inscription */
    public function inscription(): void
    {
        if (self::isAuthenticated()) {
            $this->redirigerSelonRole('accueil');
        }

        $errors = [];
        $old    = ['role' => 'etudiant', 'nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '', 'type_client'=>'', 'nom_entreprise'=>'', 'identifiant_fiscal'=>''];

        // Lien de l'accueil « Je suis client » -> index.php?page=inscription&role=client : type de compte présélectionné
        if (isset(self::ROLES_INSCRIPTION[input($_GET, 'role')])) {
            $old['role'] = input($_GET, 'role');
        }

        // Page à ouvrir après la première connexion (ex : la mission sur laquelle le visiteur a cliqué « Postuler »)
        $redirect     = safeRedirectPage(input($_POST, 'redirect') ?: input($_GET, 'redirect') ?: null);
        $retourSource = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['retour'] ?? []) : $_GET;
        $retourParams = safeRedirectParams(is_array($retourSource) ? $retourSource : []);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($old as $champ => $_) {
                $old[$champ] = input($_POST, $champ);
            }
            $errors = $this->register($_POST);
            if ($errors === []) {
                $registeredUser=$this->db->prepare('SELECT id_utilisateur FROM utilisateur WHERE email=:email');
                $registeredUser->execute(['email'=>$old['email']]);
                $newUserId=(int)$registeredUser->fetchColumn();
                $verificationStatus=$newUserId ? \App\Models\EmailVerification::demander($newUserId) : 'config';
                $suite = $redirect !== 'accueil' ? ['redirect' => $redirect] + $retourParams : [];
                $this->redirect('connexion', ['registered' => 1, 'verification_sent' => $verificationStatus === 'sent' ? 1 : 0] + $suite);
            }
        }

        $this->renderFront('inscription', [
            'errors' => $errors,
            'old'    => $old,
            'roles'  => self::ROLES_INSCRIPTION,
            'redirect'     => $redirect,
            'retourParams' => $retourParams,
            'mdpMin' => self::MDP_MIN,
        ]);
    }

    /** index.php?page=signin : connexion au back office (même logique, présentation admin) */
    public function signin(): void
    {
        $this->page  = 'signin';
        $this->title = 'Connexion | Mahara Admin';

        if (self::isAuthenticated()) {
            $this->redirigerSelonRole('accueil');
        }

        $errors = [];
        $email  = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email  = input($_POST, 'email');
            $errors = $this->login($_POST);
            if ($errors === []) {
                $this->redirigerSelonRole('accueil');
            }
        }

        $this->renderStandalone('signin', ['errors' => $errors, 'email' => $email]);
    }

    /** index.php?page=deconnexion */
    public function deconnexion(): void
    {
        $this->logout();
        header('Location: index.php?page=connexion');
        exit;
    }

    /** Demande publique de réinitialisation, avec réponse identique pour éviter l'énumération des comptes. */
    public function motDePasseOublie(): void
    {
        if (self::isAuthenticated()) $this->redirigerSelonRole('accueil');
        $message = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!self::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $message = 'Jeton de sécurité invalide. Recharge la page puis réessaie.';
            } else {
                \App\Models\PasswordReset::demander(input($_POST, 'email'));
                $message = 'Si cette adresse correspond à un compte, un lien de réinitialisation sera envoyé.';
            }
        }
        $this->renderFront('mot-de-passe-oublie', ['message' => $message]);
    }

    /** Confirmation publique du jeton et remplacement du mot de passe. */
    public function reinitialiserMotDePasse(): void
    {
        if (self::isAuthenticated()) $this->redirigerSelonRole('accueil');
        $token = input($_GET, 'token');
        $errors = [];
        $done = false;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = input($_POST, 'token');
            if (!self::verifyCsrfToken($_POST['csrf_token'] ?? null)) $errors[] = 'Jeton de sécurité invalide.';
            $password = input($_POST, 'mot_de_passe', false);
            if (mb_strlen($password) < self::MDP_MIN) $errors[] = 'Le mot de passe doit contenir au moins ' . self::MDP_MIN . ' caractères.';
            if ($password !== input($_POST, 'confirmation', false)) $errors[] = 'Les mots de passe ne correspondent pas.';
            if ($errors === []) $done = \App\Models\PasswordReset::confirmer($token, $password);
            if (!$done && $errors === []) $errors[] = 'Lien invalide, expiré ou déjà utilisé. Demande un nouveau lien.';
        }
        $valid = \App\Models\PasswordReset::estValide($token);
        $this->renderFront('reinitialiser-mot-de-passe', ['errors' => $errors, 'valid' => $valid, 'done' => $done, 'token' => $token]);
    }
}
