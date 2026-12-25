<?php

namespace App\Models;

use PDO;
use PDOException;

class Paiement extends Model
{
    /** Valeurs autorisées par la base (ENUM) => libellé affiché */
    public const STATUTS = ['bloque' => 'Bloqué (sécurisé)', 'libere' => 'Libéré', 'rembourse' => 'Remboursé'];
    public const MODES   = ['carte' => 'Carte', 'virement' => 'Virement', 'especes' => 'Espèces'];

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
     * (jointure du module : paiement -> candidature -> mission). $statut : filtre facultatif.
     */
    public static function allWithDetails(string $statut = ''): array
    {
        $sql = "SELECT
                    p.*,
                    c.id_candidature,
                    c.prix_propose,
                    c.statut AS statut_candidature,
                    m.id_mission,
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
                    ON m.id_client = cl.id_utilisateur";
        $params = [];

        if (isset(self::STATUTS[$statut])) {
            $sql .= ' WHERE p.statut = :statut';
            $params['statut'] = $statut;
        }

        $stmt = self::db()->prepare($sql . ' ORDER BY p.date_paiement DESC');
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Nombre de paiements et montant total par statut : ['bloque' => ['nb' => 2, 'total' => 150.0], ...]
     */
    public static function totauxParStatut(): array
    {
        $totaux = array_fill_keys(array_keys(self::STATUTS), ['nb' => 0, 'total' => 0.0]);

        $lignes = self::db()->query(
            "SELECT statut, COUNT(*) AS nb, COALESCE(SUM(montant), 0) AS total
             FROM paiement GROUP BY statut"
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($lignes as $l) {
            $totaux[$l['statut']] = ['nb' => (int) $l['nb'], 'total' => (float) $l['total']];
        }

        return $totaux;
    }

    /**
     * Rechercher un paiement par son identifiant
     * (avec sa candidature, pour l'afficher dans le formulaire de modification)
     */
    public static function find(int $idPaiement): ?array
    {
        $sql = "SELECT p.*,
                       c.prix_propose,
                       c.statut AS statut_candidature,
                       m.id_mission,
                       m.titre AS mission,
                       et.nom AS nom_etudiant,
                       et.prenom AS prenom_etudiant
                FROM paiement p
                INNER JOIN candidature c ON p.id_candidature = c.id_candidature
                INNER JOIN mission m ON c.id_mission = m.id_mission
                INNER JOIN utilisateur et ON c.id_etudiant = et.id_utilisateur
                WHERE p.id_paiement = :id";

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
        int $idCandidature,
        ?int $idActeur = null
    ): bool {
        $sql = "INSERT INTO paiement
                    (montant, mode_paiement, statut, id_candidature)
                VALUES
                    (:montant, :mode, :statut, :candidature)";

        $stmt = self::db()->prepare($sql);

        $ok = $stmt->execute([
            'montant' => $montant,
            'mode' => $mode,
            'statut' => $statut,
            'candidature' => $idCandidature
        ]);
        if ($ok) {
            // P4 · référence, montants figés et premier événement de l'historique
            $idPaiement = (int) self::db()->lastInsertId();
            self::completer($idPaiement);
            Historique::paiement($idPaiement, null, $statut, $idActeur, 'Paiement ajouté au back office');
        }
        return $ok;
    }

    /**
     * Modifier un paiement depuis le Back Office
     */
    public static function update(
        int $idPaiement,
        float $montant,
        string $mode,
        string $statut,
        ?int $idActeur = null
    ): bool {
        $avant = self::db()->prepare('SELECT statut FROM paiement WHERE id_paiement = :id');
        $avant->execute(['id' => $idPaiement]);
        $ancienStatut = $avant->fetchColumn();

        $sql = "UPDATE paiement
                SET montant = :montant,
                    mode_paiement = :mode,
                    statut = :statut
                WHERE id_paiement = :id";

        $stmt = self::db()->prepare($sql);

        $ok = $stmt->execute([
            'montant' => $montant,
            'mode' => $mode,
            'statut' => $statut,
            'id' => $idPaiement
        ]);
        if ($ok && $ancienStatut !== false && $ancienStatut !== $statut) {
            Historique::paiement($idPaiement, (string) $ancienStatut, $statut, $idActeur, 'Statut modifié au back office');
        }
        return $ok;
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
        bool $biometrie = false,
        ?int $idClient = null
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

        $idPaiement = (int) self::db()->lastInsertId();
        if ($idPaiement > 0) {
            // P4 · référence, montants figés et premier événement de l'historique
            self::completer($idPaiement);
            Historique::paiement($idPaiement, null, 'bloque', $idClient,
                'Paiement du client : montant bloqué chez Mahara jusqu\'à la livraison' . ($biometrie ? ' (confirmé par Face ID / empreinte)' : ''));
        }
        return $idPaiement;
    }

    /**
     * P4 · Complète un paiement qui vient d'être créé :
     *   - référence unique lisible (PAY-AAAAMMJJ-000012), affichée sur la facture et dans le back office ;
     *   - prix de l'étudiant et part nette (prix - commission) figés : si le prix change plus tard, la facture reste juste.
     * Ne bloque jamais le paiement si la base n'est pas encore mise à jour.
     */
    private static function completer(int $idPaiement): void
    {
        try {
            self::db()->prepare(
                "UPDATE paiement p
                 JOIN candidature c ON c.id_candidature = p.id_candidature
                 SET p.reference_transaction = COALESCE(p.reference_transaction,
                         CONCAT('PAY-', DATE_FORMAT(COALESCE(p.date_paiement, NOW()), '%Y%m%d'), '-', LPAD(p.id_paiement, 6, '0'))),
                     p.prix_etudiant = COALESCE(p.prix_etudiant, c.prix_propose),
                     p.montant_net_etudiant = COALESCE(p.montant_net_etudiant, c.prix_propose - p.commission)
                 WHERE p.id_paiement = :id"
            )->execute(['id' => $idPaiement]);
        } catch (PDOException) {
            // colonnes P4 absentes : le paiement reste valable
        }
    }

    /**
     * P4 · Paiements des missions d'un client (page « Mes paiements ») : facture et remboursement.
     * Jointure du module : paiement -> candidature -> mission (le client est le propriétaire de la mission).
     */
    public static function pourClient(int $idClient): array
    {
        $stmt = self::db()->prepare(
            "SELECT p.*, c.prix_propose, c.statut AS statut_candidature,
                    m.titre AS mission_titre, et.prenom AS prenom_etudiant, et.nom AS nom_etudiant
             FROM paiement p
             JOIN candidature c ON c.id_candidature = p.id_candidature
             JOIN mission m ON m.id_mission = c.id_mission
             JOIN utilisateur et ON et.id_utilisateur = c.id_etudiant
             WHERE m.id_client = :client
             ORDER BY p.date_paiement DESC, p.id_paiement DESC"
        );
        $stmt->execute(['client' => $idClient]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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
