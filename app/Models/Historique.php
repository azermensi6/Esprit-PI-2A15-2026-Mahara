<?php

namespace App\Models;

use PDO;
use PDOException;

/**
 * P4 · Historique des candidatures et des paiements (traçabilité).
 * Chaque changement de statut est enregistré : ancien statut, nouveau statut, qui, quand et pourquoi.
 *   candidature 1 ---- N historique_candidature
 *   paiement    1 ---- N historique_paiement
 *
 * Comme les notifications, l'historique ne doit jamais bloquer l'action principale :
 * si la base n'est pas encore mise à jour (script database/p4-candidatures-paiements.sql), rien n'est enregistré.
 */
class Historique extends Model
{
    /** Libellés des statuts affichés dans les historiques */
    public const LIBELLES = [
        'en_attente' => 'En attente', 'acceptee' => 'Acceptée', 'refusee' => 'Refusée', 'livree' => 'Livrée',
        'bloque' => 'Bloqué chez Mahara', 'libere' => 'Libéré', 'rembourse' => 'Remboursé',
    ];

    /** Ajoute un événement à l'historique d'une candidature */
    public static function candidature(int $idCandidature, ?string $ancien, string $nouveau, ?int $idActeur = null, ?string $raison = null): void
    {
        self::ajouter('historique_candidature', 'id_candidature', $idCandidature, $ancien, $nouveau, $idActeur, $raison);
    }

    /** Ajoute un événement à l'historique d'un paiement */
    public static function paiement(int $idPaiement, ?string $ancien, string $nouveau, ?int $idActeur = null, ?string $raison = null): void
    {
        self::ajouter('historique_paiement', 'id_paiement', $idPaiement, $ancien, $nouveau, $idActeur, $raison);
    }

    /** $table et $colonne viennent du code (jamais de l'utilisateur) : seules les valeurs sont des paramètres */
    private static function ajouter(string $table, string $colonne, int $id, ?string $ancien, string $nouveau, ?int $idActeur, ?string $raison): void
    {
        try {
            $stmt = self::db()->prepare(
                "INSERT INTO $table ($colonne, ancien_statut, nouveau_statut, id_acteur, raison)
                 VALUES (:id, :ancien, :nouveau, :acteur, :raison)"
            );
            $stmt->execute([
                'id'      => $id,
                'ancien'  => $ancien,
                'nouveau' => $nouveau,
                'acteur'  => $idActeur,
                'raison'  => $raison !== null && trim($raison) !== '' ? mb_substr(trim($raison), 0, 500) : null,
            ]);
        } catch (PDOException) {
            // base pas encore mise à jour : l'action principale continue
        }
    }

    /**
     * Historiques de plusieurs candidatures en une requête : [id_candidature => [événements…]].
     * Les identifiants viennent d'une liste déjà filtrée par le contrôleur (candidatures de l'utilisateur connecté).
     */
    public static function pourCandidatures(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn(int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }
        try {
            $stmt = self::db()->prepare(
                'SELECT h.*, u.prenom AS prenom_acteur, u.nom AS nom_acteur, u.role AS role_acteur
                 FROM historique_candidature h
                 LEFT JOIN utilisateur u ON u.id_utilisateur = h.id_acteur
                 WHERE h.id_candidature IN (' . implode(',', array_fill(0, count($ids), '?')) . ')
                 ORDER BY h.id_candidature, h.date_action, h.id_historique'
            );
            $stmt->execute($ids);
        } catch (PDOException) {
            return [];
        }
        $resultat = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $resultat[(int) $ligne['id_candidature']][] = $ligne;
        }
        return $resultat;
    }

    /** Historique d'un paiement (le plus ancien d'abord) */
    public static function pourPaiement(int $idPaiement): array
    {
        try {
            $stmt = self::db()->prepare(
                'SELECT h.*, u.prenom AS prenom_acteur, u.nom AS nom_acteur, u.role AS role_acteur
                 FROM historique_paiement h
                 LEFT JOIN utilisateur u ON u.id_utilisateur = h.id_acteur
                 WHERE h.id_paiement = :id
                 ORDER BY h.date_action, h.id_historique'
            );
            $stmt->execute(['id' => $idPaiement]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            return [];
        }
    }

    /**
     * Back office : derniers événements de toutes les candidatures (ou d'une seule si $idCandidature > 0).
     * Renvoie null si la table n'existe pas encore (la vue invite alors à mettre à jour la base).
     */
    public static function dernieresCandidatures(int $idCandidature = 0, int $limite = 300): ?array
    {
        $sql = 'SELECT h.*, c.id_mission, m.titre AS mission,
                       et.prenom AS prenom_etudiant, et.nom AS nom_etudiant,
                       u.prenom AS prenom_acteur, u.nom AS nom_acteur, u.role AS role_acteur
                FROM historique_candidature h
                JOIN candidature c ON c.id_candidature = h.id_candidature
                JOIN mission m ON m.id_mission = c.id_mission
                JOIN utilisateur et ON et.id_utilisateur = c.id_etudiant
                LEFT JOIN utilisateur u ON u.id_utilisateur = h.id_acteur'
             . ($idCandidature > 0 ? ' WHERE h.id_candidature = :id' : '')
             . ' ORDER BY h.date_action DESC, h.id_historique DESC LIMIT :limite';
        try {
            $stmt = self::db()->prepare($sql);
            if ($idCandidature > 0) {
                $stmt->bindValue('id', $idCandidature, PDO::PARAM_INT);
            }
            $stmt->bindValue('limite', max(1, min(1000, $limite)), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            return null;
        }
    }

    /** « Yasmine Ben Ali (client) » / « Automatique » : auteur lisible d'un événement */
    public static function acteur(array $evenement): string
    {
        if (empty($evenement['prenom_acteur']) && empty($evenement['nom_acteur'])) {
            return 'Automatique';
        }
        $roles = ['etudiant' => 'étudiant', 'client' => 'client', 'admin' => 'admin', 'recruteur' => 'recruteur'];
        return trim($evenement['prenom_acteur'] . ' ' . $evenement['nom_acteur'])
             . ' (' . ($roles[$evenement['role_acteur'] ?? ''] ?? 'membre') . ')';
    }

    /** « En attente → Acceptée » */
    public static function transition(array $evenement): string
    {
        $nouveau = self::LIBELLES[$evenement['nouveau_statut']] ?? $evenement['nouveau_statut'];
        // événement sans changement de statut (ex : litige ouvert, date limite dépassée) : le statut seul
        if ($evenement['ancien_statut'] === null || $evenement['ancien_statut'] === '' || $evenement['ancien_statut'] === $evenement['nouveau_statut']) {
            return $nouveau;
        }
        return (self::LIBELLES[$evenement['ancien_statut']] ?? $evenement['ancien_statut']) . ' → ' . $nouveau;
    }
}
