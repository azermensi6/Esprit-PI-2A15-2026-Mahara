<?php

namespace App\Models;

class Mission extends Model
{
    /**
     * Récupérer toutes les missions avec leur catégorie.
     */
    public function getAll(): array
    {
        $sql = "SELECT m.*, c.nom AS nom_categorie
                FROM mission m
                LEFT JOIN categorie c ON m.id_categorie = c.id_categorie
                ORDER BY m.date_publication DESC";

        return self::db()->query($sql)->fetchAll();
    }

    /**
     * Récupérer une mission par son identifiant.
     */
    public function getById(int $id): ?array
    {
        $sql = "SELECT m.*, c.nom AS nom_categorie
                FROM mission m
                LEFT JOIN categorie c ON m.id_categorie = c.id_categorie
                WHERE m.id_mission = :id";

        $stmt = self::db()->prepare($sql);
        $stmt->execute(['id' => $id]);

        $mission = $stmt->fetch();

        return $mission ?: null;
    }

/**
 * Rechercher des missions par titre, description ou ville.
 */
public function search(string $keyword): array
{
    $sql = "SELECT m.*, c.nom AS nom_categorie
            FROM mission m
            LEFT JOIN categorie c ON m.id_categorie = c.id_categorie
            WHERE m.titre LIKE :keyword_titre
               OR m.description LIKE :keyword_description
               OR m.ville LIKE :keyword_ville
            ORDER BY m.date_publication DESC";

    $stmt = self::db()->prepare($sql);

    $motCle = '%' . $keyword . '%';

    $stmt->execute([
        'keyword_titre' => $motCle,
        'keyword_description' => $motCle,
        'keyword_ville' => $motCle
    ]);

    return $stmt->fetchAll();
}


    /**
     * Créer une nouvelle mission.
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

    /**
     * Conserver la méthode existante.
     */
    public static function allWithCategorie(): array
    {
        $sql = "SELECT m.*, c.nom AS categorie
                FROM mission m
                LEFT JOIN categorie c ON m.id_categorie = c.id_categorie
                ORDER BY m.date_publication DESC";

        return self::db()->query($sql)->fetchAll();
    }
    public function updateProgression(
        int $idMission,
        int $idEtudiant,
        int $progression
    ): bool {
        $sql = "
            UPDATE mission m
            INNER JOIN candidature ca
                ON ca.id_mission = m.id_mission
            SET
                m.progression = :progression,
                m.statut = CASE
                    WHEN :progression_statut = 100 THEN 'terminee'
                    ELSE 'en_cours'
                END
            WHERE m.id_mission = :id_mission
              AND ca.id_etudiant = :id_etudiant
              AND ca.statut = 'acceptee'
        ";
    
        $stmt = self::db()->prepare($sql);
    
        return $stmt->execute([
            'progression' => $progression,
            'progression_statut' => $progression,
            'id_mission' => $idMission,
            'id_etudiant' => $idEtudiant
        ]);
    }
}
