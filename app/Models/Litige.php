<?php

namespace App\Models;

use PDO;
use PDOException;

/**
 * P4 · Séquestre (escrow) : gestion des litiges entre le client et l'étudiant.
 *
 * Rappel du séquestre : le client paie => le montant est BLOQUÉ chez Mahara pendant la mission ;
 * il est LIBÉRÉ à l'étudiant quand le client valide le travail. En cas de désaccord, l'un ou l'autre ouvre
 * un litige (ou Mahara l'ouvre seul si la date limite est dépassée) : l'argent reste bloqué et
 * l'administrateur tranche, avec une décision motivée :
 *   - en faveur de l'étudiant : paiement libéré ;
 *   - en faveur du client     : paiement remboursé, mission annulée.
 * Une seule demande par candidature (id_candidature UNIQUE).
 */
class Litige extends Model
{
    public const MOTIFS = [
        'retard_livraison'     => 'Retard de livraison',
        'travail_non_livre'    => 'Travail non livré',
        'travail_non_conforme' => 'Travail non conforme à la demande',
        'paiement_non_libere'  => 'Le client ne valide pas le travail livré',
        'autre'                => 'Autre problème',
    ];
    /** Motifs proposés à chaque rôle */
    public const MOTIFS_CLIENT   = ['retard_livraison', 'travail_non_livre', 'travail_non_conforme', 'autre'];
    public const MOTIFS_ETUDIANT = ['paiement_non_libere', 'autre'];

    public const STATUTS = [
        'ouvert'             => 'Ouvert (paiement bloqué)',
        'en_faveur_etudiant' => 'Tranché : paiement libéré à l\'étudiant',
        'en_faveur_client'   => 'Tranché : client remboursé',
    ];

    public static function disponible(): bool
    {
        try {
            self::db()->query('SELECT 1 FROM litige LIMIT 1');
            return true;
        } catch (PDOException) {
            return false;
        }
    }

