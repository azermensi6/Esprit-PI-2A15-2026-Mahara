<?php
namespace App\Models;

use App\Services\SmtpMailer;
use PDO;

final class PasswordReset extends Model
{
    public static function demander(string $email): void
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) return;
        $db = self::db();
        $stmt = $db->prepare("SELECT id_utilisateur,email FROM utilisateur WHERE email=:email AND statut<>'suspendu' LIMIT 1");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) return;

        $limit = $db->prepare('SELECT COUNT(*) FROM reinitialisation_mot_de_passe WHERE id_utilisateur=:id AND date_creation>DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 1 HOUR)');
        $limit->execute(['id' => $user['id_utilisateur']]);
        if ((int)$limit->fetchColumn() >= 3) return;

        $mailer = new SmtpMailer();
        $base = $mailer->configValue('MAHARA_BASE_URL');
        if ($base === '' || !$mailer->configured()) return;

        $token = bin2hex(random_bytes(32));
        $db->prepare('UPDATE reinitialisation_mot_de_passe SET date_utilisation=CURRENT_TIMESTAMP WHERE id_utilisateur=:id AND date_utilisation IS NULL')->execute(['id' => $user['id_utilisateur']]);
        $insert = $db->prepare('INSERT INTO reinitialisation_mot_de_passe (id_utilisateur,jeton_hash,date_expiration) VALUES (:id,:hash,DATE_ADD(CURRENT_TIMESTAMP,INTERVAL 30 MINUTE))');
        $insert->execute(['id' => $user['id_utilisateur'], 'hash' => hash('sha256', $token)]);
        $url = rtrim($base, '/') . '/index.php?page=reinitialiser-mot-de-passe&token=' . rawurlencode($token);
        if (!$mailer->send($user['email'], 'Réinitialisation du mot de passe Mahara', "Un lien a été demandé pour modifier le mot de passe de votre compte. Il expire dans 30 minutes et ne peut être utilisé qu'une fois :\n\n{$url}\n\nIgnorez ce message si vous n'êtes pas à l'origine de la demande.")) {
            $db->prepare('UPDATE reinitialisation_mot_de_passe SET date_utilisation=CURRENT_TIMESTAMP WHERE jeton_hash=:hash')->execute(['hash' => hash('sha256', $token)]);
        }
    }

    public static function estValide(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return false;
        $stmt = self::db()->prepare('SELECT 1 FROM reinitialisation_mot_de_passe WHERE jeton_hash=:hash AND date_utilisation IS NULL AND date_expiration>CURRENT_TIMESTAMP');
        $stmt->execute(['hash' => hash('sha256', $token)]);
        return (bool)$stmt->fetchColumn();
    }

    public static function confirmer(string $token, string $password): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return false;
        $db = self::db();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare('SELECT id_reinitialisation,id_utilisateur FROM reinitialisation_mot_de_passe WHERE jeton_hash=:hash AND date_utilisation IS NULL AND date_expiration>CURRENT_TIMESTAMP FOR UPDATE');
            $stmt->execute(['hash' => hash('sha256', $token)]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) { $db->rollBack(); return false; }
            $db->prepare('UPDATE utilisateur SET mot_de_passe=:hash WHERE id_utilisateur=:id')->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $row['id_utilisateur']]);
            $db->prepare('UPDATE reinitialisation_mot_de_passe SET date_utilisation=CURRENT_TIMESTAMP WHERE id_reinitialisation=:id')->execute(['id' => $row['id_reinitialisation']]);
            $db->prepare('UPDATE reinitialisation_mot_de_passe SET date_utilisation=CURRENT_TIMESTAMP WHERE id_utilisateur=:id AND date_utilisation IS NULL')->execute(['id' => $row['id_utilisateur']]);
            $db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }
}
