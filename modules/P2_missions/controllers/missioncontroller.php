
<?php

require_once __DIR__ . '/../models/Mission.php';

class MissionController
{
    private $missionModel;

    public function __construct($pdo)
    {
        $this->missionModel = new Mission($pdo);
    }

    // Afficher toutes les missions
    public function index()
    {
        return $this->missionModel->getAll();
    }

    // Afficher une mission précise
    public function show($id)
    {
        return $this->missionModel->getById($id);
    }

    // Rechercher des missions
    public function search($keyword)
    {
        return $this->missionModel->search($keyword);
    }

    // Publier une mission
    public function store($data)
    {
        return $this->missionModel->create($data);
    }
}
?>
