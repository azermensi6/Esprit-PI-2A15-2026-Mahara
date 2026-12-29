<?php

namespace App\Models;

use PDOException;

/**
 * Métier avancé · Avis des clients et NOTE DE CONFIANCE de l'étudiant freelance (sur 100).
 *
 * Correction de conception : un avis n'a de valeur que s'il est vérifiable. Règles :
 *   - seul le CLIENT de la mission peut noter, et seulement après le paiement libéré
 *     (ou la participation validée pour une mission citoyenne) ;
 *   - un seul avis par mission (UNIQUE sur id_candidature) : pas de faux avis en série ;
 *   - la note de confiance ne repose pas que sur les étoiles : elle combine plusieurs signaux.
 *
 *   Moyenne des avis (sur 5)                    40 points
 *   Missions menées à bien                      25 points (5 par mission, plafonné)
 *   Carte étudiante vérifiée                    15 points
 *   Taux de missions sans réclamation           20 points
 *   (sans aucun avis : la partie « avis » vaut 20/40, ni bonus ni pénalité)
 */
class Confiance extends Model
{
    /** Le client peut-il noter cette candidature ? */
    public static function peutNoter(array $c, int $idClient): bool
    {
        return (int) ($c['id_client'] ?? 0) === $idClient
            && empty($c['note_avis'] ?? null)
            && (($c['statut_paiement'] ?? null) === 'libere'
                || (($c['type_mission'] ?? '') === 'citoyenne' && ($c['statut'] ?? '') === 'livree'));
    }

    /** Enregistre l'avis après contrôle des règles ; renvoie un message d'erreur ou null */
    public static function noter(int $idCandidature, int $idClient, int $note, string $commentaire): ?string
    {
        $c = Candidature::infos($idCandidature);
        if (!$c) {
            return 'Candidature introuvable.';
        }
        $stmt = self::db()->prepare('SELECT note FROM avis WHERE id_candidature = :id');
        $stmt->execute(['id' => $idCandidature]);
        $c['note_avis'] = $stmt->fetchColumn() ?: null;
        if (!self::peutNoter($c, $idClient)) {
            return 'Vous pourrez noter l\'étudiant une fois la mission terminée et payée (un seul avis par mission).';
        }
        if ($note < 1 || $note > 5) {
            return 'La note doit être comprise entre 1 et 5 étoiles.';
        }
        if (mb_strlen($commentaire) > 500) {
            return 'Le commentaire ne doit pas dépasser 500 caractères.';
        }
        self::db()->prepare('INSERT INTO avis (note, commentaire, id_candidature) VALUES (:n, :c, :id)')
            ->execute(['n' => $note, 'c' => $commentaire !== '' ? $commentaire : null, 'id' => $idCandidature]);
        Notification::envoyer((int) $c['id_etudiant'], 'avis', '⭐ Nouvel avis (' . $note . '/5) pour « ' . $c['titre'] . ' »', 'index.php?page=profil-etudiant&id=' . (int) $c['id_etudiant']);
        return null;
    }

    /** Note de confiance et détail des signaux pour un étudiant */
    public static function pour(int $idEtudiant): array
    {
        $db = self::db();
        $id = ['id' => $idEtudiant];
        try {
            $stmt = $db->prepare('SELECT COUNT(*) AS nb, AVG(a.note) AS moyenne FROM avis a JOIN candidature c ON c.id_candidature = a.id_candidature WHERE c.id_etudiant = :id');
            $stmt->execute($id);
            $avis = $stmt->fetch();
        } catch (PDOException) {
            $avis = ['nb' => 0, 'moyenne' => null];
        }

        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM candidature c LEFT JOIN paiement p ON p.id_candidature = c.id_candidature
             WHERE c.id_etudiant = :id AND (p.statut = 'libere' OR c.statut = 'livree')"
        );
        $stmt->execute($id);
        $reussies = (int) $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COUNT(*) FROM verification_etudiant WHERE id_etudiant = :id AND statut = 'verifiee'");
        $stmt->execute($id);
        $verifie = (int) $stmt->fetchColumn() > 0;

        // Réclamations liées à ses missions (automatiques ou déposées) qui ont été jugées fondées contre lui
        try {
            $stmt = $db->prepare(
                "SELECT COUNT(*) FROM reclamation r JOIN candidature c ON c.id_candidature = r.id_candidature
                 WHERE c.id_etudiant = :id AND r.statut = 'resolue' AND r.regle_auto = 'livraison_non_confirmee'"
            );
            $stmt->execute($id);
            $litiges = (int) $stmt->fetchColumn();
        } catch (PDOException) {
            $litiges = 0;
        }

        $nbAvis  = (int) $avis['nb'];
        $moyenne = $avis['moyenne'] !== null ? round((float) $avis['moyenne'], 1) : null;

        $pAvis      = $moyenne !== null ? (int) round($moyenne / 5 * 40) : 20;
        $pMissions  = min(25, $reussies * 5);
        $pVerifie   = $verifie ? 15 : 0;
        $pLitiges   = $reussies + $litiges > 0 ? (int) round(20 * $reussies / ($reussies + $litiges)) : 10;
        $score      = $pAvis + $pMissions + $pVerifie + $pLitiges;

        return [
            'score'    => $score,
            'niveau'   => $score >= 75 ? 'eleve' : ($score >= 50 ? 'moyen' : 'faible'),
            'libelle'  => $score >= 75 ? 'Confiance élevée' : ($score >= 50 ? 'Confiance moyenne' : 'Nouveau ou peu d\'historique'),
            'moyenne'  => $moyenne,
            'nb_avis'  => $nbAvis,
            'reussies' => $reussies,
            'verifie'  => $verifie,
            'detail'   => ['Avis clients' => $pAvis . '/40', 'Missions réussies' => $pMissions . '/25',
                           'Identité vérifiée' => $pVerifie . '/15', 'Sans réclamation' => $pLitiges . '/20'],
        ];
    }

    /** Derniers avis reçus par un étudiant */
    public static function avis(int $idEtudiant, int $limite = 10): array
    {
        try {
            $stmt = self::db()->prepare(
                "SELECT a.note, a.commentaire, a.date_avis, m.titre, CONCAT(u.prenom, ' ', LEFT(u.nom, 1), '.') AS client
                 FROM avis a JOIN candidature c ON c.id_candidature = a.id_candidature
                 JOIN mission m ON m.id_mission = c.id_mission
                 JOIN utilisateur u ON u.id_utilisateur = m.id_client
                 WHERE c.id_etudiant = :id ORDER BY a.id_avis DESC LIMIT :n"
            );
            $stmt->bindValue('id', $idEtudiant, \PDO::PARAM_INT);
            $stmt->bindValue('n', $limite, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException) {
            return [];
        }
    }

    /** Étoiles en HTML (échappé) : ★★★★☆ */
    public static function etoiles(?float $note): string
    {
        if ($note === null) {
            return '<span class="etoiles" aria-label="Pas encore noté"><span class="vide">☆☆☆☆☆</span></span>';
        }
        $pleines = (int) round($note);
        return '<span class="etoiles" aria-label="' . e(number_format($note, 1, ',', '')) . ' sur 5">'
             . str_repeat('★', $pleines) . '<span class="vide">' . str_repeat('☆', 5 - $pleines) . '</span></span>';
    }
}
