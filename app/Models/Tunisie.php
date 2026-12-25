<?php

namespace App\Models;

/**
 * Données géographiques communes (aucune requête SQL) : villes de Tunisie, gouvernorat de chaque ville,
 * distance entre deux villes. Sert au matching, à la carte de candidature et au tableau de bord admin.
 *
 * Correction de conception : on travaille à l'échelle de la VILLE (jamais l'adresse exacte de l'étudiant,
 * pour sa vie privée) et sans Google Maps (bloqué par la CSP du site, payant, et inutile hors ligne).
 */
class Tunisie
{
    /** clé => [nom affiché, latitude, longitude, gouvernorat (tel qu'écrit dans carte-tunisie.php)] */
    public const VILLES = [
        'tunis'       => ['Tunis', 36.806, 10.181, 'Tunis'],
        'ariana'      => ['Ariana', 36.862, 10.195, 'Tunis'],
        'la marsa'    => ['La Marsa', 36.878, 10.325, 'Tunis'],
        'ben arous'   => ['Ben Arous', 36.753, 10.229, 'Ben Arous (Tunis Sud)'],
        'manouba'     => ['Manouba', 36.808, 10.097, 'Manubah'],
        'nabeul'      => ['Nabeul', 36.456, 10.737, 'Nabeul'],
        'hammamet'    => ['Hammamet', 36.400, 10.616, 'Nabeul'],
        'zaghouan'    => ['Zaghouan', 36.403, 10.143, 'Zaghouan'],
        'bizerte'     => ['Bizerte', 37.274, 9.874, 'Bizerte'],
        'beja'        => ['Béja', 36.726, 9.182, 'Béja'],
        'jendouba'    => ['Jendouba', 36.501, 8.780, 'Jendouba'],
        'kef'         => ['Le Kef', 36.182, 8.715, 'Le Kef'],
        'siliana'     => ['Siliana', 36.085, 9.371, 'Siliana'],
        'sousse'      => ['Sousse', 35.825, 10.637, 'Sousse'],
        'monastir'    => ['Monastir', 35.778, 10.826, 'Monastir'],
        'mahdia'      => ['Mahdia', 35.504, 11.062, 'Mahdia'],
        'kairouan'    => ['Kairouan', 35.678, 10.096, 'Kairouan'],
        'kasserine'   => ['Kasserine', 35.168, 8.836, 'Kassérine'],
        'sidi bouzid' => ['Sidi Bouzid', 35.038, 9.485, 'Sidi Bou Zid'],
        'sfax'        => ['Sfax', 34.740, 10.760, 'Sfax'],
        'gafsa'       => ['Gafsa', 34.425, 8.784, 'Gafsa'],
        'tozeur'      => ['Tozeur', 33.920, 8.134, 'Tozeur'],
        'kebili'      => ['Kébili', 33.705, 8.969, 'Kebili'],
        'gabes'       => ['Gabès', 33.881, 10.098, 'Gabès'],
        'medenine'    => ['Médenine', 33.354, 10.505, 'Médenine'],
        'djerba'      => ['Djerba', 33.875, 10.857, 'Médenine'],
        'zarzis'      => ['Zarzis', 33.504, 11.112, 'Médenine'],
        'tataouine'   => ['Tataouine', 32.929, 10.451, 'Tataouine'],
    ];

    /** Autres façons d'écrire une ville */
    private const ALIAS = [
        'le kef' => 'kef', 'la manouba' => 'manouba', 'manubah' => 'manouba', 'sidi bou zid' => 'sidi bouzid',
        'houmt souk' => 'djerba', 'jerba' => 'djerba', 'kassrine' => 'kasserine', 'gabes ville' => 'gabes',
        'marsa' => 'la marsa', 'el marsa' => 'la marsa',
    ];

    /** « Médenine », « medenine », « Le Kef » → même clé ('medenine', 'kef') ; '' si vide */
    public static function cle(?string $ville): string
    {
        $v = mb_strtolower(trim((string) $ville));
        $v = strtr($v, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i',
                        'ô' => 'o', 'û' => 'u', 'ù' => 'u', 'ç' => 'c', '-' => ' ', "'" => ' ']);
        $v = preg_replace('/\s+/', ' ', $v);
        return self::ALIAS[$v] ?? $v;
    }

    public static function connue(?string $ville): bool
    {
        return isset(self::VILLES[self::cle($ville)]);
    }

    /** Nom propre d'une ville connue (« bizerte » → « Bizerte »), sinon le texte tel quel */
    public static function nom(?string $ville): string
    {
        return self::VILLES[self::cle($ville)][0] ?? trim((string) $ville);
    }

    /** Gouvernorat (tel qu'écrit sur la carte SVG) ou null si ville inconnue */
    public static function gouvernorat(?string $ville): ?string
    {
        return self::VILLES[self::cle($ville)][3] ?? null;
    }

    /** Distance à vol d'oiseau en km (formule de haversine), null si une des villes est inconnue */
    public static function distance(?string $villeA, ?string $villeB): ?int
    {
        $a = self::VILLES[self::cle($villeA)] ?? null;
        $b = self::VILLES[self::cle($villeB)] ?? null;
        if ($a === null || $b === null) {
            return null;
        }
        $r = 6371;
        $dLat = deg2rad($b[1] - $a[1]);
        $dLon = deg2rad($b[2] - $a[2]);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($a[1])) * cos(deg2rad($b[1])) * sin($dLon / 2) ** 2;
        return (int) round(2 * $r * asin(sqrt($h)));
    }

    /** Position d'une ville sur le fond de carte carte-tunisie.php (même projection que OffreController::CARTE) */
    public static function position(?string $ville): ?array
    {
        $v = self::VILLES[self::cle($ville)] ?? null;
        if ($v === null) {
            return null;
        }
        return ['x' => round(16 + ($v[2] - 7.47) * 0.83016 * 80.218, 1), 'y' => round(16 + (37.55 - $v[1]) * 80.218, 1)];
    }

    /** Liste [clé => nom] triée, pour les listes déroulantes */
    public static function listeVilles(): array
    {
        $liste = array_map(fn($v) => $v[0], self::VILLES);
        asort($liste);
        return $liste;
    }
}
