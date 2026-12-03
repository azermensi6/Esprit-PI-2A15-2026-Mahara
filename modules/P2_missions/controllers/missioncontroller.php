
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

    // Afficher toutes les missions
    public function index(): void
    {
        $this->requireLogin('missions');

        try {
            $missions = $this->missionModel->getAll();

            $this->renderFront('missions', [
                'missions' => $missions
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());

            $this->renderFront('missions', [
                'missions' => [],
                'erreur' => 'Impossible de charger les missions.'
            ]);
        }
    }

    // Afficher une mission précise
    public function show(): void
    {
        $this->requireLogin('missions');

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            $this->redirect('index.php?page=missions');
            return;
        }

        $mission = $this->missionModel->getById($id);

        if (!$mission) {
            http_response_code(404);
            $this->renderFront('404');
            return;
        }

        $this->renderFront('mission-detail', [
            'mission' => $mission
        ]);
    }

    // Rechercher des missions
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

    // Afficher le formulaire de publication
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

    // Enregistrer une nouvelle mission
    public function store(): void
    {
        $this->requireLogin('publier-mission');
        $this->verifierCsrf();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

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
            $_SESSION['mission_erreur'] = 'Veuillez vérifier les champs.';
            $this->redirect('index.php?page=publier-mission');
            return;
        }

        try {
            $this->missionModel->create($data);

            $_SESSION['mission_succes'] = 'Mission publiée avec succès.';
            $this->redirect('index.php?page=mes-missions');
        } catch (PDOException $e) {
            error_log($e->getMessage());

            $_SESSION['mission_erreur'] = 'Erreur lors de la publication.';
            $this->redirect('index.php?page=publier-mission');
        }
    }
}
