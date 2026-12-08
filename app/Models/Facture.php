<?php
namespace App\Models;

use PDO;

final class Facture extends Model
{
    /** Create one immutable copy, but only for a provider-confirmed non-test payment. */
    public static function snapshot(int $paymentId): bool
    {
        $db = self::db();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                "SELECT p.*,m.titre AS prestation,cl.id_utilisateur AS id_client,cl.nom AS nom_client,
                        cl.prenom AS prenom_client,cl.nom_entreprise,cl.email AS email_client,
                        et.nom AS nom_etudiant,et.prenom AS prenom_etudiant,et.email AS email_etudiant
                 FROM paiement p JOIN candidature c ON c.id_candidature=p.id_candidature
                 JOIN mission m ON m.id_mission=c.id_mission
                 JOIN utilisateur cl ON cl.id_utilisateur=m.id_client
                 JOIN utilisateur et ON et.id_utilisateur=c.id_etudiant
                 WHERE p.id_paiement=:id FOR UPDATE"
            );
            $stmt->execute(['id'=>$paymentId]);
            $p = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$p || (int)$p['mode_test'] !== 0 || empty($p['id_prestataire'])
                || empty($p['date_confirmation_fournisseur'])
                || !in_array($p['statut'], ['bloque','libere'], true)
                || $p['prix_etudiant'] === null || $p['taux_commission'] === null
                || $p['montant_commission'] === null || empty($p['reference_transaction'])) {
                $db->rollBack();
                return false;
            }
            $exists = $db->prepare('SELECT 1 FROM facture WHERE id_paiement=:id');
            $exists->execute(['id'=>$paymentId]);
            if ($exists->fetchColumn()) { $db->commit(); return true; }

            $number = 'MAH-' . date('Y',strtotime($p['date_confirmation_fournisseur'])) . '-' . str_pad((string)$paymentId,8,'0',STR_PAD_LEFT);
            $insert = $db->prepare(
                'INSERT INTO facture (id_paiement,numero_facture,id_client,nom_client,prenom_client,nom_entreprise,email_client,nom_etudiant,prenom_etudiant,email_etudiant,prestation,prix_etudiant,taux_commission,montant_commission,montant_final,date_paiement,reference_transaction,id_prestataire,statut_paiement)
                 VALUES (:payment,:number,:client,:last,:first,:company,:client_email,:student_last,:student_first,:student_email,:service,:original,:rate,:commission,:total,:paid_at,:reference,:provider,:status)'
            );
            $insert->execute([
                'payment'=>$paymentId,'number'=>$number,'client'=>$p['id_client'],'last'=>$p['nom_client'],'first'=>$p['prenom_client'],
                'company'=>$p['nom_entreprise'],'client_email'=>$p['email_client'],'student_last'=>$p['nom_etudiant'],'student_first'=>$p['prenom_etudiant'],
                'student_email'=>$p['email_etudiant'],'service'=>$p['prestation'],'original'=>$p['prix_etudiant'],'rate'=>$p['taux_commission'],
                'commission'=>$p['montant_commission'],'total'=>$p['montant'],'paid_at'=>$p['date_confirmation_fournisseur'],
                'reference'=>$p['reference_transaction'],'provider'=>$p['id_prestataire'],'status'=>$p['statut'],
            ]);
            $db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    public static function pourClient(int $clientId, ?int $paymentId = null): array|null
    {
        if ($paymentId !== null) {
            $owner = self::db()->prepare('SELECT 1 FROM paiement p JOIN candidature c ON c.id_candidature=p.id_candidature JOIN mission m ON m.id_mission=c.id_mission WHERE p.id_paiement=:payment AND m.id_client=:client');
            $owner->execute(['payment'=>$paymentId,'client'=>$clientId]);
            if (!$owner->fetchColumn() || !self::snapshot($paymentId)) return null;
        }
        if ($paymentId === null) {
            $ids = self::db()->prepare("SELECT p.id_paiement FROM paiement p JOIN candidature c ON c.id_candidature=p.id_candidature JOIN mission m ON m.id_mission=c.id_mission WHERE m.id_client=:client AND p.mode_test=0 AND p.date_confirmation_fournisseur IS NOT NULL AND p.id_prestataire IS NOT NULL AND p.statut IN ('bloque','libere')");
            $ids->execute(['client'=>$clientId]);
            foreach ($ids->fetchAll(PDO::FETCH_COLUMN) as $id) self::snapshot((int)$id);
        }
        $sql = 'SELECT * FROM facture WHERE id_client=:client';
        $params = ['client'=>$clientId];
        if ($paymentId !== null) { $sql .= ' AND id_paiement=:payment'; $params['payment']=$paymentId; }
        $sql .= ' ORDER BY date_paiement DESC,id_facture DESC';
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return $paymentId !== null ? ($stmt->fetch(PDO::FETCH_ASSOC) ?: null) : $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function pourAdmin(?int $paymentId = null, string $q = '', int $limit = 30, int $offset = 0): array|null
    {
        if ($paymentId !== null && !self::snapshot($paymentId)) return null;
        if ($paymentId === null) {
            $ids = self::db()->query("SELECT id_paiement FROM paiement WHERE mode_test=0 AND date_confirmation_fournisseur IS NOT NULL AND id_prestataire IS NOT NULL AND statut IN ('bloque','libere')")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($ids as $id) self::snapshot((int)$id);
        }
        if ($paymentId !== null) {
            $stmt=self::db()->prepare('SELECT * FROM facture WHERE id_paiement=:id');$stmt->execute(['id'=>$paymentId]);return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        $sql='SELECT * FROM facture';$params=[];
        if($q!==''){$sql.=' WHERE numero_facture LIKE :numero OR prestation LIKE :prestation OR nom_client LIKE :nom OR prenom_client LIKE :prenom OR reference_transaction LIKE :reference';$needle='%'.$q.'%';$params=['numero'=>$needle,'prestation'=>$needle,'nom'=>$needle,'prenom'=>$needle,'reference'=>$needle];}
        $stmt=self::db()->prepare($sql.' ORDER BY date_paiement DESC,id_facture DESC LIMIT :limite OFFSET :decalage');
        foreach($params as $key=>$value)$stmt->bindValue($key,$value);
        $stmt->bindValue('limite',max(1,min(100,$limit)),PDO::PARAM_INT);$stmt->bindValue('decalage',max(0,$offset),PDO::PARAM_INT);$stmt->execute();return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function synchroniserConfirmationsAdmin(): void
    {
        $ids=self::db()->query("SELECT id_paiement FROM paiement WHERE mode_test=0 AND date_confirmation_fournisseur IS NOT NULL AND id_prestataire IS NOT NULL AND statut IN ('bloque','libere')")->fetchAll(PDO::FETCH_COLUMN);
        foreach($ids as $id)self::snapshot((int)$id);
    }

    public static function compterAdmin(string $q = ''): int
    {
        $sql='SELECT COUNT(*) FROM facture';$params=[];
        if($q!==''){$sql.=' WHERE numero_facture LIKE :numero OR prestation LIKE :prestation OR nom_client LIKE :nom OR prenom_client LIKE :prenom OR reference_transaction LIKE :reference';$needle='%'.$q.'%';$params=['numero'=>$needle,'prestation'=>$needle,'nom'=>$needle,'prenom'=>$needle,'reference'=>$needle];}
        $stmt=self::db()->prepare($sql);$stmt->execute($params);return (int)$stmt->fetchColumn();
    }
}
