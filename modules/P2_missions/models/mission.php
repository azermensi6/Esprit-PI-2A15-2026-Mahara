
<?php

require_once __DIR__ . '/../../../config/database.php';

class Mission
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    // Afficher toutes les missions
    public function getAll()
    {
        $sql = "SELECT mission.*, categorie.nom AS nom_categorie
                FROM mission
                INNER JOIN categorie
                ON mission.id_categorie = categorie.id_categorie
                ORDER BY mission.date_publication DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Afficher une mission par son identifiant
    public function getById($id)
    {
        $sql = "SELECT * FROM mission
                WHERE id_mission = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Rechercher des missions
    public function search($keyword)
    {
        $sql = "SELECT * FROM mission
                WHERE titre LIKE :keyword
                OR description LIKE :keyword";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'keyword' => '%' . $keyword . '%'
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Publier une mission
    public function create($data)
    {
        $sql = "INSERT INTO mission
                (titre, description, budget, delai_jours,
                 ville, id_categorie, id_client)
                VALUES
                (:titre, :description, :budget, :delai_jours,
                 :ville, :id_categorie, :id_client)";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'titre' => $data['titre'],
            'description' => $data['description'],
            'budget' => $data['budget'],
            'delai_jours' => $data['delai_jours'],
            'ville' => $data['ville'],
            'id_categorie' => $data['id_categorie'],
            'id_client' => $data['id_client']
        ]);
    }
}
?>
