<?php

namespace App\Models;

use PDOException;

/**
 * Métier avancé · P5 Formations : inscriptions, fin de formation, certificats, forum.
 *
 * Corrections de conception :
 *   - Il n'existait AUCUNE table d'inscription : impossible de savoir qui suit quelle formation,
 *     donc impossible de délivrer un certificat ou de réserver le forum aux participants.
 *   - Un certificat doit être MÉRITÉ et VÉRIFIABLE : règle de durée minimale + code unique imprimé,
 *     vérifiable publiquement (index.php?page=verifier-certificat&code=…) pour éviter les faux.
 *   - Le PDF est produit par l'impression du navigateur (« Enregistrer en PDF ») : aucune bibliothèque
 *     externe (bloquée par la CSP) et un rendu identique à l'écran.
 *
 * Règle de fin : on considère un rythme de 3 heures de formation par jour. La formation peut être marquée
 * terminée au plus tôt (durée / 3) jours après son début, ou après l'inscription si l'étudiant s'est inscrit plus tard.
 */
class InscriptionFormation extends Model
{
    public const HEURES_PAR_JOUR = 3;

    public static function trouver(int $idFormation, int $idEtudiant): ?array
    {
        try {
            $stmt = self::db()->prepare('SELECT * FROM inscription_formation WHERE id_formation = :f AND id_etudiant = :e');
            $stmt->execute(['f' => $idFormation, 'e' => $idEtudiant]);
            return $stmt->fetch() ?: null;
        } catch (PDOException) {
            return null;
        }
    }

    public static function inscrire(int $idFormation, int $idEtudiant): bool
    {
        $stmt = self::db()->prepare('INSERT IGNORE INTO inscription_formation (id_formation, id_etudiant) VALUES (:f, :e)');
        $stmt->execute(['f' => $idFormation, 'e' => $idEtudiant]);
        return $stmt->rowCount() > 0;
    }

