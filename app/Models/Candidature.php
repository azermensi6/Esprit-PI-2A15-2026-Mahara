<?php

namespace App\Models;

use PDO;

class Candidature extends Model
{
    /**
     * Récupérer les candidatures d'un étudiant.
     */
    public static function mesCandidatures(int $idEtudiant): array
    {
        $sql = "SELECT c.*, m.titre AS mission, m.budget,
                       u.nom AS nom_client, u.prenom AS prenom_client,
                       p.statut AS statut_paiement, p.montant
                FROM candidature c
                INNER JOIN mission m ON c.id_mission = m.id_mission
                INNER JOIN utilisateur u ON m.id_client = u.id_utilisateur
                LEFT JOIN paiement p ON c.id_candidature = p.id_candidature
                WHERE c.id_etudiant = :id
                ORDER BY c.date_candidature DESC";

        $stmt = self::db()->prepare($sql);
        $stmt->execute(['id' => $idEtudiant]);

        return $stmt->fetchAll();
    }

    /**
     * Récupérer les candidatures reçues par un client.
     */
    public static function candidaturesRecues(int $idClient): array
    {
        $sql = "SELECT c.*, m.titre AS mission, m.budget,
                       u.nom AS nom_etudiant, u.prenom AS prenom_etudiant
                FROM candidature c
                INNER JOIN mission m ON c.id_mission = m.id_mission
                INNER JOIN utilisateur u ON c.id_etudiant = u.id_utilisateur
                WHERE m.id_client = :id
                ORDER BY c.date_candidature DESC";

        $stmt = self::db()->prepare($sql);
        $stmt->execute(['id' => $idClient]);

        return $stmt->fetchAll();
    }

    /**
     * Récupérer une mission par son identifiant.
     */
    public static function findMission(int $idMission): ?array
    {
        $sql = "SELECT m.*, c.nom AS categorie
                FROM mission m
                LEFT JOIN categorie c
                    ON m.id_categorie = c.id_categorie
                WHERE m.id_mission = :id
                  AND m.statut = 'ouverte'";

        $stmt = self::db()->prepare($sql);
        $stmt->execute(['id' => $idMission]);

        $mission = $stmt->fetch(PDO::FETCH_ASSOC);

        return $mission ?: null;
    }

    /**
     * Ajouter une candidature.
     */
    public static function create(
        int $idEtudiant,
        int $idMission,
        string $message,
        float $prixPropose
    ): bool {
        $sql = "INSERT INTO candidature
                    (id_etudiant, id_mission, message, prix_propose)
                VALUES
                    (:etudiant, :mission, :message, :prix)";

        $stmt = self::db()->prepare($sql);

        return $stmt->execute([
            'etudiant' => $idEtudiant,
            'mission' => $idMission,
            'message' => $message,
            'prix' => $prixPropose
        ]);
    }

    /**
     * Modifier le statut d'une candidature par le client propriétaire.
     */
    public static function changerStatut(
        int $idCandidature,
        int $idClient,
        string $statut
    ): bool {
        if (!in_array($statut, ['acceptee', 'refusee'], true)) {
            return false;
        }

        $sql = "UPDATE candidature c
                INNER JOIN mission m ON c.id_mission = m.id_mission
                SET c.statut = :statut
                WHERE c.id_candidature = :id
                  AND m.id_client = :client
                  AND c.statut = 'en_attente'";

        $stmt = self::db()->prepare($sql);

        return $stmt->execute([
            'statut' => $statut,
            'id' => $idCandidature,
            'client' => $idClient
        ]);
    }

    /**
     * Retirer une candidature en attente.
     */
    public static function retirer(int $idCandidature, int $idEtudiant): bool
    {
        $sql = "DELETE FROM candidature
                WHERE id_candidature = :id
                  AND id_etudiant = :etudiant
                  AND statut = 'en_attente'";

        $stmt = self::db()->prepare($sql);

        return $stmt->execute([
            'id' => $idCandidature,
            'etudiant' => $idEtudiant
        ]);
    }
}
