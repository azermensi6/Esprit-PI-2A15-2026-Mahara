<?php

namespace App\Models;

use PDO;

class Candidature extends Model
{
    /**
     * Récupérer les candidatures d'un étudiant.
     */
    public static function mesCandidatures(int $idEtudiant): array
    {
        $sql = "SELECT c.*, m.titre AS mission, m.budget, m.type_mission, m.points, m.latitude,
                       u.nom AS nom_client, u.prenom AS prenom_client,
                       p.id_paiement, p.statut AS statut_paiement, p.montant, p.commission, p.frais_urgence,
                       (SELECT COUNT(*) FROM message ms WHERE ms.id_candidature = c.id_candidature
                          AND ms.lu = 0 AND ms.id_expediteur <> c.id_etudiant) AS messages_non_lus
                FROM candidature c
                INNER JOIN mission m ON c.id_mission = m.id_mission
                INNER JOIN utilisateur u ON m.id_client = u.id_utilisateur
                LEFT JOIN paiement p ON c.id_candidature = p.id_candidature
                WHERE c.id_etudiant = :id
                ORDER BY c.date_candidature DESC";

        $stmt = self::db()->prepare($sql);
        $stmt->execute(['id' => $idEtudiant]);

        return $stmt->fetchAll();
    }

    /**
     * Récupérer les candidatures reçues par un client.
     */
    public static function candidaturesRecues(int $idClient): array
    {
        $sql = "SELECT c.*, m.titre AS mission, m.budget, m.ville AS ville_mission, m.urgente,
                       m.type_mission, m.points, m.id_categorie, cat.nom AS categorie,
                       u.nom AS nom_etudiant, u.prenom AS prenom_etudiant,
                       p.id_paiement, p.statut AS statut_paiement, a.note AS note_avis,
                       (SELECT COUNT(*) FROM message ms WHERE ms.id_candidature = c.id_candidature
                          AND ms.lu = 0 AND ms.id_expediteur = c.id_etudiant) AS messages_non_lus
                FROM candidature c
                INNER JOIN mission m ON c.id_mission = m.id_mission
                INNER JOIN categorie cat ON cat.id_categorie = m.id_categorie
                INNER JOIN utilisateur u ON c.id_etudiant = u.id_utilisateur
                LEFT JOIN paiement p ON p.id_candidature = c.id_candidature
                LEFT JOIN avis a ON a.id_candidature = c.id_candidature
                WHERE m.id_client = :id
                ORDER BY c.date_candidature DESC";

        $stmt = self::db()->prepare($sql);
        $stmt->execute(['id' => $idClient]);

        return $stmt->fetchAll();
    }

    /**
     * Récupérer une mission par son identifiant.
     */
    public static function findMission(int $idMission): ?array
    {
        $sql = "SELECT m.*, c.nom AS categorie,
                       CONCAT(u.prenom, ' ', u.nom) AS client, u.nom_organisme
                FROM mission m
                LEFT JOIN categorie c
                    ON m.id_categorie = c.id_categorie
                JOIN utilisateur u
                    ON u.id_utilisateur = m.id_client
                WHERE m.id_mission = :id
                  AND m.statut = 'ouverte'";

        $stmt = self::db()->prepare($sql);
        $stmt->execute(['id' => $idMission]);

        $mission = $stmt->fetch(PDO::FETCH_ASSOC);

        return $mission ?: null;
    }

    /**
     * Ajouter une candidature.
     */
    public static function create(
        int $idEtudiant,
        int $idMission,
        string $message,
        float $prixPropose,
        ?string $villeEtudiant = null
    ): bool {
        $sql = "INSERT INTO candidature
                    (id_etudiant, id_mission, message, prix_propose, ville_etudiant)
                VALUES
                    (:etudiant, :mission, :message, :prix, :ville)";

        $stmt = self::db()->prepare($sql);

        return $stmt->execute([
            'etudiant' => $idEtudiant,
            'mission' => $idMission,
            'message' => $message,
            'prix' => $prixPropose,
            'ville' => $villeEtudiant
        ]);
    }

    /**
     * Modifier le statut d'une candidature par le client propriétaire.
     */
    public static function changerStatut(
        int $idCandidature,
        int $idClient,
        string $statut
    ): bool {
        if (!in_array($statut, ['acceptee', 'refusee'], true)) {
            return false;
        }

        // date_acceptation : point de départ du délai de paiement (réclamation automatique si dépassé)
        $sql = "UPDATE candidature c
                INNER JOIN mission m ON c.id_mission = m.id_mission
                SET c.statut = :statut,
                    c.date_acceptation = IF(:statut2 = 'acceptee', NOW(), c.date_acceptation)
                WHERE c.id_candidature = :id
                  AND m.id_client = :client
                  AND c.statut = 'en_attente'";

        $stmt = self::db()->prepare($sql);
        $stmt->execute([
            'statut' => $statut,
            'statut2' => $statut,
            'id' => $idCandidature,
            'client' => $idClient
        ]);
        if ($stmt->rowCount() === 0) {
            return false;                                  // pas sa candidature, ou déjà traitée
        }

        $c = self::infos($idCandidature);
        if ($statut === 'acceptee') {
            // la mission n'est plus proposée aux autres étudiants : elle passe « en cours »
            self::db()->prepare("UPDATE mission SET statut = 'en_cours' WHERE id_mission = :m AND statut = 'ouverte'")
                ->execute(['m' => $c['id_mission']]);
            Notification::envoyer((int) $c['id_etudiant'], 'candidature', '🎉 Ta candidature pour « ' . $c['titre'] . ' » est acceptée !',
                'index.php?page=mes-candidatures');
        } else {
            Notification::envoyer((int) $c['id_etudiant'], 'candidature', 'Ta candidature pour « ' . $c['titre'] . ' » n\'a pas été retenue.',
                'index.php?page=missions');
        }
        return true;
    }

