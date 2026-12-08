<?php
namespace App\Models;

use App\Services\SmtpMailer;
use PDO;

final class EmailQueue extends Model
{
    public static function ajouterPourNotification(int $notificationId): void
    {
        if (!(new SmtpMailer())->configured()) return;
        $stmt = self::db()->prepare(
            'SELECT u.email,n.titre,n.message FROM notification n
             JOIN utilisateur u ON u.id_utilisateur=n.id_destinataire
             WHERE n.id_notification=:id AND u.email_verifie=1'
        );
        $stmt->execute(['id'=>$notificationId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || !filter_var($row['email'],FILTER_VALIDATE_EMAIL)) return;
        $body = "Bonjour,\n\n" . $row['message'] . "\n\nConnectez-vous à Mahara pour consulter les détails de cette notification.\n";
        $insert = self::db()->prepare(
            "INSERT IGNORE INTO notification_email_queue (id_notification,email_destinataire,sujet,contenu)
             VALUES (:notification,:email,:subject,:body)"
        );
        $insert->execute([
            'notification'=>$notificationId,
            'email'=>$row['email'],
            'subject'=>mb_substr('Mahara — '.$row['titre'],0,180),
            'body'=>$body,
        ]);
    }

    /** Deliver one bounded batch. Send outside the claim transaction. */
    public static function traiterLot(int $limit = 25): array
    {
        if (!(new SmtpMailer())->configured()) return ['smtp_configure'=>false,'envoyes'=>0,'echecs'=>0];
        $db = self::db();
        $mailer = new SmtpMailer();
        $sent = 0; $failed = 0;
        $limit = max(1,min(100,$limit));
        $db->exec("DELETE FROM notification_email_queue WHERE date_creation<DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 180 DAY) AND statut='envoye'");
        $db->exec("DELETE FROM notification_email_queue WHERE date_creation<DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 90 DAY) AND statut='echec'");
        $db->exec("UPDATE notification_email_queue SET statut='en_attente',derniere_erreur='Reprise après interruption' WHERE statut='en_cours' AND date_modification<DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 10 MINUTE)");
        for ($i=0;$i<$limit;$i++) {
            $db->beginTransaction();
            try {
                $q = $db->query("SELECT id_email,email_destinataire,sujet,contenu,tentatives FROM notification_email_queue WHERE statut='en_attente' AND prochaine_tentative<=CURRENT_TIMESTAMP ORDER BY id_email LIMIT 1 FOR UPDATE SKIP LOCKED");
                $job = $q->fetch(PDO::FETCH_ASSOC);
                if (!$job) { $db->commit(); break; }
                $attempt = (int)$job['tentatives'] + 1;
                $db->prepare("UPDATE notification_email_queue SET statut='en_cours',tentatives=:attempt WHERE id_email=:id")->execute(['attempt'=>$attempt,'id'=>$job['id_email']]);
                $db->commit();
            } catch (\Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                throw $e;
            }

            $ok = $mailer->send($job['email_destinataire'],$job['sujet'],$job['contenu']);
            if ($ok) {
                $db->prepare("UPDATE notification_email_queue SET statut='envoye',date_envoi=CURRENT_TIMESTAMP,derniere_erreur=NULL WHERE id_email=:id")->execute(['id'=>$job['id_email']]);
                $sent++;
            } else {
                $attempt = (int)$job['tentatives'] + 1;
                $status = $attempt >= 5 ? 'echec' : 'en_attente';
                $delay = min(360,$attempt * $attempt * 5);
                $db->exec("UPDATE notification_email_queue SET statut='".$status."',prochaine_tentative=DATE_ADD(CURRENT_TIMESTAMP,INTERVAL ".$delay." MINUTE),derniere_erreur='Échec SMTP' WHERE id_email=".(int)$job['id_email']);
                $failed++;
            }
        }
        return ['smtp_configure'=>true,'envoyes'=>$sent,'echecs'=>$failed];
    }
}
