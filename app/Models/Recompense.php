<?php

namespace App\Models;

/**
 * Module P1 · métier avancé : récompenses de l'étudiant (points, niveau, badges).
 *
 * Rien n'est stocké : tout est recalculé à partir de l'activité réelle (réalisations, vérification,
 * candidatures, paiements). Supprimer une réalisation retire donc aussi ses points : le score reste juste.
 * Cette classe ne fait aucune requête SQL : elle reçoit les compteurs (voir PortfolioController::statsRecompenses).
 */
class Recompense
{
    /** Points gagnés par action */
    public const POINTS = [
        'realisation' => 10,   // chaque réalisation publiée
        'lien'        => 5,    // bonus : la réalisation a un lien (Behance, GitHub…)
        'description' => 5,    // bonus : description détaillée (50 caractères ou plus)
        'verifie'     => 25,   // carte étudiante vérifiée
        'acceptee'    => 20,   // candidature acceptée par un client
        'payee'       => 30,   // mission terminée et payée
    ];

    /** Niveaux : points minimum => nom */
    public const NIVEAUX = [0 => 'Débutant', 50 => 'Apprenti', 120 => 'Confirmé', 250 => 'Expert', 500 => 'Maître'];

    /**
     * $s : realisations, competences (distinctes), max_par_competence, competence_max (nom),
     *      avec_lien, avec_description, verifie (bool), acceptees, payees
     */
    public static function calculer(array $s): array
    {
        $p = self::POINTS;
        $points = $s['realisations'] * $p['realisation']
                + $s['avec_lien'] * $p['lien']
                + $s['avec_description'] * $p['description']
                + ($s['verifie'] ? $p['verifie'] : 0)
                + $s['acceptees'] * $p['acceptee']
                + $s['payees'] * $p['payee']
                + ($s['points_citoyens'] ?? 0);              // métier avancé : points des missions citoyennes

        // Niveau atteint et progression vers le suivant
        $seuils = array_keys(self::NIVEAUX);
        $niveau = 0;
        foreach ($seuils as $i => $seuil) {
            if ($points >= $seuil) {
                $niveau = $i;
            }
        }
        $min = $seuils[$niveau];
        $max = $seuils[$niveau + 1] ?? null;

        return [
            'points'      => $points,
            'niveau'      => self::NIVEAUX[$min],
            'rang'        => $niveau + 1,
            'suivant'     => $max !== null ? self::NIVEAUX[$max] : null,
            'manque'      => $max !== null ? $max - $points : 0,
            'progression' => $max !== null ? (int) round(($points - $min) / ($max - $min) * 100) : 100,
            'badges'      => self::badges($s),
        ];
    }

    /** Liste de tous les badges, obtenus ou non, avec la progression vers chacun */
    private static function badges(array $s): array
    {
        $specialite = $s['competence_max'] ? 'Spécialiste ' . $s['competence_max'] : 'Spécialiste';
        // [code, titre, description, icône, valeur actuelle, objectif]
        $liste = [
            ['premier-pas', 'Premier pas', 'Publier votre première réalisation', 'flag', $s['realisations'], 1],
            ['productif', 'Productif', 'Publier 5 réalisations', 'bolt', $s['realisations'], 5],
            ['prolifique', 'Prolifique', 'Publier 10 réalisations', 'fire', $s['realisations'], 10],
            ['polyvalent', 'Polyvalent', 'Montrer 3 compétences différentes', 'layers', $s['competences'], 3],
            ['specialiste', $specialite, '3 réalisations dans la même compétence', 'target', $s['max_par_competence'], 3],
            ['vitrine', 'Vitrine en ligne', '3 réalisations avec un lien', 'link', $s['avec_lien'], 3],
            ['conteur', 'Conteur', '3 descriptions détaillées (50 caractères ou plus)', 'pen', $s['avec_description'], 3],
            ['verifie', 'Étudiant vérifié', 'Faire vérifier votre carte étudiante', 'shield', $s['verifie'] ? 1 : 0, 1],
            ['premiere-mission', 'Première mission', 'Être choisi par un client', 'handshake', $s['acceptees'], 1],
            ['pro', 'Pro de Mahara', 'Terminer 3 missions payées', 'trophy', $s['payees'], 3],
            ['citoyen', 'Citoyen engagé', 'Participer à une mission citoyenne (municipalité, association)', 'heart', $s['citoyennes'] ?? 0, 1],
        ];

        return array_map(fn(array $b) => [
            'code'        => $b[0],
            'titre'       => $b[1],
            'description' => $b[2],
            'icone'       => $b[3],
            'obtenu'      => $b[4] >= $b[5],
            'actuel'      => min($b[4], $b[5]),
            'objectif'    => $b[5],
        ], $liste);
    }

    /** Codes des badges obtenus (pour détecter les nouveaux après une action) */
    public static function codesObtenus(array $resultat): array
    {
        return array_column(array_filter($resultat['badges'], fn($b) => $b['obtenu']), 'titre', 'code');
    }
}
