<?php

namespace App\Models;

use PDOException;

/**
 * Métier avancé · Matching intelligent mission ↔ étudiant (score sur 100, EXPLIQUÉ).
 *
 * Correction de conception : les compétences du portfolio (table competence) et les catégories de mission
 * (table categorie) n'avaient aucun lien. La table categorie_competence fait le pont ; si une catégorie n'a
 * pas encore de correspondance, on compare les noms (« Design » ↔ « Design graphique »).
 * Le score n'est pas une boîte noire : chaque point gagné est accompagné de sa raison.
 *
 *   Compétence correspondante (portfolio)        40
 *   Proximité (même ville / distance / à distance) 20
 *   Expérience (mission déjà réussie, même catégorie) 15
 *   Fiabilité (carte étudiante vérifiée, note)    15
 *   Mission urgente                               10
 */
class Matching extends Model
{
    public const POIDS = ['competence' => 40, 'proximite' => 20, 'experience' => 15, 'fiabilite' => 15, 'urgence' => 10];

    private static ?array $correspondances = null;

    /** Profil d'un étudiant utile au matching (une requête par information, mis en cache par la page) */
    public static function profil(int $idEtudiant): array
    {
        $db = self::db();
        $id = ['id' => $idEtudiant];

        $stmt = $db->prepare('SELECT DISTINCT r.id_competence, c.nom FROM realisation r JOIN competence c ON c.id_competence = r.id_competence WHERE r.id_etudiant = :id');
        $stmt->execute($id);
        $competences = $stmt->fetchAll(\PDO::FETCH_KEY_PAIR);

        $ville = null;
        try {
            $stmt = $db->prepare('SELECT ville FROM utilisateur WHERE id_utilisateur = :id');
            $stmt->execute($id);
            $ville = $stmt->fetchColumn() ?: null;
            if ($ville === null) {                                     // à défaut : la ville indiquée à la dernière candidature
                $stmt = $db->prepare("SELECT ville_etudiant FROM candidature WHERE id_etudiant = :id AND ville_etudiant IS NOT NULL ORDER BY id_candidature DESC LIMIT 1");
                $stmt->execute($id);
                $ville = $stmt->fetchColumn() ?: null;
            }
        } catch (PDOException) {
        }

        // Missions réussies par catégorie (livrées ou payées)
        $stmt = $db->prepare(
            "SELECT m.id_categorie, COUNT(*) FROM candidature c
             JOIN mission m ON m.id_mission = c.id_mission
             LEFT JOIN paiement p ON p.id_candidature = c.id_candidature
             WHERE c.id_etudiant = :id AND (c.statut = 'livree' OR p.statut = 'libere')
             GROUP BY m.id_categorie"
        );
        $stmt->execute($id);
        $reussies = array_map('intval', $stmt->fetchAll(\PDO::FETCH_KEY_PAIR));

        $stmt = $db->prepare("SELECT COUNT(*) FROM verification_etudiant WHERE id_etudiant = :id AND statut = 'verifiee'");
        $stmt->execute($id);
        $verifie = (int) $stmt->fetchColumn() > 0;

        $note = null;
        try {
            $stmt = $db->prepare('SELECT AVG(a.note) FROM avis a JOIN candidature c ON c.id_candidature = a.id_candidature WHERE c.id_etudiant = :id');
            $stmt->execute($id);
            $note = $stmt->fetchColumn();
            $note = $note !== null && $note !== false ? (float) $note : null;
        } catch (PDOException) {
        }

        return ['competences' => $competences, 'ville' => $ville, 'reussies' => $reussies, 'verifie' => $verifie, 'note' => $note];
    }

    /**
     * Score d'une mission pour un profil : ['score' => 0..100, 'raisons' => [texte, …], 'distance' => km|null]
     * $mission doit contenir id_categorie, categorie (nom), ville, et si possible urgente.
     */
    public static function score(array $mission, array $profil): array
    {
        $score = 0;
        $raisons = [];

        // 1. Compétence
        $liees = self::competencesDe((int) $mission['id_categorie']);
        $communes = array_intersect_key($profil['competences'], array_flip($liees));
        if ($communes !== []) {
            $score += self::POIDS['competence'];
            $raisons[] = 'Votre portfolio montre : ' . implode(', ', array_slice($communes, 0, 2));
        } elseif ($liees === [] && !empty($mission['categorie'])) {
            foreach ($profil['competences'] as $nom) {                 // pas de correspondance enregistrée : comparaison des noms
                if (self::nomsProches($nom, $mission['categorie'])) {
                    $score += (int) round(self::POIDS['competence'] * 0.75);
                    $raisons[] = 'Compétence proche : ' . $nom;
                    break;
                }
            }
        }

        // 2. Proximité
        $distance = null;
        if (empty($mission['ville'])) {
            $score += self::POIDS['proximite'];
            $raisons[] = 'Mission à distance';
        } elseif ($profil['ville'] !== null) {
            $distance = Tunisie::distance($profil['ville'], $mission['ville']);
            if (Tunisie::cle($profil['ville']) === Tunisie::cle($mission['ville']) || $distance === 0) {
                $score += self::POIDS['proximite'];
                $raisons[] = 'Dans votre ville (' . Tunisie::nom($mission['ville']) . ')';
            } elseif ($distance !== null && $distance <= 60) {
                $score += 15;
                $raisons[] = 'À ' . $distance . ' km de chez vous';
            } elseif ($distance !== null && $distance <= 150) {
                $score += 8;
                $raisons[] = 'À ' . $distance . ' km';
            }
        }

        // 3. Expérience
        if (($profil['reussies'][(int) $mission['id_categorie']] ?? 0) > 0) {
            $score += self::POIDS['experience'];
            $raisons[] = 'Vous avez déjà réussi une mission « ' . ($mission['categorie'] ?? 'de ce type') . ' »';
        }

        // 4. Fiabilité
        if ($profil['verifie']) {
            $score += 10;
            $raisons[] = 'Étudiant vérifié';
        }
        if ($profil['note'] !== null && $profil['note'] >= 4) {
            $score += 5;
            $raisons[] = 'Très bien noté (' . number_format($profil['note'], 1, ',', '') . '/5)';
        }

        // 5. Urgence
        if (!empty($mission['urgente'])) {
            $score += self::POIDS['urgence'];
            $raisons[] = 'Urgente : le client répondra vite';
        }

        return ['score' => min(100, $score), 'raisons' => $raisons, 'distance' => $distance];
    }

    /** Ids des compétences liées à une catégorie (table categorie_competence) */
    private static function competencesDe(int $idCategorie): array
    {
        if (self::$correspondances === null) {
            self::$correspondances = [];
            try {
                foreach (self::db()->query('SELECT id_categorie, id_competence FROM categorie_competence') as $l) {
                    self::$correspondances[(int) $l['id_categorie']][] = (int) $l['id_competence'];
                }
            } catch (PDOException) {
            }
        }
        return self::$correspondances[$idCategorie] ?? [];
    }

    private static function nomsProches(string $a, string $b): bool
    {
        $a = Tunisie::cle($a);                                         // minuscules sans accents
        $b = Tunisie::cle($b);
        return $a !== '' && $b !== '' && (str_contains($a, $b) || str_contains($b, $a)
            || (strlen($a) > 4 && strlen($b) > 4 && substr($a, 0, 5) === substr($b, 0, 5)));
    }
}
