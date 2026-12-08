<?php

namespace App\Models;

use PDO;

class Paiement extends Model
{
    /**
     * Métier avancé · Marge de la plateforme.
     * Correction de conception : on fixe QUI paie quoi, on l'affiche AVANT le paiement et sur la facture,
     * et on enregistre le taux du jour dans le paiement (si le taux change plus tard, les anciennes factures restent justes).
     *   - commission : 10 % du prix, prélevée sur la part de l'étudiant (le client paie le prix annoncé) ;
     *   - frais d'urgence : +15 % payés par le client pour une mission urgente (service prioritaire).
     */
    public const TAUX_COMMISSION = 10.0;
    public const TAUX_URGENCE    = 15.0;

    /** Détail d'un paiement : [prix, frais_urgence, total client, commission, net étudiant] */
    public static function calculer(float $prix, bool $urgente): array
    {
        $frais      = $urgente ? round($prix * self::TAUX_URGENCE / 100, 2) : 0.0;
        $commission = round($prix * self::TAUX_COMMISSION / 100, 2);
        return [
            'prix'            => round($prix, 2),
            'frais_urgence'   => $frais,
            'total'           => round($prix + $frais, 2),
            'taux_commission' => self::TAUX_COMMISSION,
            'commission'      => $commission,
            'net_etudiant'    => round($prix - $commission, 2),
        ];
    }

