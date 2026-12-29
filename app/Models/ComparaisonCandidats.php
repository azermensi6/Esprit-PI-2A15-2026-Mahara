<?php

namespace App\Models;

/**
 * P4 · Comparaison automatique des candidats d'une mission (aide à la décision du client).
 *
 * Chaque candidat reçoit une note de 0 à 100 par critère, puis un score global PONDÉRÉ :
 *     score = Σ (note du critère × poids du critère) / Σ poids
 * Le client peut changer les poids (ex : le prix compte plus que l'expérience) ; le classement est recalculé.
 * Le score aide sans décider : c'est toujours le client qui accepte ou refuse, et chaque note est expliquée.
 *
 *   adequation  : score du matching mission ↔ étudiant (compétences du portfolio, proximité, expérience, fiabilité)
 *   confiance   : note de confiance (avis clients, missions réussies, identité vérifiée, absence de réclamation)
 *   prix        : le prix le plus bas reçoit 100, les autres en proportion (prix minimum / prix proposé)
 *   experience  : 20 points par mission déjà réussie sur Mahara (plafond 100)
 */
class ComparaisonCandidats extends Model
{
    /** clé => [libellé, poids par défaut, explication] */
    public const CRITERES = [
        'adequation' => ['Adéquation à la mission', 35, 'Compétences du portfolio, proximité, expérience dans la catégorie'],
        'confiance'  => ['Note de confiance', 30, 'Avis des clients, missions réussies, identité vérifiée, sans réclamation'],
        'prix'       => ['Prix proposé', 20, 'Le prix le plus bas obtient 100, les autres en proportion'],
        'experience' => ['Expérience sur Mahara', 15, '20 points par mission réussie, 100 au maximum'],
    ];

    public static function poidsParDefaut(): array
    {
        return array_map(fn($c) => $c[1], self::CRITERES);
    }

    /**
     * Poids envoyés par le formulaire (poids_adequation, …) : entiers de 0 à 100, au moins un non nul.
     * Renvoie null si la saisie est invalide.
     */
    public static function lirePoids(array $source): ?array
    {
        $poids = [];
        foreach (array_keys(self::CRITERES) as $cle) {
            $v = filter_var($source['poids_' . $cle] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);
            if ($v === false) {
                return null;
            }
            $poids[$cle] = $v;
        }
        return array_sum($poids) > 0 ? $poids : null;
    }

    /**
     * Compare les candidatures (lignes de Candidature::candidaturesRecues d'UNE mission, refusées exclues).
     * Renvoie les candidats triés du meilleur au moins bon :
     *   [... ligne de candidature, 'notes' => [critère => 0..100], 'raisons' => [critère => texte], 'total' => 0..100, 'rang' => 1..n]
     */
    public static function comparer(array $candidatures, array $poids): array
    {
        $prixValides = array_filter(array_map(fn($c) => (float) $c['prix_propose'], $candidatures), fn($p) => $p > 0);
        $prixMin = $prixValides !== [] ? min($prixValides) : 0.0;
        $sommePoids = max(1, array_sum($poids));

        $resultat = [];
        foreach ($candidatures as $c) {
            $profil = Matching::profil((int) $c['id_etudiant']);
            if (!empty($c['ville_etudiant'])) {
                $profil['ville'] = $c['ville_etudiant'];          // ville indiquée en postulant
            }
            $match = Matching::score(
                ['id_categorie' => $c['id_categorie'], 'categorie' => $c['categorie'], 'ville' => $c['ville_mission'], 'urgente' => 0], $profil);
            $conf = Confiance::pour((int) $c['id_etudiant']);
            $prix = (float) $c['prix_propose'];
            $budget = (float) $c['budget'];

            $notes = [
                'adequation' => (int) $match['score'],
                'confiance'  => (int) $conf['score'],
                'prix'       => $prix > 0 && $prixMin > 0 ? (int) round($prixMin / $prix * 100) : 0,
                'experience' => min(100, (int) $conf['reussies'] * 20),
            ];

            if ($prix <= 0) {
                $raisonPrix = 'Aucun prix proposé';
            } elseif ($budget > 0) {
                $ecart = (int) round(($prix - $budget) / $budget * 100);
                $raisonPrix = number_format($prix, 2, ',', ' ') . ' TND' . ($ecart < 0 ? ' · ' . abs($ecart) . ' % sous votre budget' : ($ecart > 0 ? ' · ' . $ecart . ' % au-dessus de votre budget' : ' · égal à votre budget'));
            } else {
                $raisonPrix = number_format($prix, 2, ',', ' ') . ' TND';
            }
            $raisons = [
                'adequation' => $match['raisons'] !== [] ? implode(' · ', $match['raisons']) : 'Aucun point commun repéré avec la mission',
                'confiance'  => $conf['libelle'] . ' · ' . (int) $conf['nb_avis'] . ' avis' . ($conf['verifie'] ? ' · identité vérifiée' : ''),
                'prix'       => $raisonPrix,
                'experience' => (int) $conf['reussies'] . ' mission(s) réussie(s)',
            ];

            $total = 0.0;
            foreach ($notes as $cle => $note) {
                $total += $note * ($poids[$cle] ?? 0);
            }
            $resultat[] = $c + [
                'notes'    => $notes,
                'raisons'  => $raisons,
                'total'    => round($total / $sommePoids, 1),
                'distance' => $match['distance'],
            ];
        }

        // Meilleur score d'abord ; à égalité, la candidature la plus ancienne
        usort($resultat, fn($a, $b) => [$b['total'], $a['date_candidature']] <=> [$a['total'], $b['date_candidature']]);
        foreach ($resultat as $i => &$r) {
            $r['rang'] = $i + 1;
        }
        unset($r);
        return $resultat;
    }

    /** Critère le plus fort d'un candidat (« points forts » affichés sous le classement) */
    public static function pointFort(array $candidat): string
    {
        $notes = $candidat['notes'];
        arsort($notes);
        return self::CRITERES[array_key_first($notes)][0];
    }
}
