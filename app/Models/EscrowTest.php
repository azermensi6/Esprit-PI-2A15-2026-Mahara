<?php
namespace App\Models;

use PDO;

/** Escrow interne réservé aux paiements mode_test=1; aucune somme n'est transférée. */
final class EscrowTest extends Model
{
    public static function creer(int $paymentId, ?int $actorId = null, string $reason = 'Intention de paiement de test créée.'): void
    {
        $db=self::db();
        $insert=$db->prepare("INSERT IGNORE INTO escrow_test (id_paiement,statut,montant_test) SELECT id_paiement,'paiement_test',montant FROM paiement WHERE id_paiement=:id AND mode_test=1 AND montant>0");
        $insert->execute(['id'=>$paymentId]);
        $q=$db->prepare('SELECT id_escrow FROM escrow_test WHERE id_paiement=:id');$q->execute(['id'=>$paymentId]);$escrowId=(int)$q->fetchColumn();
        if($escrowId<1)return;
        $history=$db->prepare('SELECT 1 FROM historique_escrow_test WHERE id_escrow=:id LIMIT 1');$history->execute(['id'=>$escrowId]);
        if(!$history->fetchColumn())$db->prepare('INSERT INTO historique_escrow_test (id_escrow,ancien_statut,nouveau_statut,id_acteur,raison) VALUES (:id,NULL,\'paiement_test\',:actor,:reason)')
            ->execute(['id'=>$escrowId,'actor'=>$actorId,'reason'=>mb_substr($reason,0,500)]);
    }

    /** The caller owns an open SQL transaction and has locked the related order. */
    public static function transitionner(int $candidatureId, string $newStatus, ?int $actorId, string $reason): bool
    {
        $allowed=[
            'paiement_test'=>['livraison_soumise'],
            'livraison_soumise'=>['validation_client'],
            'validation_client'=>['liberation_simulee'],
        ];
        $db=self::db();
        $q=$db->prepare('SELECT e.id_escrow,e.statut FROM escrow_test e JOIN paiement p ON p.id_paiement=e.id_paiement JOIN candidature c ON c.id_candidature=p.id_candidature WHERE c.id_candidature=:candidature AND p.mode_test=1 FOR UPDATE');
        $q->execute(['candidature'=>$candidatureId]);$row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row||!in_array($newStatus,$allowed[$row['statut']]??[],true))return false;
        $update=$db->prepare('UPDATE escrow_test SET statut=:new WHERE id_escrow=:id AND statut=:old');
        $update->execute(['new'=>$newStatus,'id'=>$row['id_escrow'],'old'=>$row['statut']]);
        if(!$update->rowCount())return false;
        $db->prepare('INSERT INTO historique_escrow_test (id_escrow,ancien_statut,nouveau_statut,id_acteur,raison) VALUES (:id,:old,:new,:actor,:reason)')
            ->execute(['id'=>$row['id_escrow'],'old'=>$row['statut'],'new'=>$newStatus,'actor'=>$actorId,'reason'=>mb_substr($reason,0,500)]);
        return true;
    }
}
