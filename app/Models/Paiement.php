<?php

namespace App\Models;

use PDO;
use PDOException;

class Paiement extends Model
{
    private static function assurerCommande(PDO $db, int $candidatureId): void
    {
        $candidate=$db->prepare("SELECT c.id_candidature FROM candidature c WHERE c.id_candidature=:id AND c.statut='acceptee' FOR UPDATE");
        $candidate->execute(['id'=>$candidatureId]);
        if(!$candidate->fetchColumn())throw new \InvalidArgumentException('La candidature doit être acceptée avant de créer une commande de paiement.');
        $order=$db->prepare('INSERT INTO commande (id_candidature,date_limite) SELECT c.id_candidature,DATE_ADD(CURRENT_TIMESTAMP,INTERVAL m.delai_jours DAY) FROM candidature c JOIN mission m ON m.id_mission=c.id_mission LEFT JOIN commande co ON co.id_candidature=c.id_candidature WHERE c.id_candidature=:id AND co.id_commande IS NULL');
        $order->execute(['id'=>$candidatureId]);
    }

    /**
     * Recuperer tous les paiements avec les informations associees
     */
    public static function allWithDetails(string $q = '', int $limit = 30, int $offset = 0): array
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
                WHERE (:q = '' OR CAST(p.id_paiement AS CHAR) LIKE :id_q OR p.reference_transaction LIKE :ref_q OR m.titre LIKE :title_q OR et.nom LIKE :student_q OR cl.nom LIKE :client_q)
                ORDER BY p.date_paiement DESC,p.id_paiement DESC LIMIT :limite OFFSET :decalage";
        $stmt=self::db()->prepare($sql);$needle='%'.$q.'%';$stmt->bindValue('q',$q);$stmt->bindValue('id_q',$needle);$stmt->bindValue('ref_q',$needle);$stmt->bindValue('title_q',$needle);$stmt->bindValue('student_q',$needle);$stmt->bindValue('client_q',$needle);$stmt->bindValue('limite',max(1,min(100,$limit)),PDO::PARAM_INT);$stmt->bindValue('decalage',max(0,$offset),PDO::PARAM_INT);$stmt->execute();return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function compterAdmin(string $q = ''): int
    {
        $sql="SELECT COUNT(*) FROM paiement p JOIN candidature c ON c.id_candidature=p.id_candidature JOIN mission m ON m.id_mission=c.id_mission JOIN utilisateur et ON et.id_utilisateur=c.id_etudiant JOIN utilisateur cl ON cl.id_utilisateur=m.id_client WHERE (:q='' OR CAST(p.id_paiement AS CHAR) LIKE :id_q OR p.reference_transaction LIKE :ref_q OR m.titre LIKE :title_q OR et.nom LIKE :student_q OR cl.nom LIKE :client_q)";
        $stmt=self::db()->prepare($sql);$needle='%'.$q.'%';$stmt->execute(['q'=>$q,'id_q'=>$needle,'ref_q'=>$needle,'title_q'=>$needle,'student_q'=>$needle,'client_q'=>$needle]);return (int)$stmt->fetchColumn();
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
        int $idCandidature,
        ?int $actorId = null
    ): bool {
        $sql = "INSERT INTO paiement
                    (montant, mode_paiement, statut, id_candidature, mode_test, reference_transaction, cle_idempotence)
                VALUES
                    (:montant, :mode, :statut, :candidature, 1, :reference, :idempotence)";

        $db = self::db();
        $db->beginTransaction();
        try {
            self::assurerCommande($db,$idCandidature);
            $stmt = $db->prepare($sql);
            $stmt->execute([
                'montant' => $montant,
                'mode' => $mode,
                'statut' => $statut,
                'candidature' => $idCandidature,
                'reference' => 'ADMIN-TEST-' . bin2hex(random_bytes(12)),
                'idempotence' => hash('sha256', 'mahara:candidature:' . $idCandidature),
            ]);
            EscrowTest::creer((int) $db->lastInsertId(), $actorId, 'Intention de paiement de test créée au Back Office.');
            $db->prepare("UPDATE commande SET statut='paiement_test' WHERE id_candidature=:id AND statut='attente_paiement'")
                ->execute(['id' => $idCandidature]);
            $db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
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
                WHERE id_paiement = :id AND mode_test = 1";

        $stmt = self::db()->prepare($sql);

        $stmt->execute([
            'montant' => $montant,
            'mode' => $mode,
            'statut' => $statut,
            'id' => $idPaiement
        ]);
        return $stmt->rowCount() > 0;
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
                    m.id_categorie,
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
        $sql = "SELECT
                    c.id_candidature,
                    c.prix_propose,
                    c.statut,
                    m.id_categorie,
                    m.titre AS mission_titre,
                    et.nom AS nom_etudiant,
                    et.prenom AS prenom_etudiant
                FROM candidature c
                INNER JOIN mission m
                    ON c.id_mission = m.id_mission
                INNER JOIN utilisateur et
                    ON c.id_etudiant = et.id_utilisateur
                WHERE c.id_candidature = :id
                  AND m.id_client = :client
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
        string $prixEtudiant,
        float $tauxCommission,
        string $montantCommission,
        string $montantFinal,
        string $mode,
        ?int $clientId = null
    ): int {
        $sql = "INSERT INTO paiement
                    (montant, mode_paiement, statut, id_candidature,
                     prix_etudiant, taux_commission, montant_commission,
                     montant_net_etudiant, reference_transaction, mode_test, cle_idempotence)
                VALUES (:final, :mode, 'bloque', :candidature,
                        :original, :taux, :commission, :net, :reference, 1, :idempotence)";

        $db = self::db();
        $db->beginTransaction();
        try {
            self::assurerCommande($db,$idCandidature);
            $stmt = $db->prepare($sql);
            $stmt->execute([
                'final' => $montantFinal,
                'mode' => $mode,
                'candidature' => $idCandidature,
                'original' => $prixEtudiant,
                'taux' => number_format($tauxCommission, 2, '.', ''),
                'commission' => $montantCommission,
                'net' => $prixEtudiant,
                'reference' => 'TEST-' . bin2hex(random_bytes(12)),
                'idempotence' => hash('sha256', 'mahara:candidature:' . $idCandidature),
            ]);
            $idPaiement = (int) $db->lastInsertId();
            EscrowTest::creer($idPaiement, $clientId, 'Intention de paiement de test créée par le client.');
            $db->prepare("UPDATE commande SET statut='paiement_test' WHERE id_candidature=:id AND statut='attente_paiement'")
                ->execute(['id' => $idCandidature]);
            $db->commit();
            return $idPaiement;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            if ($e instanceof PDOException && $e->getCode() === '23000') {
                $existing = $db->prepare('SELECT id_paiement FROM paiement WHERE id_candidature=:candidature LIMIT 1');
                $existing->execute(['candidature'=>$idCandidature]);
                $existingId = $existing->fetchColumn();
                if ($existingId) return (int) $existingId;
            }
            throw $e;
        }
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

    public static function findInvoiceForAdmin(int $idPaiement): ?array
    {
        $stmt = self::db()->prepare(
            "SELECT p.*,p.statut AS paiement_statut,c.id_candidature,m.titre AS mission_titre,
                    et.nom AS nom_etudiant,et.prenom AS prenom_etudiant,
                    cl.nom AS nom_client,cl.prenom AS prenom_client,cl.email AS email_client
             FROM paiement p JOIN candidature c ON p.id_candidature=c.id_candidature
             JOIN mission m ON c.id_mission=m.id_mission
             JOIN utilisateur et ON c.id_etudiant=et.id_utilisateur
             JOIN utilisateur cl ON m.id_client=cl.id_utilisateur
             WHERE p.id_paiement=:id"
        );
        $stmt->execute(['id'=>$idPaiement]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function confirmedInvoices(int $limit = 200): array
    {
        $stmt = self::db()->prepare(
            "SELECT p.id_paiement,p.montant,p.reference_transaction,p.date_confirmation_fournisseur,
                    p.statut,m.titre AS mission_titre,
                    CONCAT(cl.prenom,' ',cl.nom) AS client,CONCAT(et.prenom,' ',et.nom) AS etudiant
             FROM paiement p JOIN candidature c ON p.id_candidature=c.id_candidature
             JOIN mission m ON c.id_mission=m.id_mission
             JOIN utilisateur cl ON m.id_client=cl.id_utilisateur
             JOIN utilisateur et ON c.id_etudiant=et.id_utilisateur
             WHERE p.mode_test=0 AND p.date_confirmation_fournisseur IS NOT NULL
               AND p.id_prestataire IS NOT NULL AND p.statut IN ('bloque','libere')
             ORDER BY p.date_confirmation_fournisseur DESC,p.id_paiement DESC LIMIT :limit"
        );
        $stmt->bindValue('limit',max(1,min(500,$limit)),PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Calcule le prix client en dinars avec le taux actif de la catégorie, sinon le taux global. */
    public static function calculerPrix(string $prixEtudiant, ?int $idCategorie = null): ?array
    {
        if (!preg_match('/^(?:0|[1-9]\d{0,7})(?:\.\d{1,2})?$/', $prixEtudiant)) {
            return null;
        }
        [$whole, $fraction] = array_pad(explode('.', $prixEtudiant, 2), 2, '');
        $originalCents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
        if ($originalCents <= 0) {
            return null;
        }
        $sql = 'SELECT taux FROM parametre_commission WHERE actif = 1 AND id_categorie ';
        $stmt = self::db()->prepare($idCategorie !== null
            ? $sql . '= :categorie ORDER BY id_parametre DESC LIMIT 1'
            : $sql . 'IS NULL ORDER BY id_parametre DESC LIMIT 1');
        $stmt->execute($idCategorie !== null ? ['categorie' => $idCategorie] : []);
        $taux = $stmt->fetchColumn();
        if ($taux === false && $idCategorie !== null) {
            $taux = self::db()->query('SELECT taux FROM parametre_commission WHERE actif = 1 AND id_categorie IS NULL ORDER BY id_parametre DESC LIMIT 1')->fetchColumn();
        }
        $rate = $taux === false ? '0.00' : (string) $taux;
        if (!preg_match('/^(?:0|[1-9]\d{0,2})(?:\.\d{1,2})?$/', $rate)) {
            return null;
        }
        [$rateWhole, $rateFraction] = array_pad(explode('.', $rate, 2), 2, '');
        $rateHundredths = ((int) $rateWhole * 100) + (int) str_pad($rateFraction, 2, '0');
        if ($rateHundredths < 0 || $rateHundredths > 10000) return null;

        // Taux stocké en centièmes de %, prix en centimes : arrondi half-up au centime.
        $commissionCents = intdiv(($originalCents * $rateHundredths) + 5000, 10000);
        $totalCents = $originalCents + $commissionCents;
        if ($totalCents > 9999999999) return null;

        $formatCents = static fn(int $cents): string => intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
        return [
            'prix_etudiant' => $formatCents($originalCents),
            'taux_commission' => number_format($rateHundredths / 100, 2, '.', ''),
            'montant_commission' => $formatCents($commissionCents),
            'montant_final' => $formatCents($totalCents),
        ];
    }
}
