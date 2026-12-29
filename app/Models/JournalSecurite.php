<?php

namespace App\Models;

use PDO;
use PDOException;

/**
 * P4 · Journal des événements de sécurité du paiement (table journal_securite).
 * On y trace qui a fait quoi et quand : code envoyé, code faux, blocage, demande trop fréquente, paiement en double…
 * Règle : aucun code OTP ni mot de passe n'est jamais écrit dans le journal.
 */
class JournalSecurite extends Model
{
    /** Types connus => [libellé, niveau] */
    public const TYPES = [
        'otp_envoye'       => ['Code envoyé par email', 'info'],
        'otp_test'         => ['Code affiché (mode test, SMTP non configuré)', 'alerte'],
        'otp_valide'       => ['Code correct : paiement autorisé', 'info'],
        'otp_echec'        => ['Code incorrect', 'alerte'],
        'otp_expire'       => ['Code expiré', 'info'],
        'otp_blocage'      => ['Blocage temporaire (2 codes faux)', 'critique'],
        'otp_bloque'       => ['Tentative pendant un blocage', 'alerte'],
        'otp_limite'       => ['Trop de demandes de code', 'alerte'],
        'otp_envoi_echec'  => ['Échec de l\'envoi de l\'email', 'alerte'],
        'paiement_double'  => ['Paiement en double évité', 'alerte'],
        'paiement_cree'    => ['Paiement enregistré (séquestre)', 'info'],
    ];

    public const NIVEAUX = ['info' => 'Info', 'alerte' => 'Alerte', 'critique' => 'Critique'];

    /** Ajoute un événement. Ne bloque jamais l'action principale (table absente = rien n'est écrit). */
    public static function ajouter(string $type, ?int $idUtilisateur, ?int $idCandidature = null, ?string $details = null): void
    {
        $niveau = self::TYPES[$type][1] ?? 'info';
        try {
            self::db()->prepare(
                'INSERT INTO journal_securite (type, niveau, details, ip, id_utilisateur, id_candidature)
                 VALUES (:t, :n, :d, :ip, :u, :c)'
            )->execute([
                't'  => mb_substr($type, 0, 40),
                'n'  => $niveau,
                'd'  => $details !== null ? mb_substr($details, 0, 500) : null,
                'ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45),
                'u'  => $idUtilisateur,
                'c'  => $idCandidature,
            ]);
        } catch (PDOException) {
        }
    }

    /** Derniers événements (back office), filtrés par niveau et/ou type. null = table absente. */
    public static function liste(string $niveau = '', string $type = '', int $limite = 300): ?array
    {
        $sql = "SELECT j.*, u.prenom, u.nom, u.email, u.role, m.titre AS mission
                FROM journal_securite j
                LEFT JOIN utilisateur u ON u.id_utilisateur = j.id_utilisateur
                LEFT JOIN candidature c ON c.id_candidature = j.id_candidature
                LEFT JOIN mission m ON m.id_mission = c.id_mission
                WHERE 1 = 1";
        $params = [];
        if (isset(self::NIVEAUX[$niveau])) {
            $sql .= ' AND j.niveau = :niveau';
            $params['niveau'] = $niveau;
        }
        if (isset(self::TYPES[$type])) {
            $sql .= ' AND j.type = :type';
            $params['type'] = $type;
        }
        $sql .= ' ORDER BY j.id_evenement DESC LIMIT ' . max(1, min(1000, $limite));
        try {
            $stmt = self::db()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            return null;
        }
    }

    /** Nombre d'événements des dernières 24 h par niveau : ['info' => 3, 'alerte' => 1, 'critique' => 0] */
    public static function compteurs24h(): array
    {
        $totaux = array_fill_keys(array_keys(self::NIVEAUX), 0);
        try {
            $lignes = self::db()->query(
                "SELECT niveau, COUNT(*) FROM journal_securite WHERE date_evenement > NOW() - INTERVAL 1 DAY GROUP BY niveau"
            )->fetchAll(PDO::FETCH_KEY_PAIR);
            foreach ($lignes as $n => $nb) {
                $totaux[$n] = (int) $nb;
            }
        } catch (PDOException) {
        }
        return $totaux;
    }
}
