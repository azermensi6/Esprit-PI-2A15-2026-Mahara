<?php

namespace App\Models;

/**
 * Métier avancé · lieu exact d'une mission « sur place » (Google Maps).
 *
 * Corrections de conception :
 *   - une mission peut être « à distance » : pas de lieu, pas de carte ;
 *   - l'adresse exacte d'un client (souvent son domicile ou son commerce) n'est PAS publique :
 *     avant l'acceptation, les étudiants voient une zone d'environ 1 km ; le point exact et l'adresse
 *     sont visibles seulement par le client, l'admin et l'étudiant dont la candidature est acceptée ;
 *   - la position de l'étudiant (géolocalisation du navigateur) sert uniquement au calcul de la distance
 *     et à l'itinéraire, dans son navigateur : elle n'est jamais envoyée ni enregistrée par Mahara.
 */
class Lieu extends Model
{
    // Cadre géographique de la Tunisie (une mission sur place doit s'y trouver)
    public const LAT_MIN = 30.2;
    public const LAT_MAX = 37.6;
    public const LNG_MIN = 7.5;
    public const LNG_MAX = 11.7;
    public const RAYON_APPROX = 1000;   // mètres

    /** Valide les champs du formulaire ; renvoie [latitude|null, longitude|null, adresse|null, erreur|null] */
    public static function depuisFormulaire(array $post): array
    {
        if (($post['lieu'] ?? 'distance') !== 'sur_place') {
            return [null, null, null, null];
        }
        $lat = filter_var($post['latitude'] ?? '', FILTER_VALIDATE_FLOAT);
        $lng = filter_var($post['longitude'] ?? '', FILTER_VALIDATE_FLOAT);
        $adresse = trim((string) ($post['adresse'] ?? ''));
        if ($lat === false || $lng === false) {
            return [null, null, null, 'Placez le lieu de la mission sur la carte (ou utilisez votre position).'];
        }
        if ($lat < self::LAT_MIN || $lat > self::LAT_MAX || $lng < self::LNG_MIN || $lng > self::LNG_MAX) {
            return [null, null, null, 'Le lieu de la mission doit se trouver en Tunisie.'];
        }
        if (mb_strlen($adresse) > 255) {
            return [null, null, null, 'L\'adresse est trop longue (255 caractères au plus).'];
        }
        return [round($lat, 6), round($lng, 6), $adresse !== '' ? $adresse : null, null];
    }

    /**
     * Qui peut voir le point exact ? Le client propriétaire, l'admin, et l'étudiant dont la candidature est acceptée.
     * Renvoie 'exact', 'approx' (mission ouverte : zone d'environ 1 km) ou null (pas d'accès).
     */
    public static function acces(array $mission, ?array $user): ?string
    {
        if ($user !== null) {
            if ($user['role'] === 'admin' || (int) $mission['id_client'] === $user['id']) {
                return 'exact';
            }
            if ($user['role'] === 'etudiant') {
                $stmt = self::db()->prepare(
                    "SELECT 1 FROM candidature WHERE id_mission = :m AND id_etudiant = :e AND statut IN ('acceptee', 'livree')"
                );
                $stmt->execute(['m' => $mission['id_mission'], 'e' => $user['id']]);
                if ($stmt->fetchColumn()) {
                    return 'exact';
                }
            }
        }
        return $mission['statut'] === 'ouverte' ? 'approx' : null;
    }

    /** Point affiché : exact, ou arrondi (≈ 1 km) pour ne pas révéler l'adresse */
    public static function point(array $mission, string $acces): array
    {
        $lat = (float) $mission['latitude'];
        $lng = (float) $mission['longitude'];
        if ($acces !== 'exact') {
            $lat = round($lat, 2);
            $lng = round($lng, 2);
        }
        return ['lat' => $lat, 'lng' => $lng, 'exact' => $acces === 'exact'];
    }

    public static function aUnLieu(array $mission): bool
    {
        return isset($mission['latitude'], $mission['longitude']) && $mission['latitude'] !== null;
    }
}
