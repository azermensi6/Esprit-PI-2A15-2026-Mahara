<?php

namespace App\Models;

use PDO;
use PDOException;

/**
 * P4 · Remboursements : le client demande, l'administrateur décide (réponse motivée obligatoire).
 *   paiement 1 ---- 0,1 remboursement
 * Règles :
 *   - seul le client de la mission peut demander, une seule fois par paiement ;
 *   - uniquement tant que l'argent est encore BLOQUÉ chez Mahara (après la libération, l'étudiant est déjà payé) ;
 *   - si l'admin accepte : paiement « Remboursé », mission annulée, historique du paiement, notifications.
 */
class Remboursement extends Model
{
    public const MOTIFS = [
        'service_non_livre'    => 'Travail non livré',
        'service_non_conforme' => 'Travail non conforme à la demande',
        'mission_annulee'      => 'Mission annulée d\'un commun accord',
        'autre'                => 'Autre raison',
    ];
    public const STATUTS = ['demande' => 'Demande en cours', 'accepte' => 'Accepté', 'refuse' => 'Refusé'];
    /** Libellés affichés : motifs actuels + motif d'une ancienne version (demandes déjà enregistrées) */
    public const LIBELLES_MOTIFS = self::MOTIFS + ['paiement_duplique' => 'Paiement en double'];

