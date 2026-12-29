<?php

namespace App\Models;

use App\Services\Courriel;
use PDOException;

/**
 * Métier avancé · Réclamations AUTOMATIQUES quand un délai est dépassé.
 *
 * Correction de conception : « si le client passe la date » ne suffit pas, il faut une date ENREGISTRÉE
 * et une règle précise. Deux règles, chacune créant au plus UNE réclamation par candidature
 * (index unique id_candidature + regle_auto) :
 *   1. paiement_en_retard      : candidature acceptée depuis plus de 3 jours, toujours pas payée ;
 *   2. livraison_non_confirmee : mission livrée depuis plus de 7 jours, paiement toujours bloqué.
 * La réclamation est déposée au nom de l'étudiant (c'est lui qui attend son argent), marquée « automatique »,
 * et le client, l'étudiant et les admins sont notifiés.
 *
 * P4 · Retards de livraison (date limite = date du paiement + délai de la mission, voir Paiement::fixerDateLimite) :
 *   3. rappel_echeance  : 24 h avant la date limite, l'étudiant reçoit un rappel (notification + email si SMTP), une seule fois ;
 *   4. retard_livraison : date limite dépassée sans livraison => réclamation automatique du client (paiement toujours bloqué),
 *                         notification au client, à l'étudiant et aux admins, événement dans l'historique.
 *
 * XAMPP n'a pas de tâche planifiée (cron) : la vérification est lancée par les pages fréquentées
 * (candidatures, cloche des notifications), au plus une fois toutes les 10 minutes (table parametre).
 */
class TachesAuto extends Model
{
    public const DELAI_PAIEMENT_JOURS     = 3;
    public const DELAI_CONFIRMATION_JOURS = 7;
    private const INTERVALLE_SECONDES     = 600;

    /** Lance les vérifications si la dernière date de plus de 10 minutes ; renvoie le nombre de réclamations créées */
    public static function lancerSiNecessaire(bool $forcer = false): int
    {
        try {
            $derniere = (int) (self::db()->query("SELECT valeur FROM parametre WHERE cle = 'taches_auto'")->fetchColumn() ?: 0);
            if (!$forcer && time() - $derniere < self::INTERVALLE_SECONDES) {
                return 0;
            }
            self::db()->prepare("REPLACE INTO parametre (cle, valeur) VALUES ('taches_auto', :t)")->execute(['t' => (string) time()]);
            return self::paiementsEnRetard() + self::livraisonsNonConfirmees()
                 + self::rappelsEcheance() + self::livraisonsEnRetard();
        } catch (PDOException) {
            return 0;                                          // base pas encore mise à jour : rien à faire
        }
    }

    private static function paiementsEnRetard(): int
    {
        $lignes = self::db()->query(
            "SELECT c.id_candidature, c.id_etudiant, m.id_client, m.titre
             FROM candidature c
             JOIN mission m ON m.id_mission = c.id_mission
             LEFT JOIN paiement p ON p.id_candidature = c.id_candidature
             WHERE c.statut = 'acceptee' AND m.type_mission = 'standard' AND p.id_paiement IS NULL
               AND COALESCE(c.date_acceptation, c.date_candidature) < NOW() - INTERVAL " . self::DELAI_PAIEMENT_JOURS . " DAY"
        )->fetchAll();

        $n = 0;
        foreach ($lignes as $l) {
            $sujet = 'Paiement en retard : « ' . $l['titre'] . ' »';
            $texte = 'Réclamation créée automatiquement par Mahara : la candidature a été acceptée il y a plus de '
                   . self::DELAI_PAIEMENT_JOURS . ' jours, mais le client n\'a pas encore payé (paiement bloqué chez Mahara).';
            if (self::creer($l, 'paiement_en_retard', $sujet, $texte)) {
                Notification::envoyer((int) $l['id_client'], 'reclamation', '⏰ Paiement en retard pour « ' . $l['titre'] . ' » : une réclamation a été ouverte.', 'index.php?page=candidatures-recues');
                Notification::envoyer((int) $l['id_etudiant'], 'reclamation', 'Le client n\'a pas payé « ' . $l['titre'] . ' » à temps : Mahara a ouvert une réclamation pour vous.', 'index.php?page=mes-reclamations');
                $n++;
            }
        }
        return $n;
    }

    private static function livraisonsNonConfirmees(): int
    {
        $lignes = self::db()->query(
            "SELECT c.id_candidature, c.id_etudiant, m.id_client, m.titre
             FROM candidature c
             JOIN mission m ON m.id_mission = c.id_mission
             JOIN paiement p ON p.id_candidature = c.id_candidature
             WHERE c.statut = 'livree' AND p.statut = 'bloque'
               AND c.date_livraison < NOW() - INTERVAL " . self::DELAI_CONFIRMATION_JOURS . " DAY"
        )->fetchAll();

        $n = 0;
        foreach ($lignes as $l) {
            $sujet = 'Livraison non confirmée : « ' . $l['titre'] . ' »';
            $texte = 'Réclamation créée automatiquement par Mahara : l\'étudiant a livré la mission il y a plus de '
                   . self::DELAI_CONFIRMATION_JOURS . ' jours et le client n\'a ni confirmé ni contesté. Un administrateur doit décider de libérer ou rembourser le paiement.';
            if (self::creer($l, 'livraison_non_confirmee', $sujet, $texte)) {
                Notification::envoyer((int) $l['id_client'], 'reclamation', '⏰ Confirmez la livraison de « ' . $l['titre'] . ' » : une réclamation a été ouverte.', 'index.php?page=candidatures-recues');
                Notification::envoyer((int) $l['id_etudiant'], 'reclamation', 'Livraison de « ' . $l['titre'] . ' » non confirmée : Mahara a ouvert une réclamation pour vous.', 'index.php?page=mes-reclamations');
                $n++;
            }
        }
        return $n;
    }

