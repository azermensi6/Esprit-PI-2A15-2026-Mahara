<?php
namespace App\Models;

class EmailVerification extends Model
{
    public static function demander(int $userId): string
    {
        $db=self::db();$q=$db->prepare('SELECT email,email_verifie FROM utilisateur WHERE id_utilisateur=:id');$q->execute(['id'=>$userId]);$user=$q->fetch(\PDO::FETCH_ASSOC);if(!$user)return 'account';if((int)$user['email_verifie'])return 'verified';
        $limit=$db->prepare('SELECT COUNT(*) FROM verification_email WHERE id_utilisateur=:id AND date_creation>DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 1 HOUR)');$limit->execute(['id'=>$userId]);if((int)$limit->fetchColumn()>=3)return 'rate';
        $mailer=new \App\Services\SmtpMailer();$base=$mailer->configValue('MAHARA_BASE_URL');if(!$base)return 'config';$token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);$db->prepare('UPDATE verification_email SET date_utilisation=CURRENT_TIMESTAMP WHERE id_utilisateur=:id AND date_utilisation IS NULL')->execute(['id'=>$userId]);
        $insert=$db->prepare('INSERT INTO verification_email (id_utilisateur,jeton_hash,date_expiration) VALUES (:id,:hash,DATE_ADD(CURRENT_TIMESTAMP,INTERVAL 30 MINUTE))');$insert->execute(['id'=>$userId,'hash'=>$hash]);$id=(int)$db->lastInsertId();
        $url=rtrim($base,'/').'/index.php?page=verifier-email&token='.rawurlencode($token);$sent=$mailer->send($user['email'],'Vérification de votre adresse Mahara',"Ouvrez ce lien dans les 30 minutes pour vérifier votre adresse :\n\n{$url}\n\nSi vous n’avez pas demandé cette vérification, ignorez ce message.");
        if(!$sent){$db->prepare('UPDATE verification_email SET date_utilisation=CURRENT_TIMESTAMP WHERE id_verification=:id')->execute(['id'=>$id]);return 'mail';}return 'sent';
    }

    public static function confirmer(string $token): bool
    {
        if(!preg_match('/^[a-f0-9]{64}$/',$token))return false;$db=self::db();$db->beginTransaction();try{$q=$db->prepare('SELECT id_verification,id_utilisateur FROM verification_email WHERE jeton_hash=:hash AND date_utilisation IS NULL AND date_expiration>CURRENT_TIMESTAMP FOR UPDATE');$q->execute(['hash'=>hash('sha256',$token)]);$row=$q->fetch(\PDO::FETCH_ASSOC);if(!$row){$db->rollBack();return false;}$db->prepare('UPDATE verification_email SET date_utilisation=CURRENT_TIMESTAMP WHERE id_verification=:id')->execute(['id'=>$row['id_verification']]);$db->prepare('UPDATE utilisateur SET email_verifie=1,date_email_verifie=CURRENT_TIMESTAMP WHERE id_utilisateur=:id')->execute(['id'=>$row['id_utilisateur']]);$db->commit();return true;}catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
