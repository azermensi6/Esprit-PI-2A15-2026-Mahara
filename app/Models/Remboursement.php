<?php

namespace App\Models;

use PDO;

class Remboursement extends Model
{
    public const MOTIFS = [
        'service_non_livre' => 'Service non livré',
        'service_non_conforme' => 'Service non conforme',
        'paiement_duplique' => 'Paiement en double',
        'autre' => 'Autre',
    ];

    public static function pourClient(int $client): array
    {
        $stmt = self::db()->prepare(
            'SELECT r.*, p.montant, p.reference_transaction, m.titre AS mission
             FROM remboursement r JOIN paiement p ON p.id_paiement = r.id_paiement
             JOIN candidature ca ON ca.id_candidature = p.id_candidature
             JOIN mission m ON m.id_mission = ca.id_mission
             WHERE r.id_client = :client ORDER BY r.date_demande DESC'
        );
        $stmt->execute(['client' => $client]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function paiementsEligibles(int $client): array
    {
        $stmt = self::db()->prepare(
            "SELECT p.id_paiement, p.montant, p.date_paiement, p.reference_transaction, m.titre AS mission
             FROM paiement p JOIN candidature ca ON ca.id_candidature = p.id_candidature
             JOIN mission m ON m.id_mission = ca.id_mission
             LEFT JOIN remboursement r ON r.id_paiement = p.id_paiement
             WHERE m.id_client = :client AND p.mode_test = 0 AND p.id_prestataire IS NOT NULL
               AND p.date_confirmation_fournisseur IS NOT NULL AND p.statut IN ('bloque','libere')
               AND r.id_remboursement IS NULL ORDER BY p.date_paiement DESC"
        );
        $stmt->execute(['client' => $client]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function demander(int $paiement, int $client, string $motif, string $explication, ?string $document): int
    {
        $db = self::db();
        $db->beginTransaction();
        try {
            $check = $db->prepare(
                "SELECT p.id_paiement FROM paiement p JOIN candidature ca ON ca.id_candidature=p.id_candidature
                 JOIN mission m ON m.id_mission=ca.id_mission
                 WHERE p.id_paiement=:paiement AND m.id_client=:client AND p.mode_test=0
                   AND p.id_prestataire IS NOT NULL AND p.date_confirmation_fournisseur IS NOT NULL
                   AND p.statut IN ('bloque','libere') FOR UPDATE"
            );
            $check->execute(['paiement' => $paiement, 'client' => $client]);
            if (!$check->fetchColumn()) {
                $db->rollBack();
                return 0;
            }
            $insert = $db->prepare(
                'INSERT INTO remboursement (id_paiement,id_client,motif,explication,justificatif)
                 VALUES (:paiement,:client,:motif,:explication,:document)'
            );
            $insert->execute([
                'paiement' => $paiement,
                'client' => $client,
                'motif' => $motif,
                'explication' => $explication,
                'document' => $document,
            ]);
            $id = (int) $db->lastInsertId();
            $db->prepare("INSERT INTO historique_remboursement (id_remboursement,ancien_statut,nouveau_statut,id_acteur,raison) VALUES (:id,NULL,'demande',:acteur,:raison)")
                ->execute(['id' => $id, 'acteur' => $client, 'raison' => $explication]);
            $admins = $db->query("SELECT id_utilisateur FROM utilisateur WHERE role='admin' AND statut='actif'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($admins as $admin) {
                Notification::creer((int) $admin, 'remboursement', 'Nouvelle demande de remboursement', 'Une demande de remboursement nécessite un examen.', $client, 'admin-remboursements', $id);
            }
            $db->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    public static function adminListe(string $statut = '', string $q = '', int $limit = 30, int $offset = 0): array
    {
        $sql = 'SELECT r.*, p.montant, p.mode_test, p.reference_transaction, m.titre AS mission,
                       CONCAT(u.prenom," ",u.nom) AS client
                FROM remboursement r JOIN paiement p ON p.id_paiement=r.id_paiement
                JOIN candidature ca ON ca.id_candidature=p.id_candidature
                JOIN mission m ON m.id_mission=ca.id_mission
                JOIN utilisateur u ON u.id_utilisateur=r.id_client';
        $where=[];$params=[];
        if (in_array($statut, ['demande','examen','accepte','refuse','rembourse'], true)) { $where[]='r.statut=:statut';$params['statut']=$statut; }
        if ($q!=='') { $where[]='(m.titre LIKE :mission OR u.nom LIKE :nom OR u.prenom LIKE :prenom OR p.reference_transaction LIKE :reference)';$needle='%'.$q.'%';$params+=['mission'=>$needle,'nom'=>$needle,'prenom'=>$needle,'reference'=>$needle]; }
        if ($where) $sql .= ' WHERE '.implode(' AND ',$where);
        $stmt=self::db()->prepare($sql.' ORDER BY r.date_demande DESC,r.id_remboursement DESC LIMIT :limite OFFSET :decalage');
        foreach($params as $key=>$value)$stmt->bindValue($key,$value);
        $stmt->bindValue('limite',max(1,min(100,$limit)),PDO::PARAM_INT);
        $stmt->bindValue('decalage',max(0,$offset),PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function adminCount(string $statut = '', string $q = ''): int
    {
        $sql='SELECT COUNT(*) FROM remboursement r JOIN paiement p ON p.id_paiement=r.id_paiement JOIN candidature ca ON ca.id_candidature=p.id_candidature JOIN mission m ON m.id_mission=ca.id_mission JOIN utilisateur u ON u.id_utilisateur=r.id_client';
        $where=[];$params=[];
        if(in_array($statut,['demande','examen','accepte','refuse','rembourse'],true)){$where[]='r.statut=:statut';$params['statut']=$statut;}
        if($q!==''){$where[]='(m.titre LIKE :mission OR u.nom LIKE :nom OR u.prenom LIKE :prenom OR p.reference_transaction LIKE :reference)';$needle='%'.$q.'%';$params+=['mission'=>$needle,'nom'=>$needle,'prenom'=>$needle,'reference'=>$needle];}
        if($where)$sql.=' WHERE '.implode(' AND ',$where);
        $stmt=self::db()->prepare($sql);$stmt->execute($params);return (int)$stmt->fetchColumn();
    }

    public static function historique(int $clientId = 0): array
    {
        $sql = 'SELECT h.*, r.id_client, CONCAT(u.prenom," ",u.nom) AS acteur
                FROM historique_remboursement h JOIN remboursement r ON r.id_remboursement=h.id_remboursement
                LEFT JOIN utilisateur u ON u.id_utilisateur=h.id_acteur';
        if ($clientId > 0) {
            $stmt = self::db()->prepare($sql . ' WHERE r.id_client=:client ORDER BY h.date_action,h.id_historique');
            $stmt->execute(['client' => $clientId]);
        } else {
            $stmt = self::db()->query($sql . ' ORDER BY h.date_action,h.id_historique');
        }
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) $map[(int) $row['id_remboursement']][] = $row;
        return $map;
    }

    public static function traiter(int $id, int $admin, string $newStatus, string $justification): bool
    {
        if (!in_array($newStatus, ['examen','accepte','refuse'], true)) return false;
        $db = self::db();
        $db->beginTransaction();
        try {
            $lock = $db->prepare('SELECT id_client,statut FROM remboursement WHERE id_remboursement=:id FOR UPDATE');
            $lock->execute(['id' => $id]);
            $request = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$request || !in_array($request['statut'], ['demande','examen'], true)) {
                $db->rollBack();
                return false;
            }
            $db->prepare('UPDATE remboursement SET statut=:statut, justification_admin=:raison, date_traitement=CURRENT_TIMESTAMP WHERE id_remboursement=:id')
                ->execute(['statut' => $newStatus, 'raison' => $justification, 'id' => $id]);
            $db->prepare('INSERT INTO historique_remboursement (id_remboursement,ancien_statut,nouveau_statut,id_acteur,raison) VALUES (:id,:ancien,:nouveau,:acteur,:raison)')
                ->execute(['id' => $id, 'ancien' => $request['statut'], 'nouveau' => $newStatus, 'acteur' => $admin, 'raison' => $justification]);
            $label = ['examen' => 'en cours d’examen', 'accepte' => 'acceptée, en attente de traitement par le prestataire', 'refuse' => 'refusée'][$newStatus];
            Notification::creer((int) $request['id_client'], 'remboursement', 'Demande de remboursement mise à jour', 'Votre demande est ' . $label . '.', $admin, 'remboursements', $id);
            $db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    public static function documentAccessible(int $id, int $userId, bool $admin): ?string
    {
        $stmt = self::db()->prepare('SELECT justificatif FROM remboursement WHERE id_remboursement=:id AND (:admin=1 OR id_client=:user)');
        $stmt->execute(['id' => $id, 'admin' => $admin ? 1 : 0, 'user' => $userId]);
        $filename = $stmt->fetchColumn();
        return is_string($filename) && preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $filename) ? $filename : null;
    }
}
