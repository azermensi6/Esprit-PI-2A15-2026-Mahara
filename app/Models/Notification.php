<?php

namespace App\Models;

use PDO;

class Notification extends Model
{
    public static function creer(int $destinataire, string $categorie, string $titre, string $message, ?int $acteur = null, ?string $page = null, ?int $idCible = null): void
    {
        $stmt = self::db()->prepare(
            'INSERT INTO notification (id_destinataire, id_acteur, categorie, titre, message, page_cible, id_cible)
             VALUES (:destinataire, :acteur, :categorie, :titre, :message, :page, :cible)'
        );
        $stmt->execute([
            'destinataire' => $destinataire,
            'acteur' => $acteur,
            'categorie' => $categorie,
            'titre' => mb_substr($titre, 0, 160),
            'message' => mb_substr($message, 0, 500),
            'page' => $page,
            'cible' => $idCible,
        ]);
        EmailQueue::ajouterPourNotification((int) self::db()->lastInsertId());
    }

    public static function inbox(int $userId, int $limit = 50, int $offset = 0): array
    {
        $stmt = self::db()->prepare(
            'SELECT n.*, CONCAT(u.prenom, " ", u.nom) AS acteur
             FROM notification n LEFT JOIN utilisateur u ON u.id_utilisateur = n.id_acteur
             WHERE n.id_destinataire = :user
             ORDER BY n.date_creation DESC, n.id_notification DESC LIMIT :limite OFFSET :decalage'
        );
        $stmt->bindValue('user', $userId, PDO::PARAM_INT);
        $stmt->bindValue('limite', max(1, min($limit, 100)), PDO::PARAM_INT);
        $stmt->bindValue('decalage', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function nonLues(int $userId): int
    {
        $stmt = self::db()->prepare('SELECT COUNT(*) FROM notification WHERE id_destinataire = :user AND date_lecture IS NULL');
        $stmt->execute(['user' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public static function marquerLue(int $id, int $userId): bool
    {
        $stmt = self::db()->prepare('UPDATE notification SET date_lecture = CURRENT_TIMESTAMP WHERE id_notification = :id AND id_destinataire = :user AND date_lecture IS NULL');
        $stmt->execute(['id' => $id, 'user' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public static function toutMarquerLu(int $userId): void
    {
        $stmt = self::db()->prepare('UPDATE notification SET date_lecture = CURRENT_TIMESTAMP WHERE id_destinataire = :user AND date_lecture IS NULL');
        $stmt->execute(['user' => $userId]);
    }
}
