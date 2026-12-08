<?php
namespace App\Models;

use PDO;

class PaymentOtp extends Model
{
    /** Returns only this account's newest unused, unexpired challenge; safe session recovery. */
    public static function actif(int $userId,int $candidatureId): ?array
    {
        $stmt=self::db()->prepare("SELECT id_otp,mode_paiement FROM verification_otp_paiement WHERE id_utilisateur=:u AND id_candidature=:c AND date_utilisation IS NULL AND date_expiration>CURRENT_TIMESTAMP ORDER BY date_creation DESC,id_otp DESC LIMIT 1");
        $stmt->execute(['u'=>$userId,'c'=>$candidatureId]);$row=$stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function securityEventForCandidature(int $userId,int $candidatureId): ?int
    {
        $stmt=self::db()->prepare(
            "SELECT s.id_evenement
             FROM evenement_securite s
             JOIN verification_otp_paiement o ON o.id_otp=s.id_otp
             WHERE s.id_utilisateur=:event_user AND o.id_utilisateur=:otp_user
               AND o.id_candidature=:candidature AND s.categorie='otp_lock'
               AND s.consentement_image=0 AND s.image_path IS NULL
             ORDER BY s.id_evenement DESC LIMIT 1"
        );
        $stmt->execute([
            'event_user'=>$userId,
            'otp_user'=>$userId,
            'candidature'=>$candidatureId,
        ]);
        $id=$stmt->fetchColumn();
        return $id===false?null:(int)$id;
    }

    public static function issue(int $userId,int $candidatureId,string $mode,array $quote): array
    {
        if(!in_array($mode,['carte','virement','especes'],true)||!isset($quote['prix_etudiant'],$quote['taux_commission'],$quote['montant_commission'],$quote['montant_final']))return ['ok'=>false,'reason'=>'invalid'];
        $db=self::db();$config=new \App\Services\SmtpMailer();$limit=max(1,min(10,(int)($config->configValue('MAHARA_OTP_MAX_SENDS')?:3)));$window=max(1,min(120,(int)($config->configValue('MAHARA_OTP_RATE_WINDOW_MINUTES')?:15)));$ttl=max(1,min(30,(int)($config->configValue('MAHARA_OTP_TTL_MINUTES')?:5)));
        $code=str_pad((string)random_int(0,999999),6,'0',STR_PAD_LEFT);$hash=password_hash($code,PASSWORD_DEFAULT);
        $db->beginTransaction();
        try {
            $account=$db->prepare('SELECT email,email_verifie,statut FROM utilisateur WHERE id_utilisateur=:u FOR UPDATE');$account->execute(['u'=>$userId]);$recipient=$account->fetch(PDO::FETCH_ASSOC);
            if(!$recipient){$db->rollBack();return ['ok'=>false,'reason'=>'account'];}
            if(!(int)$recipient['email_verifie']){$db->rollBack();return ['ok'=>false,'reason'=>'unverified'];}
            if($recipient['statut']!=='actif'){$db->rollBack();return ['ok'=>false,'reason'=>'inactive'];}
            $lock=$db->prepare('SELECT bloque_jusqua FROM verification_otp_paiement WHERE id_utilisateur=:u AND bloque_jusqua>CURRENT_TIMESTAMP ORDER BY id_otp DESC LIMIT 1');$lock->execute(['u'=>$userId]);
            if($lock->fetchColumn()){$db->rollBack();return ['ok'=>false,'reason'=>'blocked'];}
            $rate=$db->prepare("SELECT COUNT(*) FROM verification_otp_paiement WHERE id_utilisateur=:u AND date_creation>DATE_SUB(CURRENT_TIMESTAMP,INTERVAL {$window} MINUTE)");$rate->execute(['u'=>$userId]);
            if((int)$rate->fetchColumn()>=$limit){$db->rollBack();return ['ok'=>false,'reason'=>'rate'];}
            $db->prepare('UPDATE verification_otp_paiement SET date_utilisation=CURRENT_TIMESTAMP WHERE id_utilisateur=:u AND id_candidature=:c AND date_utilisation IS NULL')->execute(['u'=>$userId,'c'=>$candidatureId]);
            $insert=$db->prepare("INSERT INTO verification_otp_paiement (id_utilisateur,id_candidature,code_hash,date_expiration,date_envoi,mode_paiement,prix_etudiant,taux_commission,montant_commission,montant_final) VALUES (:u,:c,:hash,DATE_ADD(CURRENT_TIMESTAMP,INTERVAL {$ttl} MINUTE),CURRENT_TIMESTAMP,:mode,:original,:rate,:commission,:final)");$insert->execute(['u'=>$userId,'c'=>$candidatureId,'hash'=>$hash,'mode'=>$mode,'original'=>$quote['prix_etudiant'],'rate'=>$quote['taux_commission'],'commission'=>$quote['montant_commission'],'final'=>$quote['montant_final']]);$id=(int)$db->lastInsertId();$db->commit();
        } catch(\Throwable $e) {if($db->inTransaction())$db->rollBack();throw $e;}
        $mailer=new \App\Services\SmtpMailer();
        if(!$mailer->send($recipient['email'],'Code de vérification Mahara','Votre code confidentiel est '.$code.'. Il expire dans '.$ttl.' minute(s). Ne le partagez avec personne.')){
            $db->prepare('UPDATE verification_otp_paiement SET date_utilisation=CURRENT_TIMESTAMP WHERE id_otp=:id')->execute(['id'=>$id]);
            return ['ok'=>false,'reason'=>'mail'];
        }
        return ['ok'=>true,'id'=>$id];
    }

    public static function verify(int $otpId,int $userId,int $candidatureId,string $code): array
    {
        $db=self::db();$db->beginTransaction();
        try {
            $q=$db->prepare('SELECT *, (date_expiration<=CURRENT_TIMESTAMP) AS otp_expire, (bloque_jusqua>CURRENT_TIMESTAMP) AS blocage_actif FROM verification_otp_paiement WHERE id_otp=:id AND id_utilisateur=:u AND id_candidature=:c FOR UPDATE');$q->execute(['id'=>$otpId,'u'=>$userId,'c'=>$candidatureId]);$row=$q->fetch(PDO::FETCH_ASSOC);
            if(!$row || $row['date_utilisation'] || (int)$row['otp_expire']===1){$db->commit();return ['ok'=>false,'reason'=>'expired'];}
            if((int)$row['blocage_actif']===1){$event=$db->prepare('SELECT id_evenement FROM evenement_securite WHERE id_otp=:otp ORDER BY id_evenement DESC LIMIT 1');$event->execute(['otp'=>$otpId]);$eventId=$event->fetchColumn();$db->commit();return ['ok'=>false,'reason'=>'blocked','event_id'=>$eventId?(int)$eventId:null];}
            if(password_verify($code,$row['code_hash'])){$db->prepare('UPDATE verification_otp_paiement SET date_utilisation=CURRENT_TIMESTAMP WHERE id_otp=:id')->execute(['id'=>$otpId]);$db->commit();return ['ok'=>true,'payment'=>['mode'=>$row['mode_paiement'],'prix_etudiant'=>$row['prix_etudiant'],'taux_commission'=>$row['taux_commission'],'montant_commission'=>$row['montant_commission'],'montant_final'=>$row['montant_final']]];}
            $fails=(int)$row['echecs_consecutifs']+1;$blocked=$fails>=2;$config=new \App\Services\SmtpMailer();$blockMinutes=max(1,min(1440,(int)($config->configValue('MAHARA_OTP_BLOCK_MINUTES')?:15)));
            $db->prepare("UPDATE verification_otp_paiement SET echecs_consecutifs=:n,bloque_jusqua=IF(:blocked=1,DATE_ADD(CURRENT_TIMESTAMP,INTERVAL {$blockMinutes} MINUTE),bloque_jusqua) WHERE id_otp=:id")->execute(['n'=>$fails,'blocked'=>$blocked?1:0,'id'=>$otpId]);
            $eventId=null;
            if($blocked){$db->prepare('INSERT INTO evenement_securite (id_utilisateur,id_otp,categorie,echecs_otp,detail,date_retention_fin) VALUES (:u,:otp,\'otp_lock\',:n,\'Deux codes OTP incorrects; validation temporairement bloquée.\',DATE_ADD(CURRENT_TIMESTAMP,INTERVAL 30 DAY))')->execute(['u'=>$userId,'otp'=>$otpId,'n'=>$fails]);$eventId=(int)$db->lastInsertId();$admins=$db->query("SELECT id_utilisateur FROM utilisateur WHERE role='admin' AND statut='actif'")->fetchAll(PDO::FETCH_COLUMN);foreach($admins as $admin)Notification::creer((int)$admin,'securite','Blocage temporaire OTP','Événement #'.$eventId.' · compte #'.$userId.' · 2 échecs OTP · image non fournie.',null,'admin-securite-detail',(int)$eventId);}
            $db->commit();return ['ok'=>false,'reason'=>$blocked?'blocked':'wrong','attempts'=>$fails,'event_id'=>$eventId];
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
