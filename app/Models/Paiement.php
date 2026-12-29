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
            if ($statut === 'bloque') {
                self::fixerDateLimite($idCandidature);     // P4 · la mission payée a une date limite de livraison
            }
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
     * P4 · Jeton d'idempotence du formulaire de paiement : le même pour une candidature tant que le client n'a pas payé.
     * Double clic, touche F5 ou deux onglets ouverts envoient le même jeton => une seule ligne de paiement.
     */
    public static function jetonFormulaire(int $idCandidature): string
    {
        if (empty($_SESSION['jeton_paiement'][$idCandidature])) {
            $_SESSION['jeton_paiement'][$idCandidature] = bin2hex(random_bytes(16));
        }
        return $_SESSION['jeton_paiement'][$idCandidature];
    }

    /** Clé enregistrée dans paiement.cle_idempotence (index unique) : empreinte du client, de la candidature et du jeton */
    public static function cleIdempotence(int $idClient, int $idCandidature, string $jeton): string
    {
        return hash('sha256', $idClient . '|' . $idCandidature . '|' . $jeton);
    }

    /** Paiement déjà créé avec cette clé d'idempotence (null si aucun, ou colonne absente) */
    public static function findByCle(string $cle): ?array
    {
        try {
            $stmt = self::db()->prepare('SELECT * FROM paiement WHERE cle_idempotence = :c');
            $stmt->execute(['c' => $cle]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException) {
            return null;
        }
    }

    /**
     * Enregistrer un paiement depuis le Front Office, SANS DOUBLON possible.
     * Trois protections, de la plus douce à la plus stricte :
     *   1. verrou de la candidature (SELECT … FOR UPDATE) : deux requêtes simultanées passent l'une après l'autre ;
     *   2. vérification : un paiement existe déjà pour cette candidature ou cette clé d'idempotence => on le renvoie ;
     *   3. contraintes UNIQUE de la base (id_candidature, cle_idempotence) : dernier filet si les deux premières échouent.
     * Renvoie ['id' => id du paiement, 'doublon' => vrai si le paiement existait déjà].
     */
    public static function createForClient(
        int $idCandidature,
        array $detail,
        string $mode,
        bool $biometrie = false,
        ?int $idClient = null,
        ?string $cle = null
    ): array {
        $db = self::db();
        $db->beginTransaction();
        try {
            $db->prepare('SELECT id_candidature FROM candidature WHERE id_candidature = :id FOR UPDATE')
               ->execute(['id' => $idCandidature]);

            $existant = self::findByCandidature($idCandidature) ?? ($cle !== null ? self::findByCle($cle) : null);
            if ($existant) {
                $db->commit();
                JournalSecurite::ajouter('paiement_double', $idClient, $idCandidature, 'Paiement déjà enregistré (' . ($existant['reference_transaction'] ?? '#' . $existant['id_paiement']) . ') : aucun nouveau débit');
                return ['id' => (int) $existant['id_paiement'], 'doublon' => true];
            }

            // montant = ce que le client paie (prix + frais d'urgence) ; commission et taux enregistrés
            $params = [
                'montant' => $detail['total'],
                'mode' => $mode,
                'candidature' => $idCandidature,
                'taux' => $detail['taux_commission'],
                'commission' => $detail['commission'],
                'frais' => $detail['frais_urgence'],
                'bio' => $biometrie ? 1 : 0,
            ];
            try {
                $db->prepare(
                    "INSERT INTO paiement
                        (montant, mode_paiement, statut, id_candidature, taux_commission, commission, frais_urgence, confirme_biometrie, cle_idempotence)
                     VALUES (:montant, :mode, 'bloque', :candidature, :taux, :commission, :frais, :bio, :cle)"
                )->execute($params + ['cle' => $cle]);
            } catch (PDOException $e) {
                if ($e->getCode() !== '42S22') {               // 42S22 = colonne cle_idempotence absente (base pas à jour)
                    throw $e;
                }
                $db->prepare(
                    "INSERT INTO paiement
                        (montant, mode_paiement, statut, id_candidature, taux_commission, commission, frais_urgence, confirme_biometrie)
                     VALUES (:montant, :mode, 'bloque', :candidature, :taux, :commission, :frais, :bio)"
                )->execute($params);
            }
            $idPaiement = (int) $db->lastInsertId();
            $db->commit();
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            // 23000 = contrainte UNIQUE : un autre envoi a gagné la course, on renvoie son paiement
            $existant = $e->getCode() === '23000'
                ? (self::findByCandidature($idCandidature) ?? ($cle !== null ? self::findByCle($cle) : null))
                : null;
            if ($existant) {
                JournalSecurite::ajouter('paiement_double', $idClient, $idCandidature, 'Doublon bloqué par la contrainte d\'unicité de la base');
                return ['id' => (int) $existant['id_paiement'], 'doublon' => true];
            }
            throw $e;
        }

        if ($idPaiement > 0) {
            // P4 · référence, montants figés, date limite de livraison et premier événement de l'historique
            self::completer($idPaiement);
            self::fixerDateLimite($idCandidature);
            Historique::paiement($idPaiement, null, 'bloque', $idClient,
                'Paiement du client : montant bloqué chez Mahara (séquestre) jusqu\'à la livraison' . ($biometrie ? ' (confirmé par Face ID / empreinte)' : ''));
            JournalSecurite::ajouter('paiement_cree', $idClient, $idCandidature, number_format((float) $detail['total'], 2, '.', '') . ' TND bloqués, mode ' . $mode);
            unset($_SESSION['jeton_paiement'][$idCandidature]);
        }
        return ['id' => $idPaiement, 'doublon' => false];
    }

    /**
     * P4 · Date limite de livraison : le délai de la mission commence au paiement (l'argent est en séquestre).
     * Sert au rappel 24 h avant et à l'ouverture automatique d'un litige après dépassement (TachesAuto).
     */
    public static function fixerDateLimite(int $idCandidature): void
    {
        try {
            self::db()->prepare(
                "UPDATE candidature c
                 JOIN mission m ON m.id_mission = c.id_mission
                 SET c.date_limite = NOW() + INTERVAL m.delai_jours DAY, c.rappel_echeance = 0
                 WHERE c.id_candidature = :id AND c.date_limite IS NULL"
            )->execute(['id' => $idCandidature]);
        } catch (PDOException) {
            // colonne absente : la base n'a pas encore p4-paiements-avances.sql
        }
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
        ?int $idClient                                     // null = administrateur (toutes les factures)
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
                WHERE p.id_paiement = :paiement";
        $params = ['paiement' => $idPaiement];
        if ($idClient !== null) {
            $sql .= ' AND cl.id_utilisateur = :client';
            $params['client'] = $idClient;
        }

        $stmt = self::db()->prepare($sql);

        $stmt->execute($params);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }
}
