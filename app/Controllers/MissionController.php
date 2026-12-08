<?php
namespace App\Controllers;

use App\Models\Mission;
use PDOException;
class MissionController extends Controller
{
    private Mission $missionModel;

    public function __construct()
    {
        parent::__construct();
        $this->missionModel = new Mission();
    }

    /**
     * Afficher toutes les missions.
     */
    public function index(): void
    {
        $this->requireLogin('missions');

        try {
            $missions = $this->missionModel->getAll();
            $categories = $this->db
                ->query("SELECT id_categorie, nom FROM categorie ORDER BY nom")
                ->fetchAll();

            $this->renderFront('missions', [
                'missions' => $missions,
                'categories' => $categories
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());

            $this->renderFront('missions', [
                'missions' => [],
                'categories' => [],
                'erreur' => 'Impossible de charger les missions.'
            ]);
        }
    }

    /**
     * Afficher le formulaire de publication.
     */
    public function publier(): void
    {
        $this->requireLogin('publier-mission');

        $categories = $this->db
            ->query("SELECT id_categorie, nom FROM categorie ORDER BY nom")
            ->fetchAll();

        $this->renderFront('publier-mission', [
            'categories' => $categories
        ]);
    }

    /**
     * Enregistrer une nouvelle mission.
     */
    public function store(): void
    {
        $this->requireLogin('publier-mission');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        $this->verifierCsrf();

        $data = [
            'titre' => trim($_POST['titre'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'budget' => $_POST['budget'] ?? '',
            'delai_jours' => $_POST['delai_jours'] ?? '',
            'ville' => trim($_POST['ville'] ?? ''),
            'id_categorie' => $_POST['id_categorie'] ?? '',
            'id_client' => $_SESSION['user_id']
        ];

        if (
            $data['titre'] === '' ||
            $data['description'] === '' ||
            !is_numeric($data['budget']) ||
            (float) $data['budget'] <= 0 ||
            filter_var($data['delai_jours'], FILTER_VALIDATE_INT) === false ||
            (int) $data['delai_jours'] <= 0 ||
            filter_var($data['id_categorie'], FILTER_VALIDATE_INT) === false
        ) {
            $_SESSION['mission_erreur'] = 'Veuillez vérifier les champs du formulaire.';
            $this->redirect('publier-mission');
        }

        try {
            $this->missionModel->create($data);

            $_SESSION['mission_succes'] = 'Mission publiée avec succès.';
            $this->redirect('mes-missions');
        } catch (PDOException $e) {
            error_log($e->getMessage());

            $_SESSION['mission_erreur'] = 'Une erreur est survenue lors de la publication.';
            $this->redirect('publier-mission');
        }
    }

    /**
     * Afficher les missions publiées par le client connecté.
     */
    public function mesMissions(): void
    {
        $this->requireLogin('mes-missions');

        $sql = "SELECT m.*, c.nom AS nom_categorie,
                       COUNT(ca.id_candidature) AS nombre_candidatures
                FROM mission m
                LEFT JOIN categorie c ON c.id_categorie = m.id_categorie
                LEFT JOIN candidature ca ON ca.id_mission = m.id_mission
                WHERE m.id_client = :id_client
                GROUP BY m.id_mission
                ORDER BY m.date_publication DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id_client' => $_SESSION['user_id']
        ]);

        $missions = $stmt->fetchAll();

        $this->renderFront('mes-missions', [
            'missions' => $missions
        ]);
    }

    /**
     * Rechercher des missions.
     */
    public function search(): void
    {
        $this->requireLogin('missions');

        $keyword = trim($_GET['keyword'] ?? '');
        $missions = $this->missionModel->search($keyword);

        $this->renderFront('missions', [
            'missions' => $missions,
            'keyword' => $keyword
        ]);
    }

    /**
     * Afficher le détail d'une mission.
     */
    public function show(): void
    {
        $this->requireLogin('missions');

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            $this->redirect('missions');
        }

        $mission = $this->missionModel->getById($id);

        if (!$mission) {
            http_response_code(404);
            echo 'Mission introuvable.';
            return;
        }

        $this->renderFront('mission-detail', [
            'mission' => $mission
        ]);
    }