    /**
     * Recuperer tous les paiements avec les informations associees
     */
    public static function allWithDetails(): array
    {
        $sql = "SELECT
                    p.*,
                    c.id_candidature,
                    m.titre AS mission,
                    et.nom AS nom_etudiant,
                    et.prenom AS prenom_etudiant,
                    cl.nom AS nom_client,
                    cl.prenom AS prenom_client
                FROM paiement p
                INNER JOIN candidature c
                    ON p.id_candidature = c.id_candidature
                INNER JOIN mission m
                    ON c.id_mission = m.id_mission
                INNER JOIN utilisateur et
                    ON c.id_etudiant = et.id_utilisateur
                INNER JOIN utilisateur cl
                    ON m.id_client = cl.id_utilisateur
                ORDER BY p.date_paiement DESC";

        return self::db()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Rechercher un paiement par son identifiant
     */
    public static function find(int $idPaiement): ?array
    {
        $sql = "SELECT *
                FROM paiement
                WHERE id_paiement = :id";

        $stmt = self::db()->prepare($sql);
        $stmt->execute([
            'id' => $idPaiement
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Ajouter un paiement depuis le Back Office
     */
    public static function create(
        float $montant,
        string $mode,
        string $statut,
        int $idCandidature
    ): bool {
        $sql = "INSERT INTO paiement
                    (montant, mode_paiement, statut, id_candidature)
                VALUES
                    (:montant, :mode, :statut, :candidature)";

        $stmt = self::db()->prepare($sql);

        return $stmt->execute([
            'montant' => $montant,
            'mode' => $mode,
            'statut' => $statut,
            'candidature' => $idCandidature
        ]);
    }

    /**
     * Modifier un paiement depuis le Back Office
     */
    public static function update(
        int $idPaiement,
        float $montant,
        string $mode,
        string $statut
    ): bool {
        $sql = "UPDATE paiement
                SET montant = :montant,
                    mode_paiement = :mode,
                    statut = :statut
                WHERE id_paiement = :id";

        $stmt = self::db()->prepare($sql);

        return $stmt->execute([
            'montant' => $montant,
            'mode' => $mode,
            'statut' => $statut,
            'id' => $idPaiement
        ]);
    }

    /**
     * Supprimer un paiement depuis le Back Office
     */
    public static function delete(int $idPaiement): bool
    {
        $sql = "DELETE FROM paiement
                WHERE id_paiement = :id";

        $stmt = self::db()->prepare($sql);

        return $stmt->execute([
            'id' => $idPaiement
        ]);
    }

    /**
     * Recuperer les candidatures acceptees sans paiement
     */
    public static function candidaturesDisponibles(): array
    {
        $sql = "SELECT
                    c.id_candidature,
                    c.prix_propose,
                    c.statut,
                    m.titre AS mission,
                    et.nom AS nom_etudiant,
                    et.prenom AS prenom_etudiant,
                    cl.nom AS nom_client,
                    cl.prenom AS prenom_client
                FROM candidature c
                INNER JOIN mission m
                    ON c.id_mission = m.id_mission
                INNER JOIN utilisateur et
                    ON c.id_etudiant = et.id_utilisateur
                INNER JOIN utilisateur cl
                    ON m.id_client = cl.id_utilisateur
                LEFT JOIN paiement p
                    ON c.id_candidature = p.id_candidature
                WHERE c.statut = 'acceptee'
                  AND p.id_paiement IS NULL
                ORDER BY c.id_candidature DESC";

        return self::db()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Rechercher un paiement existant pour une candidature
     */
    public static function findByCandidature(
        int $idCandidature
    ): ?array {
        $sql = "SELECT *
                FROM paiement
                WHERE id_candidature = :id";

        $stmt = self::db()->prepare($sql);

        $stmt->execute([
            'id' => $idCandidature
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Recuperer une candidature acceptee appartenant au client
     */
    public static function findCandidatureForPayment(
        int $idCandidature,
        int $idClient
    ): ?array {
        // Une mission citoyenne (bénévole) ne se paie jamais
        $sql = "SELECT
                    c.id_candidature,
                    c.id_etudiant,
                    c.prix_propose,
                    c.statut,
                    m.titre AS mission_titre,
                    m.urgente,
                    et.nom AS nom_etudiant,
                    et.prenom AS prenom_etudiant
                FROM candidature c
                INNER JOIN mission m
                    ON c.id_mission = m.id_mission
                INNER JOIN utilisateur et
                    ON c.id_etudiant = et.id_utilisateur
                WHERE c.id_candidature = :id
                  AND m.id_client = :client
                  AND m.type_mission = 'standard'
                  AND c.statut = 'acceptee'";

        $stmt = self::db()->prepare($sql);

        $stmt->execute([
            'id' => $idCandidature,
            'client' => $idClient
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Enregistrer un paiement depuis le Front Office
     */
    public static function createForClient(
        int $idCandidature,
        array $detail,
        string $mode,
        bool $biometrie = false
    ): int {
        // montant = ce que le client paie (prix + frais d'urgence) ; commission et taux enregistrés
        $sql = "INSERT INTO paiement
                    (montant, mode_paiement, statut, id_candidature, taux_commission, commission, frais_urgence, confirme_biometrie)
                VALUES
                    (:montant, :mode, 'bloque', :candidature, :taux, :commission, :frais, :bio)";

        $stmt = self::db()->prepare($sql);

        $stmt->execute([
            'montant' => $detail['total'],
            'mode' => $mode,
            'candidature' => $idCandidature,
            'taux' => $detail['taux_commission'],
            'commission' => $detail['commission'],
            'frais' => $detail['frais_urgence'],
            'bio' => $biometrie ? 1 : 0
        ]);

        return (int) self::db()->lastInsertId();
    }

    /**
     * Recuperer les informations de la facture du client
     */
    public static function findInvoiceForUser(
        int $idPaiement,
        int $idClient
    ): ?array {
        $sql = "SELECT
                    p.*,
                    p.statut AS paiement_statut,
                    c.id_candidature,
                    c.prix_propose,
                    m.titre AS mission_titre,
                    et.nom AS nom_etudiant,
                    et.prenom AS prenom_etudiant,
                    cl.nom AS nom_client,
                    cl.prenom AS prenom_client,
                    cl.email AS email_client
                FROM paiement p
                INNER JOIN candidature c
                    ON p.id_candidature = c.id_candidature
                INNER JOIN mission m
                    ON c.id_mission = m.id_mission
                INNER JOIN utilisateur et
                    ON c.id_etudiant = et.id_utilisateur
                INNER JOIN utilisateur cl
                    ON m.id_client = cl.id_utilisateur
                WHERE p.id_paiement = :paiement
                  AND cl.id_utilisateur = :client";

        $stmt = self::db()->prepare($sql);

        $stmt->execute([
            'paiement' => $idPaiement,
            'client' => $idClient
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }
}
