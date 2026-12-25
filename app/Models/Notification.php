<?php

namespace App\Models;

/**
 * Notifications en temps réel (cloche de la navbar), communes à tous les modules.
 * Utilisation depuis n'importe quel contrôleur :
 *   Notification::envoyer($idUtilisateur, 'mission', 'Nouvelle candidature sur « Logo café »', 'index.php?page=candidatures-recues');
 */
class Notification extends Model
{
    /** Types connus : chacun a son icône dans la cloche (assets/js/notifications.js) */
    public const TYPES = ['info', 'mission', 'candidature', 'paiement', 'message', 'reclamation', 'formation', 'avis', 'securite'];

    /** Crée une notification. Le lien doit rester interne au site (index.php?...). */
    public static function envoyer(int $idUtilisateur, string $type, string $message, ?string $lien = null): void
    {
        if (!in_array($type, self::TYPES, true)) {
            $type = 'info';
        }
        if ($lien !== null && !str_starts_with($lien, 'index.php')) {
            $lien = null;                                   // pas de lien externe dans une notification
        }
        try {
            $stmt = self::db()->prepare(
                'INSERT INTO notification (id_utilisateur, type, message, lien) VALUES (:u, :t, :m, :l)'
            );
            $stmt->execute(['u' => $idUtilisateur, 't' => $type, 'm' => mb_substr($message, 0, 255), 'l' => $lien]);
        } catch (\PDOException) {
            // une notification ne doit jamais bloquer l'action principale (ex : base pas encore mise à jour)
        }
    }

    /** Envoie la même notification à tous les administrateurs actifs */
    public static function envoyerAuxAdmins(string $type, string $message, ?string $lien = null): void
    {
        try {
            $ids = self::db()->query("SELECT id_utilisateur FROM utilisateur WHERE role = 'admin' AND statut = 'actif'")
                ->fetchAll(\PDO::FETCH_COLUMN);
        } catch (\PDOException) {
            return;
        }
        foreach ($ids as $id) {
            self::envoyer((int) $id, $type, $message, $lien);
        }
    }

    /** Dernières notifications d'un utilisateur (les plus récentes d'abord) */
    public static function dernieres(int $idUtilisateur, int $limite = 15): array
    {
        $stmt = self::db()->prepare(
            'SELECT id_notification, type, message, lien, lu, date_creation
             FROM notification WHERE id_utilisateur = :u
             ORDER BY id_notification DESC LIMIT :n'
        );
        $stmt->bindValue('u', $idUtilisateur, \PDO::PARAM_INT);
        $stmt->bindValue('n', $limite, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function nonLues(int $idUtilisateur): int
    {
        try {
            $stmt = self::db()->prepare('SELECT COUNT(*) FROM notification WHERE id_utilisateur = :u AND lu = 0');
            $stmt->execute(['u' => $idUtilisateur]);
            return (int) $stmt->fetchColumn();
        } catch (\PDOException) {
            return 0;
        }
    }

    /** Marque comme lues : une seule notification ($id) ou toutes (null). Uniquement celles de l'utilisateur. */
    public static function marquerLues(int $idUtilisateur, ?int $id = null): void
    {
        if ($id === null) {
            $stmt = self::db()->prepare('UPDATE notification SET lu = 1 WHERE id_utilisateur = :u AND lu = 0');
            $stmt->execute(['u' => $idUtilisateur]);
            return;
        }
        $stmt = self::db()->prepare('UPDATE notification SET lu = 1 WHERE id_utilisateur = :u AND id_notification = :id');
        $stmt->execute(['u' => $idUtilisateur, 'id' => $id]);
    }
}
