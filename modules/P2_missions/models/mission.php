
<?php

namespace App\Models;

class Mission extends Model
{
    /**
     * Afficher toutes les missions avec leur catégorie.
     */
    public function getAll(): array
    {
        $sql = "SELECT m.*, c.nom AS nom_categorie
                FROM mission m
                INNER JOIN categorie c
                    ON m.id_categorie = c.id_categorie
                ORDER BY m.date_publication DESC";

        return self::db()->query($sql)->fetchAll();
    }

    /**
     * Conserver la méthode déjà présente dans le projet.
     */
    public static function allWithCategorie(): array
    {
        $sql = "SELECT m.*, c.nom AS categorie
                FROM mission m
                INNER JOIN categorie c
                    ON m.id_categorie = c.id_categorie
                ORDER BY m.date_publication DESC";

        return self::db()->query($sql)->fetchAll();
    }

    /**
     * Afficher une mission par son identifiant.
     */
    public function getById(int $id): array|false
    {
        $sql = "SELECT m.*, c.nom AS nom_categorie
                FROM mission m
                INNER JOIN categorie c
                    ON m.id_categorie = c.id_categorie
                WHERE m.id_mission = :id";

        $stmt = self::db()->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Rechercher des missions par titre ou description.
     */
    public function search(string $keyword): array
    {
        $sql = "SELECT m.*, c.nom AS nom_categorie
                FROM mission m
                INNER JOIN categorie c
                    ON m.id_categorie = c.id_categorie
                WHERE m.titre LIKE :keyword
                   OR m.description LIKE :keyword
                ORDER BY m.date_publication DESC";

        $stmt = self::db()->prepare($sql);
        $stmt->execute([
            'keyword' => '%' . $keyword . '%'
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Publier une mission.
     */
    public function create(array $data): bool
    {
        $sql = "INSERT INTO mission
                (titre, description, budget, delai_jours,
                 ville, id_categorie, id_client)
                VALUES
                (:titre, :description, :budget, :delai_jours,
                 :ville, :id_categorie, :id_client)";

        $stmt = self::db()->prepare($sql);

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
