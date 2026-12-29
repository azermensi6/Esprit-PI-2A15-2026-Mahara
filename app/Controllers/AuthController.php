<?php

namespace App\Controllers;

use App\Models\Notification;
use App\Models\Securite;
use App\Models\Totp;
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
            'INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, telephone, role, statut)
             VALUES (:nom, :prenom, :email, :mdp, :telephone, :role, :statut)'
        );
        return $stmt->execute([
            'nom'       => $user->getNom(),
            'prenom'    => $user->getPrenom(),
            'email'     => $user->getEmail(),
            'mdp'       => $user->getMotDePasse(),
            'telephone' => $user->getTelephone() !== '' ? $user->getTelephone() : null,
            'role'      => $user->getRole(),
            'statut'    => $user->getStatut(),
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
            return ['Jeton de sécurité invalide. Réessayez.'];
        }
        // Métier avancé · détecteur d'humain : champ piège + temps minimum + captcha image
        if (Securite::estRobot('inscription', $post)) {
            return ['Envoi refusé : le formulaire a été rempli trop vite. Réessayez.'];
        }
        if (!Securite::verifierCaptcha(input($post, 'captcha'))) {
            return ['Le code de vérification (captcha) est incorrect. Un nouveau code vous a été proposé.'];
        }

        $d = [
            'role'      => input($post, 'role'),
            'nom'       => majusculeNom(input($post, 'nom')),      // « esra » -> « Esra »
            'prenom'    => majusculeNom(input($post, 'prenom')),
            'email'     => input($post, 'email'),
            'telephone' => str_replace(' ', '', input($post, 'telephone')),
        ];
        $password        = input($post, 'mot_de_passe', false);
        $passwordConfirm = input($post, 'confirmation', false);

        $errors = [];
        if (!isset(self::ROLES_INSCRIPTION[$d['role']])) {
            $errors[] = 'Type de compte invalide.';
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
        $user->setMotDePasse(password_hash($password, PASSWORD_DEFAULT));

        if (!$this->insertUser($user)) {
            $errors[] = 'Une erreur est survenue lors de la création du compte.';
        } else {
            Notification::envoyerAuxAdmins('info', 'Nouveau compte à valider : ' . $d['prenom'] . ' ' . $d['nom'] . ' (' . $d['role'] . ')',
                'index.php?page=admin-utilisateurs&statut=en_attente');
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
            return ['Jeton de sécurité invalide. Réessayez.'];
        }

        $email    = input($post, 'email');
        $password = input($post, 'mot_de_passe', false);

        if ($email === '' || $password === '') {
            return ['Saisissez votre email et votre mot de passe.'];
        }

        // Anti force brute : blocage 15 minutes après 8 échecs. Le captcha n'est demandé que si le formulaire
        // l'affiche (ouvert depuis le lien « Mot de passe oublié »).
        $echecs = Securite::echecsRecents($email);
        if ($echecs >= Securite::ECHECS_AVANT_BLOCAGE) {
            return ['Trop de tentatives échouées : réessayez dans ' . Securite::FENETRE_MINUTES . ' minutes.'];
        }
        if (!empty($post['captcha_requis']) && !Securite::verifierCaptcha(input($post, 'captcha'))) {
            return ['Recopiez le code de vérification (captcha) pour continuer.'];
        }

        $user = $this->findByEmail($email);

        // Message volontairement général : on ne révèle jamais si c'est l'email ou le mot de passe qui est faux
        if (!$user || !password_verify($password, $user->getMotDePasse())) {
            Securite::enregistrerEchec($email);
            return ['Email ou mot de passe incorrect.'];
        }
        if ($user->getStatut() === 'suspendu') {
            return ['Ce compte est suspendu. Contactez l\'administration.'];
        }
        Securite::effacerEchecs($email);
        $this->ouvrirSession($user);
        return [];
    }

    /**
     * Après une identification réussie (mot de passe OU Face ID caméra) : si la double authentification est activée,
     * le code à 6 chiffres est demandé avant d'ouvrir la session ; sinon la session s'ouvre.
     * Renvoie true si le code 2FA est maintenant attendu.
     */
    public function ouvrirSession(Utilisateur $user): bool
    {
        try {
            $stmt = $this->db->prepare('SELECT totp_actif FROM utilisateur WHERE id_utilisateur = :id');
            $stmt->execute(['id' => $user->getId()]);
            $deuxFacteurs = (int) $stmt->fetchColumn() === 1;
        } catch (\PDOException) {
            $deuxFacteurs = false;                                   // base pas encore mise à jour (admin-migrations)
        }
        if ($deuxFacteurs) {
            session_regenerate_id(true);
            $_SESSION['2fa_en_attente'] = ['id' => $user->getId(), 'temps' => time(), 'essais' => 0];
            return true;
        }

        // Nouvel identifiant de session : protège contre la fixation de session
        session_regenerate_id(true);
        self::remplirSession($user);
        $_SESSION['animation_connexion'] = true;            // animation d'accueil sur la page suivante (une seule fois)
        return false;
    }

    /** Adresse où envoyer le membre après la connexion (l'admin va au back office) */
    public static function pageApresConnexion(string $retour, array $params = []): string
    {
        if (isset($_SESSION['2fa_en_attente'])) {
            return 'index.php?' . http_build_query(['page' => 'double-authentification', 'redirect' => $retour] + $params);
        }
        if (self::hasRole('admin')) {
            return 'index.php?page=dashboard';
        }
        return 'index.php?' . http_build_query(['page' => $retour] + ($retour === 'accueil' ? [] : $params));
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
        autoriserService('visage');                                // Face ID par caméra (face-api sur jsDelivr)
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
            if ($errors === [] && isset($_SESSION['2fa_en_attente'])) {
                $this->redirect('double-authentification', ['redirect' => $redirect] + $retourParams);
            }
            if ($errors === []) {
                $this->redirigerSelonRole($redirect, $retourParams);
            }
        } elseif (isset($_GET['redirect']) && !isset($_GET['registered'])) {
            $errors[] = 'Connectez-vous ou créez un compte pour accéder à cette page.';
        }

        $this->renderFront('connexion', [
            'captcha'    => isset($_GET['oubli']) || !empty($_POST['captcha_requis']),
            'errors'     => $errors,
            'email'      => $email,
            'redirect'   => $redirect,
            'retourParams' => $retourParams,
            'registered' => isset($_GET['registered']),
        ]);
    }

    /** index.php?page=inscription */
    public function inscription(): void
    {
        if (self::isAuthenticated()) {
            $this->redirigerSelonRole('accueil');
        }

        $errors = [];
        $old    = ['role' => 'etudiant', 'nom' => '', 'prenom' => '', 'email' => '', 'telephone' => ''];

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
                $suite = $redirect !== 'accueil' ? ['redirect' => $redirect] + $retourParams : [];
                $this->redirect('connexion', ['registered' => 1] + $suite);
            }
        }

        Securite::marquerFormulaire('inscription');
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
            if ($errors === [] && isset($_SESSION['2fa_en_attente'])) {
                $this->redirect('double-authentification');
            }
            if ($errors === []) {
                $this->redirigerSelonRole('accueil');
            }
        }

        $this->renderStandalone('signin', [
            'errors'  => $errors,
            'email'   => $email,
            'captcha' => false,
        ]);
    }

    /**
     * index.php?page=double-authentification : 2e étape de connexion (code Google Authenticator).
     * Le mot de passe a déjà été vérifié ; la session n'est ouverte qu'avec le bon code (5 essais, 5 minutes).
     */
    public function doubleAuthentification(): void
    {
        $attente  = $_SESSION['2fa_en_attente'] ?? null;
        $redirect = safeRedirectPage(input($_POST, 'redirect') ?: input($_GET, 'redirect') ?: null);
        $retourSource = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['retour'] ?? []) : $_GET;
        $retourParams = safeRedirectParams(is_array($retourSource) ? $retourSource : []);

        if (!$attente || time() - $attente['temps'] > 300 || $attente['essais'] >= 5) {
            unset($_SESSION['2fa_en_attente']);
            setFlash('danger', 'La vérification a expiré : reconnectez-vous.');
            $this->redirect('connexion');
        }

        $erreur = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $stmt = $this->db->prepare('SELECT * FROM utilisateur WHERE id_utilisateur = :id');
            $stmt->execute(['id' => $attente['id']]);
            $row = $stmt->fetch();
            if ($row && $row['totp_secret'] && Totp::verifier($row['totp_secret'], input($_POST, 'code'))) {
                unset($_SESSION['2fa_en_attente']);
                session_regenerate_id(true);
                self::remplirSession(Utilisateur::fromArray($row));
                $_SESSION['animation_connexion'] = true;
                $this->redirigerSelonRole($redirect, $retourParams);
            }
            $_SESSION['2fa_en_attente']['essais']++;
            $erreur = 'Code incorrect. Il vous reste ' . max(0, 5 - $_SESSION['2fa_en_attente']['essais']) . ' essai(s).';
        }

        $this->renderFront('double-authentification', [
            'erreur'       => $erreur,
            'redirect'     => $redirect,
            'retourParams' => $retourParams,
        ]);
    }

    /** index.php?page=captcha : image du code de vérification (détecteur d'humain) */
    public function captcha(): void
    {
        Securite::envoyerImageCaptcha();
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
        // Plus d'envoi de lien : « Mot de passe oublié ? » ouvre la connexion avec le captcha.
        header('Location: index.php?page=connexion&oubli=1');
        exit;
        if (self::isAuthenticated()) $this->redirigerSelonRole('accueil');
        $message = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!self::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $message = 'Jeton de sécurité invalide. Rechargez la page puis réessayez.';
            } elseif (!Securite::verifierCaptcha(input($_POST, 'captcha'))) {
                $message = 'Recopiez le code de vérification (captcha) pour continuer.';
            } else {
                \App\Models\PasswordReset::demander(input($_POST, 'email'));
                $message = 'Si cette adresse correspond à un compte, un lien de réinitialisation sera envoyé.';
            }
        }
        $this->renderFront('mot-de-passe-oublie', ['message' => $message, 'captcha' => true]);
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