    /** Litiges des candidatures affichées : [id_candidature => litige] */
    public static function pourCandidatures(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if ($ids === []) {
            return [];
        }
        try {
            $stmt = self::db()->prepare('SELECT * FROM litige WHERE id_candidature IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
            $stmt->execute($ids);
            return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), null, 'id_candidature');
        } catch (PDOException) {
            return [];
        }
    }

    /**
     * Litiges qui concernent un membre (il est le client de la mission ou l'étudiant), pour « Mes réclamations ».
     * Chaque ligne indique la page où agir : candidatures reçues (client) ou mes candidatures (étudiant).
     */
    public static function pourUtilisateur(int $idUtilisateur): array
    {
        try {
            $stmt = self::db()->prepare(
                "SELECT l.*, m.titre AS mission, p.montant, p.statut AS statut_paiement,
                        IF(m.id_client = :u1, 'candidatures-recues', 'mes-candidatures') AS page_action
                 FROM litige l
                 JOIN candidature c ON c.id_candidature = l.id_candidature
                 JOIN mission m ON m.id_mission = c.id_mission
                 LEFT JOIN paiement p ON p.id_candidature = c.id_candidature
                 WHERE m.id_client = :u2 OR c.id_etudiant = :u3
                 ORDER BY l.statut = 'ouvert' DESC, l.date_ouverture DESC"
            );
            $stmt->execute(['u1' => $idUtilisateur, 'u2' => $idUtilisateur, 'u3' => $idUtilisateur]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            return [];
        }
    }

    /**
     * Le client ou l'étudiant ouvre un litige. Renvoie null si tout va bien, sinon le message d'erreur.
     * Conditions : c'est bien sa candidature et le paiement est encore bloqué (séquestre).
     */
    public static function ouvrir(int $idCandidature, int $idUtilisateur, string $role, string $motif, string $description): ?string
    {
        $permis = $role === 'client' ? self::MOTIFS_CLIENT : ($role === 'etudiant' ? self::MOTIFS_ETUDIANT : []);
        if (!in_array($motif, $permis, true)) {
            return 'Choisissez un motif de litige valide.';
        }
        $longueur = mb_strlen($description);
        if ($longueur < 20 || $longueur > 2000) {
            return 'Expliquez le problème en 20 à 2000 caractères.';
        }

        $c = Candidature::infos($idCandidature);
        $proprietaire = $c && ($role === 'client' ? (int) $c['id_client'] === $idUtilisateur : (int) $c['id_etudiant'] === $idUtilisateur);
        if (!$proprietaire) {
            return 'Candidature introuvable.';
        }
        if ($c['statut_paiement'] !== 'bloque') {
            return 'Un litige n\'est possible que tant que le paiement est bloqué chez Mahara.';
        }
        if ($role === 'etudiant' && $c['statut'] !== 'livree') {
            return 'Déclarez d\'abord la mission livrée : le litige sert quand le client ne valide pas votre travail.';
        }
        if ($role === 'client' && !in_array($c['statut'], ['acceptee', 'livree'], true)) {
            return 'Cette mission ne peut pas faire l\'objet d\'un litige.';
        }

        if (!self::inserer($idCandidature, $motif, $description, $idUtilisateur, false)) {
            return 'Un litige existe déjà pour cette mission : un administrateur l\'examine.';
        }

        Historique::candidature($idCandidature, $c['statut'], $c['statut'], $idUtilisateur, 'Litige ouvert : ' . self::MOTIFS[$motif]);
        $autre = $role === 'client' ? (int) $c['id_etudiant'] : (int) $c['id_client'];
        $lienAutre = $role === 'client' ? 'index.php?page=mes-candidatures' : 'index.php?page=candidatures-recues';
        Notification::envoyer($autre, 'reclamation', '⚖️ Litige ouvert sur « ' . $c['titre'] . ' » (' . self::MOTIFS[$motif] . ') : le paiement reste bloqué jusqu\'à la décision de Mahara.', $lienAutre);
        Notification::envoyerAuxAdmins('reclamation', '⚖️ Nouveau litige : « ' . $c['titre'] . ' » (' . self::MOTIFS[$motif] . ')', 'index.php?page=admin-litiges');
        return null;
    }

    /** Ouverture automatique par Mahara (date limite dépassée). Faux si un litige existe déjà. */
    public static function ouvrirAutomatique(int $idCandidature, string $motif, string $description): bool
    {
        return self::inserer($idCandidature, $motif, $description, null, true);
    }

    private static function inserer(int $idCandidature, string $motif, string $description, ?int $idAuteur, bool $auto): bool
    {
        try {
            $stmt = self::db()->prepare(
                'INSERT IGNORE INTO litige (motif, description, automatique, id_candidature, id_ouvert_par)
                 VALUES (:m, :d, :a, :c, :u)'
            );
            $stmt->execute(['m' => $motif, 'd' => $description, 'a' => $auto ? 1 : 0, 'c' => $idCandidature, 'u' => $idAuteur]);
            return $stmt->rowCount() === 1;                 // 0 = UNIQUE(id_candidature) : un litige existe déjà
        } catch (PDOException) {
            return false;
        }
    }

    /**
     * L'administrateur tranche. Renvoie null si tout va bien, sinon le message d'erreur.
     * Tout se fait dans une transaction : litige + paiement + mission changent ensemble ou pas du tout.
     */
    public static function trancher(int $idLitige, int $idAdmin, string $decision, string $explication): ?string
    {
        if (!in_array($decision, ['en_faveur_etudiant', 'en_faveur_client'], true)) {
            return 'Décision invalide.';
        }
        $longueur = mb_strlen($explication);
        if ($longueur < 10 || $longueur > 1000) {
            return 'Expliquez votre décision en 10 à 1000 caractères (elle est envoyée au client et à l\'étudiant).';
        }

        $db = self::db();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                "SELECT l.*, c.id_etudiant, c.id_mission, c.statut AS statut_candidature, m.id_client, m.titre,
                        p.id_paiement, p.statut AS statut_paiement
                 FROM litige l
                 JOIN candidature c ON c.id_candidature = l.id_candidature
                 JOIN mission m ON m.id_mission = c.id_mission
                 LEFT JOIN paiement p ON p.id_candidature = c.id_candidature
                 WHERE l.id_litige = :id AND l.statut = 'ouvert'
                 FOR UPDATE"
            );
            $stmt->execute(['id' => $idLitige]);
            $l = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$l) {
                $db->rollBack();
                return 'Ce litige a déjà été tranché ou n\'existe pas.';
            }

            $nouveau = $decision === 'en_faveur_etudiant' ? 'libere' : 'rembourse';
            $maj = $db->prepare("UPDATE paiement SET statut = :s WHERE id_paiement = :p AND statut = 'bloque'");
            $maj->execute(['s' => $nouveau, 'p' => $l['id_paiement']]);
            if ($maj->rowCount() === 0) {
                $db->rollBack();
                return 'Le paiement n\'est plus bloqué (déjà libéré ou remboursé) : rien à trancher.';
            }
            $db->prepare(
                'UPDATE mission SET statut = :s WHERE id_mission = :m AND statut IN (\'ouverte\', \'en_cours\')'
            )->execute(['s' => $decision === 'en_faveur_etudiant' ? 'terminee' : 'annulee', 'm' => $l['id_mission']]);
            $db->prepare(
                'UPDATE litige SET statut = :s, decision = :d, id_admin = :a, date_decision = NOW() WHERE id_litige = :id'
            )->execute(['s' => $decision, 'd' => $explication, 'a' => $idAdmin, 'id' => $idLitige]);
            $db->commit();
        } catch (PDOException) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return 'La décision n\'a pas pu être enregistrée.';
        }

        $etudiant = $decision === 'en_faveur_etudiant';
        Historique::paiement((int) $l['id_paiement'], 'bloque', $etudiant ? 'libere' : 'rembourse', $idAdmin, 'Litige tranché : ' . $explication);
        Historique::candidature((int) $l['id_candidature'], $l['statut_candidature'], $l['statut_candidature'], $idAdmin,
            'Litige tranché ' . ($etudiant ? 'en faveur de l\'étudiant' : 'en faveur du client'));
        Notification::envoyer((int) $l['id_etudiant'], 'paiement', ($etudiant ? '💸 Litige tranché en votre faveur : paiement libéré pour « ' : 'Litige tranché en faveur du client : « ')
            . $l['titre'] . ' »' . ($etudiant ? '' : ' a été remboursé') . '. ' . $explication, 'index.php?page=mes-candidatures');
        Notification::envoyer((int) $l['id_client'], 'paiement', ($etudiant ? 'Litige tranché en faveur de l\'étudiant : le paiement de « ' . $l['titre'] . ' » lui a été versé. '
            : '↩️ Litige tranché en votre faveur : « ' . $l['titre'] . ' » vous est remboursé. ') . $explication, 'index.php?page=mes-paiements');
        return null;
    }

    /**
     * Ferme un litige ouvert quand l'argent a bougé autrement (livraison confirmée par le client, remboursement accepté).
     */
    public static function fermerSiOuvert(int $idCandidature, string $statut, string $raison, ?int $idActeur = null): void
    {
        try {
            self::db()->prepare(
                "UPDATE litige SET statut = :s, decision = :d, id_admin = :a, date_decision = NOW()
                 WHERE id_candidature = :c AND statut = 'ouvert'"
            )->execute(['s' => $statut, 'd' => mb_substr($raison, 0, 1000), 'a' => $idActeur, 'c' => $idCandidature]);
        } catch (PDOException) {
        }
    }

    /**
     * Liste du back office (jointure litige -> candidature -> mission -> paiement). null = table absente.
     * Les livrables sont chargés à part (Livrable::pourCandidatures) : une table livrable différente ne cache jamais un litige.
     */
    public static function adminListe(string $statut = ''): ?array
    {
        $sql = "SELECT l.*, c.statut AS statut_candidature, c.date_limite, c.date_livraison, c.prix_propose,
                       m.id_mission, m.titre AS mission,
                       et.prenom AS prenom_etudiant, et.nom AS nom_etudiant,
                       cl.prenom AS prenom_client, cl.nom AS nom_client,
                       au.prenom AS prenom_auteur, au.nom AS nom_auteur, au.role AS role_auteur,
                       ad.prenom AS prenom_admin, ad.nom AS nom_admin,
                       p.id_paiement, p.montant, p.statut AS statut_paiement, p.reference_transaction
                FROM litige l
                JOIN candidature c ON c.id_candidature = l.id_candidature
                JOIN mission m ON m.id_mission = c.id_mission
                JOIN utilisateur et ON et.id_utilisateur = c.id_etudiant
                JOIN utilisateur cl ON cl.id_utilisateur = m.id_client
                LEFT JOIN utilisateur au ON au.id_utilisateur = l.id_ouvert_par
                LEFT JOIN utilisateur ad ON ad.id_utilisateur = l.id_admin
                LEFT JOIN paiement p ON p.id_candidature = c.id_candidature";
        $params = [];
        if (isset(self::STATUTS[$statut])) {
            $sql .= ' WHERE l.statut = :statut';
            $params['statut'] = $statut;
        }
        $sql .= " ORDER BY l.statut = 'ouvert' DESC, l.date_ouverture DESC";
        try {
            $stmt = self::db()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            return null;
        }
    }

    public static function compteurs(): array
    {
        $totaux = array_fill_keys(array_keys(self::STATUTS), 0);
        try {
            foreach (self::db()->query('SELECT statut, COUNT(*) FROM litige GROUP BY statut')->fetchAll(PDO::FETCH_KEY_PAIR) as $s => $n) {
                $totaux[$s] = (int) $n;
            }
        } catch (PDOException) {
        }
        return $totaux;
    }
}
