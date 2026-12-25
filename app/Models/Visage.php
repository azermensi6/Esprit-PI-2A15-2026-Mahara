<?php

namespace App\Models;

use PDOException;
use RuntimeException;

/**
 * Métier avancé · Face ID par caméra (sans Windows Hello).
 *
 * Le navigateur (assets/js/visage.js + face-api) transforme le visage filmé en un « descripteur » :
 * 128 nombres qui résument la forme du visage. Mahara ne reçoit ni photo ni vidéo, seulement ces nombres.
 * Vérification 1 pour 1 : on compare au visage enregistré par CE compte (jamais une recherche parmi tous les membres).
 * Deux visages de la même personne : distance euclidienne < 0,5 environ ; deux personnes différentes : > 0,6.
 */
class Visage extends Model
{
    public const TAILLE       = 128;
    // Vérification : plus strict que la valeur conseillée par face-api (0,6), mais assez souple pour un autre
    // éclairage ou une autre pièce (à 0,48 la même personne était souvent refusée avec le petit modèle « tiny »)
    public const SEUIL        = 0.55;
    // Enregistrement : les captures, prises à quelques secondes d'intervalle, doivent se ressembler davantage
    public const SEUIL_ENREGISTREMENT = 0.48;
    public const CAPTURES_MIN = 3;

    /** Vérifie et convertit un descripteur reçu en JSON (128 nombres réels raisonnables) */
    public static function lire(mixed $brut): array
    {
        if (!is_array($brut) || count($brut) !== self::TAILLE) {
            throw new RuntimeException('Données du visage invalides.');
        }
        $d = [];
        foreach ($brut as $v) {
            if (!is_int($v) && !is_float($v)) {
                throw new RuntimeException('Données du visage invalides.');
            }
            $v = (float) $v;
            if (!is_finite($v) || abs($v) > 1.0) {
                throw new RuntimeException('Données du visage invalides.');
            }
            $d[] = $v;
        }
        $norme = sqrt(array_sum(array_map(fn($x) => $x * $x, $d)));
        if ($norme < 0.5 || $norme > 2.0) {                           // un vrai descripteur face-api a une norme proche de 1
            throw new RuntimeException('Données du visage invalides.');
        }
        return $d;
    }

    public static function distance(array $a, array $b): float
    {
        $s = 0.0;
        for ($i = 0; $i < self::TAILLE; $i++) {
            $s += ($a[$i] - $b[$i]) ** 2;
        }
        return sqrt($s);
    }

    /**
     * Enregistre le visage à partir de plusieurs captures : elles doivent se ressembler entre elles
     * (même personne, pas une photo puis une autre), puis on garde leur moyenne.
     */
    public static function enregistrer(int $idUtilisateur, array $captures): void
    {
        if (count($captures) < self::CAPTURES_MIN || count($captures) > 10) {
            throw new RuntimeException('Il faut entre ' . self::CAPTURES_MIN . ' et 10 captures du visage.');
        }
        $liste = array_map([self::class, 'lire'], array_values($captures));
        for ($i = 0; $i < count($liste); $i++) {
            for ($j = $i + 1; $j < count($liste); $j++) {
                if (self::distance($liste[$i], $liste[$j]) > self::SEUIL_ENREGISTREMENT) {
                    throw new RuntimeException('Les captures ne se ressemblent pas assez : restez seul(e) face à la caméra, bien éclairé(e), et recommencez.');
                }
            }
        }
        $moyenne = [];
        for ($k = 0; $k < self::TAILLE; $k++) {
            $moyenne[] = round(array_sum(array_column($liste, $k)) / count($liste), 6);
        }
        self::db()->prepare(
            'INSERT INTO visage (id_utilisateur, descripteur) VALUES (:id, :d)
             ON DUPLICATE KEY UPDATE descripteur = VALUES(descripteur), date_creation = NOW(), derniere_utilisation = NULL'
        )->execute(['id' => $idUtilisateur, 'd' => json_encode($moyenne)]);
    }

    public static function supprimer(int $idUtilisateur): void
    {
        self::db()->prepare('DELETE FROM visage WHERE id_utilisateur = :id')->execute(['id' => $idUtilisateur]);
    }

    /** Date d'activation, ou null si Face ID caméra n'est pas activé (ou base pas à jour) */
    public static function infos(int $idUtilisateur): ?array
    {
        try {
            $stmt = self::db()->prepare('SELECT date_creation, derniere_utilisation FROM visage WHERE id_utilisateur = :id');
            $stmt->execute(['id' => $idUtilisateur]);
            return $stmt->fetch() ?: null;
        } catch (PDOException) {
            return null;
        }
    }

    public static function actif(int $idUtilisateur): bool
    {
        return self::infos($idUtilisateur) !== null;
    }

    /**
     * Compare deux captures de face (prises à quelques dixièmes de seconde d'intervalle) au visage enregistré.
     * Les deux doivent correspondre.
     */
    public static function correspond(int $idUtilisateur, array $captures): bool
    {
        $stmt = self::db()->prepare('SELECT descripteur FROM visage WHERE id_utilisateur = :id');
        $stmt->execute(['id' => $idUtilisateur]);
        $ref = json_decode((string) $stmt->fetchColumn(), true);
        if (!is_array($ref) || count($ref) !== self::TAILLE || count($captures) < 2) {
            return false;
        }
        foreach ($captures as $c) {
            if (self::distance(self::lire($c), $ref) > self::SEUIL) {
                return false;
            }
        }
        // Deux captures strictement identiques = images rejouées, pas une vraie caméra
        if (self::distance(self::lire($captures[0]), self::lire($captures[1])) < 0.0001) {
            return false;
        }
        self::db()->prepare('UPDATE visage SET derniere_utilisation = NOW() WHERE id_utilisateur = :id')->execute(['id' => $idUtilisateur]);
        return true;
    }
}