    public static function nombreInscrits(int $idFormation): int
    {
        try {
            $stmt = self::db()->prepare('SELECT COUNT(*) FROM inscription_formation WHERE id_formation = :f');
            $stmt->execute(['f' => $idFormation]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException) {
            return 0;
        }
    }

    /** Date à partir de laquelle la formation peut être marquée terminée (Y-m-d) */
    public static function dateFinPossible(?string $dateDebut, int $dureeHeures, string $dateInscription): string
    {
        // Départ = la date la plus tardive entre le début de la formation et l'inscription :
        // un étudiant inscrit en retard doit quand même suivre toute la durée.
        $inscription = substr($dateInscription, 0, 10);
        $depart = $dateDebut !== null && $dateDebut > $inscription ? $dateDebut : $inscription;
        $jours  = max(1, (int) ceil($dureeHeures / self::HEURES_PAR_JOUR));
        return date('Y-m-d', strtotime($depart . ' +' . $jours . ' days'));
    }

    /** Termine la formation et génère le code du certificat ; renvoie le code ou un message d'erreur */
    public static function terminer(int $idFormation, int $idEtudiant, ?string $dateDebut, int $dureeHeures, string $titre): array
    {
        $ins = self::trouver($idFormation, $idEtudiant);
        if ($ins === null) {
            return [null, 'Inscrivez-vous d\'abord à cette formation.'];
        }
        if ($ins['statut'] === 'terminee') {
            return [$ins['code_certificat'], null];
        }
        $possible = self::dateFinPossible($dateDebut, $dureeHeures, $ins['date_inscription']);
        if (date('Y-m-d') < $possible) {
            return [null, 'Cette formation dure ' . $dureeHeures . ' h : vous pourrez la terminer à partir du ' . date('d/m/Y', strtotime($possible)) . '.'];
        }
        $code = strtoupper(bin2hex(random_bytes(6)));             // 12 caractères, unique (contrainte UNIQUE)
        self::db()->prepare("UPDATE inscription_formation SET statut = 'terminee', date_fin = NOW(), code_certificat = :c WHERE id_inscription = :id")
            ->execute(['c' => $code, 'id' => $ins['id_inscription']]);
        Notification::envoyer($idEtudiant, 'formation', '🎓 Bravo ! Votre certificat « ' . $titre . ' » est prêt.', 'index.php?page=certificat&code=' . $code);
        return [$code, null];
    }

    /** Certificat par son code (pour l'affichage et la vérification publique) */
    public static function certificat(string $code): ?array
    {
        if (!preg_match('/^[A-F0-9]{12}$/', $code)) {
            return null;
        }
        try {
            $stmt = self::db()->prepare(
                "SELECT i.*, f.titre, f.duree_heures, f.niveau, f.mode, cf.nom AS categorie, u.prenom, u.nom
                 FROM inscription_formation i
                 JOIN formation f ON f.id_formation = i.id_formation
                 JOIN categorie_formation cf ON cf.id_categorie_formation = f.id_categorie_formation
                 JOIN utilisateur u ON u.id_utilisateur = i.id_etudiant
                 WHERE i.code_certificat = :c AND i.statut = 'terminee'"
            );
            $stmt->execute(['c' => $code]);
            return $stmt->fetch() ?: null;
        } catch (PDOException) {
            return null;
        }
    }

    // ---------- Forum de la formation ----------

    /** Messages du forum, regroupés : [sujet + ['reponses' => […]]] (les plus récents d'abord) */
    public static function forum(int $idFormation): array
    {
        try {
            $stmt = self::db()->prepare(
                "SELECT fm.*, CONCAT(u.prenom, ' ', LEFT(u.nom, 1), '.') AS auteur, u.role
                 FROM forum_message fm JOIN utilisateur u ON u.id_utilisateur = fm.id_utilisateur
                 WHERE fm.id_formation = :f ORDER BY fm.id_forum"
            );
            $stmt->execute(['f' => $idFormation]);
            $tous = $stmt->fetchAll();
        } catch (PDOException) {
            return [];
        }
        $sujets = [];
        foreach ($tous as $m) {
            if ($m['id_parent'] === null) {
                $sujets[(int) $m['id_forum']] = $m + ['reponses' => []];
            }
        }
        foreach ($tous as $m) {
            if ($m['id_parent'] !== null && isset($sujets[(int) $m['id_parent']])) {
                $sujets[(int) $m['id_parent']]['reponses'][] = $m;
            }
        }
        return array_reverse(array_values($sujets));
    }

    public static function dernierMessage(int $idFormation): int
    {
        try {
            $stmt = self::db()->prepare('SELECT COALESCE(MAX(id_forum), 0) FROM forum_message WHERE id_formation = :f');
            $stmt->execute(['f' => $idFormation]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException) {
            return 0;
        }
    }

    /** Publie un message ; renvoie une erreur ou null */
    public static function publier(int $idFormation, int $idUtilisateur, string $contenu, ?int $idParent): ?string
    {
        $contenu = trim($contenu);
        if (mb_strlen($contenu) < 2 || mb_strlen($contenu) > 2000) {
            return 'Le message doit contenir entre 2 et 2000 caractères.';
        }
        if ($idParent !== null) {                                    // on répond à un sujet de CETTE formation
            $stmt = self::db()->prepare('SELECT id_utilisateur FROM forum_message WHERE id_forum = :p AND id_formation = :f AND id_parent IS NULL');
            $stmt->execute(['p' => $idParent, 'f' => $idFormation]);
            $auteurSujet = $stmt->fetchColumn();
            if ($auteurSujet === false) {
                return 'Sujet introuvable.';
            }
        }
        self::db()->prepare('INSERT INTO forum_message (contenu, id_formation, id_utilisateur, id_parent) VALUES (:c, :f, :u, :p)')
            ->execute(['c' => $contenu, 'f' => $idFormation, 'u' => $idUtilisateur, 'p' => $idParent]);
        if ($idParent !== null && (int) $auteurSujet !== $idUtilisateur) {
            Notification::envoyer((int) $auteurSujet, 'formation', '💬 Nouvelle réponse à votre sujet dans le forum de la formation.', 'index.php?page=formation-detail&id=' . $idFormation . '#forum');
        }
        return null;
    }
}
