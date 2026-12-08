<?php
namespace App\Models;

final class LoginRateLimit extends Model
{
    private static function empreinte(string $value): string
    {
        return hash('sha256', $value);
    }

    public static function bloquee(string $email, string $source): bool
    {
        $db = self::db();
        $db->exec('DELETE FROM echec_connexion WHERE date_creation < DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 1 DAY)');
        $emailHash = self::empreinte(mb_strtolower(trim($email)));
        $sourceHash = self::empreinte($source);
        $stmt = $db->prepare(
            'SELECT SUM(empreinte_email=:email) AS par_email,SUM(empreinte_source=:source) AS par_source
             FROM echec_connexion WHERE date_creation >= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE)
               AND (empreinte_email=:email2 OR empreinte_source=:source2)'
        );
        $stmt->execute(['email'=>$emailHash,'source'=>$sourceHash,'email2'=>$emailHash,'source2'=>$sourceHash]);
        $counts = $stmt->fetch(\PDO::FETCH_ASSOC);
        return (int)($counts['par_email'] ?? 0) >= 8 || (int)($counts['par_source'] ?? 0) >= 40;
    }

    public static function echec(string $email, string $source): void
    {
        $stmt = self::db()->prepare('INSERT INTO echec_connexion (empreinte_email,empreinte_source) VALUES (:email,:source)');
        $stmt->execute([
            'email'=>self::empreinte(mb_strtolower(trim($email))),
            'source'=>self::empreinte($source),
        ]);
    }

    public static function reussite(string $email, string $source): void
    {
        $stmt = self::db()->prepare('DELETE FROM echec_connexion WHERE empreinte_email=:email OR empreinte_source=:source');
        $stmt->execute([
            'email'=>self::empreinte(mb_strtolower(trim($email))),
            'source'=>self::empreinte($source),
        ]);
    }
}
