<?php

namespace App\Controllers;

use Database;
use PDO;

/**
 * Contrôleur de base : connexion à la base ($this->db) et affichage des vues.
 * Chaque contrôleur hérite de cette classe.
 */
abstract class Controller
{
    /** Connexion PDO partagée (Singleton de config/database.php) */
    protected PDO $db;

    /** Clé de la page courante, utilisée par la navbar / sidebar pour l'état actif */
    protected string $page = 'dashboard';

    /** Titre affiché dans <title> (back office) */
    protected string $title = 'Mahara Admin';

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /**
     * Back office : rend une vue (app/Views/back/pages/{$view}.php) dans le layout commun.
     * Filet de sécurité : aucune page du back office ne s'affiche sans le rôle admin.
     */
    protected function render(string $view, array $data = [], ?string $scriptsView = null): void
    {
        AuthController::requireRole('admin');

        $data['csrfToken'] = AuthController::getCsrfToken();
        $content      = $this->capture(__DIR__ . '/../Views/back/pages/' . $view . '.php', $data);
        $extraScripts = $scriptsView
            ? $this->capture(__DIR__ . '/../Views/back/pages/' . $scriptsView . '.php', $data)
            : '';

        $title       = $this->title;
        $currentPage = $this->page;
        $aTraiter    = $this->elementsATraiter();

        require_once __DIR__ . '/../Views/back/layout.php';
    }

    /** Pastilles du menu du back office : nombre d'éléments en attente par page */
    private function elementsATraiter(): array
    {
        // Une table absente (ex : verification_etudiant pas encore importée) donne 0 au lieu de bloquer tout le back office
        $compter = function (string $sql): int {
            try {
                return (int) $this->db->query($sql)->fetchColumn();
            } catch (\PDOException $e) {
                return 0;
            }
        };
        $pastilles = [
            'admin-utilisateurs' => $compter("SELECT COUNT(*) FROM utilisateur WHERE statut = 'en_attente'"),
            'admin-reclamations' => $compter("SELECT COUNT(*) FROM reclamation WHERE statut = 'en_attente'"),
            'admin-entreprises'  => $compter("SELECT COUNT(*) FROM entreprise WHERE statut = 'en_attente'"),
            'admin-candidatures' => $compter("SELECT COUNT(*) FROM candidature c LEFT JOIN paiement p ON p.id_candidature = c.id_candidature
                                              WHERE c.statut = 'acceptee' AND p.id_paiement IS NULL"),
            'admin-paiements'    => $compter("SELECT COUNT(*) FROM paiement WHERE statut = 'bloque'"),
            'admin-remboursements' => $compter("SELECT COUNT(*) FROM remboursement WHERE statut = 'demande'"),   // P4
            'admin-verifications' => $compter("SELECT COUNT(*) FROM verification_etudiant WHERE statut = 'en_attente'"),
        ];
        $pastilles['admin-organismes'] = $compter("SELECT COUNT(*) FROM utilisateur WHERE organisme = 'demande'");   // métiers avancés
        return $pastilles;
    }

    /** Back office : page complète sans layout (ex : connexion admin) */
    protected function renderStandalone(string $view, array $data = []): void
    {
        $data['csrfToken'] = AuthController::getCsrfToken();
        extract($data);
        $title       = $this->title;
        $currentPage = $this->page;
        require_once __DIR__ . '/../Views/back/pages/' . $view . '.php';
    }

    /**
     * Front office : la page (app/Views/front/{$view}.php) assemble elle-même
     * ses includes (head, spinner, navbar, footer, scripts).
     * Le jeton CSRF est transmis à toutes les vues : $csrfToken.
     */
    protected function renderFront(string $view, array $data = []): void
    {
        $data['csrfToken'] = AuthController::getCsrfToken();
        extract($data);
        require_once __DIR__ . '/../Views/front/' . $view . '.php';
    }

    /** Front office : réservé aux utilisateurs connectés (raccourci vers AuthController::requireAuth) */
    protected function requireLogin(string $page, array $params = []): void
    {
        AuthController::requireAuth($page, 'connexion', $params);
    }

    /**
     * Front office : page réservée à certains rôles (ex : ['client']).
     * Connecté avec un autre rôle -> retour à l'accueil avec un message (pas de page blanche).
     */
    protected function requireFrontRole(array $roles, string $page, array $params = []): void
    {
        AuthController::requireAuth($page, 'connexion', $params);
        if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
            setFlash('danger', 'Cette page n\'est pas disponible pour votre type de compte.');
            $this->redirect('accueil');
        }
    }

    /** Back office : réservé aux administrateurs. À appeler AVANT tout traitement. */
    protected function requireAdmin(): void
    {
        AuthController::requireRole('admin');
    }

    /**
     * CSRF : arrête la requête si le jeton du formulaire est absent ou faux (erreur 403).
     * À appeler au début de chaque traitement d'un formulaire envoyé en POST.
     */
    protected function verifierCsrf(): void
    {
        if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Jeton de sécurité invalide : rechargez la page du formulaire puis réessayez. <a href="index.php">Retour au site</a>');
        }
    }

    /** Redirige vers index.php?page=$page (avec d'éventuels paramètres) et arrête le script */
    protected function redirect(string $page, array $params = []): never
    {
        header('Location: index.php?' . http_build_query(['page' => $page] + $params));
        exit;
    }

    /** Exécute une vue et renvoie son HTML sous forme de texte (ob_start / ob_get_clean) */
    protected function capture(string $file, array $data = []): string
    {
        extract($data);
        ob_start();
        require $file;
        return ob_get_clean();
    }
}