    /** P4 · Rappel 24 h avant la date limite (une seule fois : colonne rappel_echeance) */
    private static function rappelsEcheance(): int
    {
        try {
            $lignes = self::db()->query(
                "SELECT c.id_candidature, c.id_etudiant, c.date_limite, m.titre
                 FROM candidature c
                 JOIN mission m ON m.id_mission = c.id_mission
                 JOIN paiement p ON p.id_candidature = c.id_candidature
                 WHERE c.statut = 'acceptee' AND p.statut = 'bloque' AND c.rappel_echeance = 0
                   AND c.date_limite > NOW() AND c.date_limite <= NOW() + INTERVAL 24 HOUR"
            )->fetchAll();
        } catch (PDOException) {
            return 0;                                          // colonnes absentes : p4-paiements-avances.sql pas encore exécuté
        }

        $n = 0;
        $maj = self::db()->prepare('UPDATE candidature SET rappel_echeance = 1 WHERE id_candidature = :id AND rappel_echeance = 0');
        foreach ($lignes as $l) {
            $maj->execute(['id' => $l['id_candidature']]);
            if ($maj->rowCount() === 0) {
                continue;                                      // une autre page vient d'envoyer ce rappel
            }
            $echeance = date('d/m/Y à H:i', strtotime($l['date_limite']));
            Notification::envoyer((int) $l['id_etudiant'], 'mission',
                '⏳ Rappel : « ' . $l['titre'] . ' » est à livrer avant le ' . $echeance . ' (moins de 24 h).', 'index.php?page=mes-candidatures');
            Courriel::envoyerA((int) $l['id_etudiant'], 'Mahara : livraison à faire avant demain',
                "Bonjour,\n\nLa mission « {$l['titre']} » doit être livrée avant le {$echeance}.\n"
                . "Pensez à déposer votre livraison sur Mahara (page « Mes candidatures ») : après la date limite, une réclamation est ouverte automatiquement et le paiement reste bloqué.\n\nL'équipe Mahara");
            $n++;
        }
        return $n;
    }

    /** P4 · Date limite dépassée et mission pas livrée : réclamation automatique du client (le paiement reste bloqué) */
    private static function livraisonsEnRetard(): int
    {
        try {
            $lignes = self::db()->query(
                "SELECT c.id_candidature, c.id_etudiant, c.date_limite, m.id_client, m.titre
                 FROM candidature c
                 JOIN mission m ON m.id_mission = c.id_mission
                 JOIN paiement p ON p.id_candidature = c.id_candidature
                 WHERE c.statut = 'acceptee' AND p.statut = 'bloque' AND c.date_limite < NOW()"
            )->fetchAll();
        } catch (PDOException) {
            return 0;
        }

        $n = 0;
        foreach ($lignes as $l) {
            $echeance = date('d/m/Y à H:i', strtotime($l['date_limite']));
            $sujet = 'Livraison en retard : « ' . $l['titre'] . ' »';
            $texte = 'Réclamation créée automatiquement par Mahara : la mission devait être livrée avant le ' . $echeance
                   . ' et aucune livraison n\'a été déposée. Le paiement reste bloqué : un administrateur doit décider de la suite.';
            // Déposée au nom du client : c'est lui qui attend le travail
            if (!self::creer(['id_etudiant' => $l['id_client']] + $l, 'retard_livraison', $sujet, $texte)) {
                continue;                                      // réclamation déjà créée pour cette mission
            }
            Historique::candidature((int) $l['id_candidature'], 'acceptee', 'acceptee', null, 'Date limite dépassée (' . $echeance . ') : réclamation ouverte automatiquement');
            Notification::envoyer((int) $l['id_etudiant'], 'reclamation',
                '⚠️ Date limite dépassée pour « ' . $l['titre'] . ' » : une réclamation a été ouverte. Livrez au plus vite et expliquez le retard.', 'index.php?page=mes-candidatures');
            Notification::envoyer((int) $l['id_client'], 'reclamation',
                '⚠️ « ' . $l['titre'] . ' » n\'a pas été livrée à temps : Mahara a ouvert une réclamation pour vous, votre paiement reste bloqué.', 'index.php?page=mes-reclamations');
            $n++;
        }
        return $n;
    }

    /** INSERT IGNORE : l'index unique empêche les doublons (même candidature, même règle) */
    private static function creer(array $l, string $regle, string $sujet, string $texte): bool
    {
        $stmt = self::db()->prepare(
            "INSERT IGNORE INTO reclamation (sujet, description, type_probleme, id_utilisateur, automatique, regle_auto, id_candidature)
             VALUES (:s, :d, 'paiement', :u, 1, :r, :c)"
        );
        $stmt->execute(['s' => mb_substr($sujet, 0, 150), 'd' => $texte, 'u' => $l['id_etudiant'], 'r' => $regle, 'c' => $l['id_candidature']]);
        if ($stmt->rowCount() === 0) {
            return false;
        }
        Notification::envoyerAuxAdmins('reclamation', '🤖 Réclamation automatique : ' . $sujet, 'index.php?page=admin-reclamations');
        return true;
    }
}