    /** Demandes d'un client : [id_paiement => demande] ; [] si la table n'existe pas encore */
    public static function pourClient(int $idClient): array
    {
        try {
            $stmt = self::db()->prepare('SELECT * FROM remboursement WHERE id_client = :client');
            $stmt->execute(['client' => $idClient]);
        } catch (PDOException) {
            return [];
        }
        $resultat = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $resultat[(int) $ligne['id_paiement']] = $ligne;
        }
        return $resultat;
    }

    /** Vrai si la table existe (script P4 exécuté) */
    public static function disponible(): bool
    {
        try {
            self::db()->query('SELECT 1 FROM remboursement LIMIT 1');
            return true;
        } catch (PDOException) {
            return false;
        }
    }

    /** Le client demande un remboursement. Renvoie null si tout va bien, sinon le message d'erreur. */
    public static function demander(int $idPaiement, int $idClient, string $motif, string $explication): ?string
    {
        if (!isset(self::MOTIFS[$motif])) {
            return 'Choisissez le motif de votre demande.';
        }
        $longueur = mb_strlen($explication);
        if ($longueur < 20 || $longueur > 2000) {
            return 'Expliquez votre demande en 20 à 2000 caractères.';
        }

        // Le paiement doit appartenir au client (jointure paiement -> candidature -> mission) et être encore bloqué
        $stmt = self::db()->prepare(
            "SELECT p.id_paiement, p.statut, c.id_etudiant, m.titre
             FROM paiement p
             JOIN candidature c ON c.id_candidature = p.id_candidature
             JOIN mission m ON m.id_mission = c.id_mission
             WHERE p.id_paiement = :p AND m.id_client = :client"
        );
        $stmt->execute(['p' => $idPaiement, 'client' => $idClient]);
        $paiement = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$paiement) {
            return 'Paiement introuvable.';
        }
        if ($paiement['statut'] !== 'bloque') {
            return 'Ce paiement n\'est plus bloqué chez Mahara : il ne peut plus être remboursé. Déposez une réclamation si besoin.';
        }

        try {
            self::db()->prepare(
                'INSERT INTO remboursement (id_paiement, id_client, motif, explication)
                 VALUES (:p, :client, :motif, :explication)'
            )->execute(['p' => $idPaiement, 'client' => $idClient, 'motif' => $motif, 'explication' => $explication]);
        } catch (PDOException $e) {
            return $e->getCode() === '23000'
                ? 'Une demande de remboursement existe déjà pour ce paiement.'
                : 'La demande n\'a pas pu être enregistrée. Réessayez plus tard.';
        }

        Notification::envoyerAuxAdmins('paiement', '↩️ Nouvelle demande de remboursement pour « ' . $paiement['titre'] . ' ».',
            'index.php?page=admin-remboursements');
        Notification::envoyer((int) $paiement['id_etudiant'], 'paiement',
            'Le client a demandé le remboursement de « ' . $paiement['titre'] . ' ». Un administrateur va examiner la demande.',
            'index.php?page=mes-candidatures');
        return null;
    }

    /**
     * Back office : demandes avec leur paiement, la mission, le client et l'étudiant.
     * Renvoie null si la table n'existe pas encore.
     */
    public static function adminListe(string $statut = ''): ?array
    {
        $sql = "SELECT r.*, p.montant, p.statut AS statut_paiement, p.reference_transaction, p.id_candidature,
                       m.id_mission, m.titre AS mission,
                       cl.prenom AS prenom_client, cl.nom AS nom_client,
                       et.prenom AS prenom_etudiant, et.nom AS nom_etudiant,
                       ad.prenom AS prenom_admin, ad.nom AS nom_admin
                FROM remboursement r
                JOIN paiement p ON p.id_paiement = r.id_paiement
                JOIN candidature c ON c.id_candidature = p.id_candidature
                JOIN mission m ON m.id_mission = c.id_mission
                JOIN utilisateur cl ON cl.id_utilisateur = r.id_client
                JOIN utilisateur et ON et.id_utilisateur = c.id_etudiant
                LEFT JOIN utilisateur ad ON ad.id_utilisateur = r.id_admin";
        $params = [];
        if (isset(self::STATUTS[$statut])) {
            $sql .= ' WHERE r.statut = :statut';
            $params['statut'] = $statut;
        }
        try {
            $stmt = self::db()->prepare($sql . " ORDER BY r.statut = 'demande' DESC, r.date_demande DESC");
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            return null;
        }
    }

    /** Nombre de demandes par statut */
    public static function compteurs(): array
    {
        $compteurs = array_fill_keys(array_keys(self::STATUTS), 0);
        try {
            foreach (self::db()->query('SELECT statut, COUNT(*) AS nb FROM remboursement GROUP BY statut')->fetchAll() as $l) {
                $compteurs[$l['statut']] = (int) $l['nb'];
            }
        } catch (PDOException) {
            // table absente : tout à 0
        }
        return $compteurs;
    }

    /**
     * L'administrateur accepte ou refuse une demande en cours. Renvoie null si tout va bien, sinon le message d'erreur.
     * Accepter = paiement « rembourse » (seulement s'il est encore bloqué) + mission annulée, dans une transaction.
     */
    public static function traiter(int $idRemboursement, int $idAdmin, string $decision, string $reponse): ?string
    {
        if (!in_array($decision, ['accepte', 'refuse'], true)) {
            return 'Décision invalide.';
        }
        $longueur = mb_strlen($reponse);
        if ($longueur < 10 || $longueur > 1000) {
            return 'La réponse au client doit contenir entre 10 et 1000 caractères.';
        }

        $db = self::db();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                "SELECT r.*, p.statut AS statut_paiement, p.id_candidature, c.id_etudiant, c.id_mission, m.titre
                 FROM remboursement r
                 JOIN paiement p ON p.id_paiement = r.id_paiement
                 JOIN candidature c ON c.id_candidature = p.id_candidature
                 JOIN mission m ON m.id_mission = c.id_mission
                 WHERE r.id_remboursement = :id AND r.statut = 'demande'
                 FOR UPDATE"
            );
            $stmt->execute(['id' => $idRemboursement]);
            $demande = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$demande) {
                $db->rollBack();
                return 'Cette demande a déjà été traitée ou n\'existe pas.';
            }

            if ($decision === 'accepte') {
                $maj = $db->prepare("UPDATE paiement SET statut = 'rembourse' WHERE id_paiement = :p AND statut = 'bloque'");
                $maj->execute(['p' => $demande['id_paiement']]);
                if ($maj->rowCount() === 0) {
                    $db->rollBack();
                    return 'Le paiement n\'est plus bloqué (déjà libéré à l\'étudiant) : il ne peut pas être remboursé. Refusez la demande en expliquant pourquoi.';
                }
                // la mission ne peut plus avancer : elle est annulée (si elle était en cours)
                $db->prepare("UPDATE mission SET statut = 'annulee' WHERE id_mission = :m AND statut = 'en_cours'")
                   ->execute(['m' => $demande['id_mission']]);
            }

            $db->prepare(
                'UPDATE remboursement SET statut = :statut, reponse_admin = :reponse, id_admin = :admin, date_traitement = NOW()
                 WHERE id_remboursement = :id'
            )->execute(['statut' => $decision, 'reponse' => $reponse, 'admin' => $idAdmin, 'id' => $idRemboursement]);
            $db->commit();
        } catch (PDOException) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return 'La décision n\'a pas pu être enregistrée.';
        }

        if ($decision === 'accepte') {
            Historique::paiement((int) $demande['id_paiement'], 'bloque', 'rembourse', $idAdmin, 'Remboursement accepté : ' . $reponse);
            Litige::fermerSiOuvert((int) $demande['id_candidature'], 'en_faveur_client', 'Remboursement accepté : ' . $reponse, $idAdmin);   // P4 · séquestre
            Notification::envoyer((int) $demande['id_client'], 'paiement',
                '↩️ Remboursement accepté pour « ' . $demande['titre'] . ' » : ' . $reponse, 'index.php?page=mes-paiements');
            Notification::envoyer((int) $demande['id_etudiant'], 'paiement',
                'Le paiement de « ' . $demande['titre'] . ' » a été remboursé au client : ' . $reponse, 'index.php?page=mes-candidatures');
        } else {
            Notification::envoyer((int) $demande['id_client'], 'paiement',
                'Remboursement refusé pour « ' . $demande['titre'] . ' » : ' . $reponse, 'index.php?page=mes-paiements');
            Notification::envoyer((int) $demande['id_etudiant'], 'paiement',
                'La demande de remboursement pour « ' . $demande['titre'] . ' » a été refusée : votre paiement reste bloqué jusqu\'à la confirmation du client.',
                'index.php?page=mes-candidatures');
        }
        return null;
    }
}
