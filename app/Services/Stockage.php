<?php

namespace App\Services;

use Database;
use PDO;
use PDOException;

/**
 * Fichiers envoyés par les membres (uploads/<dossier>/<nom>).
 *   - XAMPP : sur le disque, comme avant.
 *   - En ligne (MAHARA_STOCKAGE=base) : la base garde l'original (table fichier_stocke), car le disque de Vercel est
 *     effacé à chaque redémarrage ; le disque ne sert que de copie rapide, refaite à la demande.
 */
final class Stockage
{
    /** Dossiers dont les fichiers sont des images publiques ; les autres passent par un contrôleur qui vérifie les droits */
    public const PUBLICS = ['logos', 'photos', 'realisations'];

    public static function enBase(): bool
    {
        return \configValeur('MAHARA_STOCKAGE') === 'base';
    }

    /** Range un fichier reçu par formulaire. $chemin : chemin complet dans uploads/ */
    public static function recevoir(string $temporaire, string $chemin): bool
    {
        if (!is_dir(dirname($chemin)) || !move_uploaded_file($temporaire, $chemin)) {
            return false;
        }
        if (self::enBase() && !self::sauver(self::cle($chemin), (string) file_get_contents($chemin))) {
            unlink($chemin);
            return false;
        }
        return true;
    }

    /** Vrai si le fichier existe ; en ligne, le recopie d'abord sur le disque s'il n'y est plus */
    public static function present(string $chemin): bool
    {
        if (is_file($chemin)) {
            return true;
        }
        if (!self::enBase()) {
            return false;
        }
        try {
            $stmt = Database::getConnexion()->prepare('SELECT contenu FROM fichier_stocke WHERE chemin = :c');
            $stmt->execute(['c' => self::cle($chemin)]);
            $contenu = $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Mahara, stockage : ' . $e->getMessage());
            return false;
        }
        if (!is_string($contenu) || !is_dir(dirname($chemin))) {
            return false;
        }
        // Écrit à côté puis renommé : une autre requête ne lit jamais un fichier à moitié copié
        $provisoire = $chemin . '.' . bin2hex(random_bytes(4));
        return file_put_contents($provisoire, $contenu) !== false && rename($provisoire, $chemin);
    }

    public static function supprimer(string $chemin): void
    {
        if (is_file($chemin)) {
            unlink($chemin);
        }
        if (self::enBase()) {
            Database::getConnexion()->prepare('DELETE FROM fichier_stocke WHERE chemin = :c')->execute(['c' => self::cle($chemin)]);
        }
    }

    public static function sauver(string $cle, string $contenu): bool
    {
        try {
            $stmt = Database::getConnexion()->prepare('REPLACE INTO fichier_stocke (chemin, contenu) VALUES (:c, :d)');
            $stmt->bindValue('c', $cle);
            $stmt->bindValue('d', $contenu, PDO::PARAM_LOB);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('Mahara, stockage : ' . $e->getMessage());
            return false;
        }
    }

    /** « logos/ab12….png » */
    private static function cle(string $chemin): string
    {
        return basename(dirname($chemin)) . '/' . basename($chemin);
    }
}
