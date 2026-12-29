<?php

namespace App\Models;

use PDOException;

/**
 * Lien public du Mahara Pass (table pass_etudiant, script database/pass-etudiant.sql).
 * L'étudiant décide : rien n'est public avant qu'il active son Pass, et il peut le couper ou changer son code.
 */
class MaharaPass extends Model
{
    /** Pass de l'étudiant : ['code' => …, 'actif' => 0|1], ou null s'il ne l'a jamais activé */
    public static function de(int $idEtudiant): ?array
    {
        try {
            $stmt = self::db()->prepare('SELECT code, actif FROM pass_etudiant WHERE id_etudiant = :id');
            $stmt->execute(['id' => $idEtudiant]);
            return $stmt->fetch() ?: null;
        } catch (PDOException) {
            return null;                                       // table pas encore créée
        }
    }

    /** Un compte pas encore validé par l'administrateur (ou suspendu) ne peut pas avoir de Pass public */
    public static function compteValide(int $idEtudiant): bool
    {
        $stmt = self::db()->prepare("SELECT 1 FROM utilisateur WHERE id_utilisateur = :id AND statut = 'actif'");
        $stmt->execute(['id' => $idEtudiant]);
        return (bool) $stmt->fetchColumn();
    }

    /** Étudiant dont le Pass porte ce code, seulement si le Pass et le compte sont actifs */
    public static function etudiantDuCode(string $code): ?int
    {
        if (!preg_match('/^[A-Za-z0-9_-]{22}$/', $code)) {
            return null;
        }
        try {
            $stmt = self::db()->prepare(
                "SELECT p.id_etudiant FROM pass_etudiant p JOIN utilisateur u ON u.id_utilisateur = p.id_etudiant
                 WHERE p.code = :c AND p.actif = 1 AND u.role = 'etudiant' AND u.statut = 'actif'"
            );
            $stmt->execute(['c' => $code]);
            return ((int) $stmt->fetchColumn()) ?: null;
        } catch (PDOException) {
            return null;
        }
    }

    /** Active le Pass ; le code existant est gardé, sauf si $nouveauCode (carte perdue). Faux si la base n'est pas à jour. */
    public static function activer(int $idEtudiant, bool $nouveauCode = false): bool
    {
        $code = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
        try {
            return self::db()->prepare(
                'INSERT INTO pass_etudiant (id_etudiant, code) VALUES (:id, :c)
                 ON DUPLICATE KEY UPDATE actif = 1' . ($nouveauCode ? ', code = VALUES(code), date_code = CURRENT_TIMESTAMP' : '')
            )->execute(['id' => $idEtudiant, 'c' => $code]);
        } catch (PDOException) {
            return false;
        }
    }

    public static function desactiver(int $idEtudiant): bool
    {
        try {
            return self::db()->prepare('UPDATE pass_etudiant SET actif = 0 WHERE id_etudiant = :id')->execute(['id' => $idEtudiant]);
        } catch (PDOException) {
            return false;
        }
    }
}