    /** Informations utiles d'une candidature (mission, étudiant, client, paiement) */
    public static function infos(int $idCandidature): ?array
    {
        $stmt = self::db()->prepare(
            "SELECT c.*, m.titre, m.id_client, m.type_mission, m.points, m.urgente, p.id_paiement, p.statut AS statut_paiement
             FROM candidature c
             JOIN mission m ON m.id_mission = c.id_mission
             LEFT JOIN paiement p ON p.id_candidature = c.id_candidature
             WHERE c.id_candidature = :id"
        );
        $stmt->execute(['id' => $idCandidature]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Métier avancé · L'étudiant déclare la mission livrée (mission payée et bloquée chez Mahara).
     * Démarre le délai de confirmation du client (réclamation automatique au-delà de 7 jours).
     */
    public static function livrer(int $idCandidature, int $idEtudiant): bool
    {
        $c = self::infos($idCandidature);
        if (!$c || (int) $c['id_etudiant'] !== $idEtudiant || $c['statut'] !== 'acceptee'
            || $c['type_mission'] === 'citoyenne' || $c['statut_paiement'] !== 'bloque') {
            return false;
        }
        self::db()->prepare("UPDATE candidature SET statut = 'livree', date_livraison = NOW() WHERE id_candidature = :id")
            ->execute(['id' => $idCandidature]);
        Notification::envoyer((int) $c['id_client'], 'mission', '📦 « ' . $c['titre'] . ' » a été livrée : vérifie le travail puis confirme pour libérer le paiement.',
            'index.php?page=candidatures-recues');
        return true;
    }

    /** Métier avancé · Le client confirme la livraison : le paiement bloqué est versé à l'étudiant */
    public static function confirmerLivraison(int $idCandidature, int $idClient): bool
    {
        $c = self::infos($idCandidature);
        if (!$c || (int) $c['id_client'] !== $idClient || $c['statut'] !== 'livree' || $c['statut_paiement'] !== 'bloque') {
            return false;
        }
        self::db()->prepare("UPDATE paiement SET statut = 'libere' WHERE id_paiement = :p AND statut = 'bloque'")
            ->execute(['p' => $c['id_paiement']]);
        self::db()->prepare("UPDATE mission SET statut = 'terminee' WHERE id_mission = :m AND statut = 'en_cours'")
            ->execute(['m' => $c['id_mission']]);
        Notification::envoyer((int) $c['id_etudiant'], 'paiement', '💸 Paiement libéré pour « ' . $c['titre'] . ' » : bravo pour ta mission !',
            'index.php?page=mes-candidatures');
        return true;
    }

    /** Métier avancé · Mission citoyenne : l'organisme valide la participation (points + badge « Citoyen engagé ») */
    public static function validerParticipation(int $idCandidature, int $idClient): bool
    {
        $c = self::infos($idCandidature);
        if (!$c || (int) $c['id_client'] !== $idClient || $c['statut'] !== 'acceptee' || $c['type_mission'] !== 'citoyenne') {
            return false;
        }
        self::db()->prepare("UPDATE candidature SET statut = 'livree', date_livraison = NOW() WHERE id_candidature = :id")
            ->execute(['id' => $idCandidature]);
        self::db()->prepare("UPDATE mission SET statut = 'terminee' WHERE id_mission = :m AND statut = 'en_cours'")
            ->execute(['m' => $c['id_mission']]);
        Notification::envoyer((int) $c['id_etudiant'], 'mission', '🏛️ Participation validée pour « ' . $c['titre'] . ' » : +' . (int) $c['points'] . ' points citoyens !',
            'index.php?page=portfolio');
        return true;
    }

    /**
     * Retirer une candidature en attente.
     */
    public static function retirer(int $idCandidature, int $idEtudiant): bool
    {
        $sql = "DELETE FROM candidature
                WHERE id_candidature = :id
                  AND id_etudiant = :etudiant
                  AND statut = 'en_attente'";

        $stmt = self::db()->prepare($sql);
        $stmt->execute([
            'id' => $idCandidature,
            'etudiant' => $idEtudiant
        ]);
        return $stmt->rowCount() > 0;                      // faux si rien n'a été supprimé (pas la sienne, déjà traitée)
    }
}