    /**
     * Enregistrer la candidature d'un étudiant à une mission.
     */
        /**
     * Afficher les candidatures reçues pour les missions du client connecté.
     */
    /**
 * Afficher les candidatures du freelancer connecté.
 */
public function mesCandidatures(): void
{
    AuthController::requireRole('etudiant');

    $sql = "
        SELECT
            ca.id_candidature,
            ca.message,
            ca.prix_propose,
            ca.statut AS statut_candidature,
            ca.date_candidature,
            m.id_mission,
            m.titre,
            m.ville,
            m.statut AS statut_mission,
            m.progression,
            u.nom AS nom_client,
            u.prenom AS prenom_client
        FROM candidature ca
        INNER JOIN mission m
            ON m.id_mission = ca.id_mission
        INNER JOIN utilisateur u
            ON u.id_utilisateur = m.id_client
        WHERE ca.id_etudiant = :id_etudiant
        ORDER BY ca.date_candidature DESC
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
        'id_etudiant' => (int) $_SESSION['user_id']
    ]);

    $candidatures = $stmt->fetchAll();

    $this->renderFront('mes-candidatures', [
        'candidatures' => $candidatures,
        'csrfToken' => $_SESSION['csrf_token'] ?? ''
    ]);
}
public function mettreAJourProgression(): void
{
    AuthController::requireRole('etudiant');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $this->redirect('mes-candidatures');
        return;
    }

    $this->verifierCsrf();

    $idMission = filter_input(INPUT_POST, 'id_mission', FILTER_VALIDATE_INT);
    $progression = filter_input(INPUT_POST, 'progression', FILTER_VALIDATE_INT);

    if (
        !$idMission ||
        $progression === false ||
        $progression === null ||
        $progression < 0 ||
        $progression > 100
    ) {
        $this->redirect('mes-candidatures');
        return;
    }

    $this->missionModel->updateProgression(
        (int) $idMission,
        (int) $_SESSION['user_id'],
        (int) $progression
    );

    $this->redirect('mes-candidatures');
}
    public function candidaturesRecues(): void
    {
        AuthController::requireRole('client');

        $sql = "
            SELECT
                ca.id_candidature,
                ca.message,
                ca.prix_propose,
                ca.statut AS statut_candidature,
                ca.date_candidature,
                u.id_utilisateur,
                u.nom,
                u.prenom,
                m.id_mission,
                m.titre AS titre_mission,
                m.budget
            FROM candidature ca
            INNER JOIN mission m
                ON m.id_mission = ca.id_mission
            INNER JOIN utilisateur u
                ON u.id_utilisateur = ca.id_etudiant
            WHERE m.id_client = :id_client
            ORDER BY ca.date_candidature DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id_client' => (int) $_SESSION['user_id']
        ]);

        $candidatures = $stmt->fetchAll();

        $this->renderFront('candidatures-recues', [
            'candidatures' => $candidatures
        ]);
    }
    /**
 * Accepter une candidature.
 */
public function accepterCandidature(): void
{
    AuthController::requireRole('client');
    $this->verifierCsrf();

    $idCandidature = (int) ($_POST['id_candidature'] ?? 0);

    if ($idCandidature <= 0) {
        $this->redirect('candidatures-recues');
        return;
    }

    $stmt = $this->db->prepare("
        UPDATE candidature ca
        INNER JOIN mission m ON m.id_mission = ca.id_mission
        SET ca.statut = 'acceptee'
        WHERE ca.id_candidature = :id
          AND m.id_client = :id_client
          AND ca.statut = 'en_attente'
    ");

    $stmt->execute([
        'id' => $idCandidature,
        'id_client' => (int) $_SESSION['user_id']
    ]);

    $this->redirect('candidatures-recues');
}

/**
 * Refuser une candidature.
 */
public function refuserCandidature(): void
{
    AuthController::requireRole('client');
    $this->verifierCsrf();

    $idCandidature = (int) ($_POST['id_candidature'] ?? 0);

    if ($idCandidature <= 0) {
        $this->redirect('candidatures-recues');
        return;
    }

    $stmt = $this->db->prepare("
        UPDATE candidature ca
        INNER JOIN mission m ON m.id_mission = ca.id_mission
        SET ca.statut = 'refusee'
        WHERE ca.id_candidature = :id
          AND m.id_client = :id_client
          AND ca.statut = 'en_attente'
    ");

    $stmt->execute([
        'id' => $idCandidature,
        'id_client' => (int) $_SESSION['user_id']
    ]);

    $this->redirect('candidatures-recues');
}
    public function postuler(): void
    {
        // Réserver cette action aux étudiants connectés.
        AuthController::requireRole('etudiant');

        // Accepter uniquement les formulaires POST.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('missions');
        }

        // Vérifier le jeton CSRF.
        $this->verifierCsrf();

        $idMission = filter_input(INPUT_POST, 'id_mission', FILTER_VALIDATE_INT);
        $message = trim($_POST['message'] ?? '');
        $prix = $_POST['prix_propose'] ?? '';

        // Vérifier les données reçues.
        if (!$idMission || $idMission <= 0 || $message === ''
            || !is_numeric($prix) || (float) $prix <= 0) {
            $this->redirect('missions');
        }

        // Vérifier que la mission existe et est ouverte.
        $stmt = $this->db->prepare(
            "SELECT id_mission, id_client
             FROM mission
             WHERE id_mission = :id AND statut = 'publiee'"
        );
        $stmt->execute(['id' => $idMission]);
        $mission = $stmt->fetch();

        if (!$mission) {
            http_response_code(404);
            exit('Mission introuvable ou non disponible.');
        }

        // Empêcher le client de postuler à sa propre mission.
        if ((int) $mission['id_client'] === (int) $_SESSION['user_id']) {
            http_response_code(403);
            exit('Vous ne pouvez pas postuler à votre propre mission.');
        }

        // Enregistrer la candidature.
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO candidature
                    (message, prix_propose, id_etudiant, id_mission)
                 VALUES
                    (:message, :prix, :id_etudiant, :id_mission)"
            );

            $stmt->execute([
                'message' => $message,
                'prix' => (float) $prix,
                'id_etudiant' => (int) $_SESSION['user_id'],
                'id_mission' => $idMission
            ]);

            $this->redirect('mission-detail', ['id' => $idMission]);

        } catch (PDOException $e) {
            // Le code SQL 23000 correspond notamment à une candidature en double.
            if ($e->getCode() === '23000') {
                exit('Vous avez déjà postulé à cette mission.');
            }

            error_log($e->getMessage());
            http_response_code(500);
            exit('Une erreur est survenue lors de l’enregistrement de votre candidature.');
        }
    }

}
