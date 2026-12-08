<?php

namespace App\Models;

use PDO;

class Candidature extends Model
{
    public static function comparison(int $missionId): array
    {
        $db = self::db();
        $q = $db->prepare('SELECT m.*, ca.id_candidature, ca.id_etudiant, ca.prix_propose, ca.message, ca.statut AS statut_candidature, ca.date_candidature, u.prenom, u.nom, u.niveau_etude, u.disponibilite, (SELECT COUNT(*) FROM realisation r WHERE r.id_etudiant=u.id_utilisateur) AS nb_portfolio, (SELECT AVG(e.note) FROM evaluation e WHERE e.id_etudiant=u.id_utilisateur) AS note_moyenne, (SELECT COUNT(*) FROM evaluation e WHERE e.id_etudiant=u.id_utilisateur) AS nb_notes FROM mission m JOIN candidature ca ON ca.id_mission=m.id_mission JOIN utilisateur u ON u.id_utilisateur=ca.id_etudiant WHERE m.id_mission=:id AND ca.statut IN (\'en_attente\',\'acceptee\',\'refusee\') ORDER BY ca.date_candidature');
        $q->execute(['id' => $missionId]);
        $rows = $q->fetchAll(PDO::FETCH_ASSOC);
        $skills = $db->prepare('SELECT DISTINCT c.nom FROM competence c JOIN realisation r ON r.id_competence=c.id_competence WHERE r.id_etudiant=:id');
        $weights = $db->query('SELECT code_critere, poids FROM regle_score_candidat WHERE actif=1')->fetchAll(PDO::FETCH_KEY_PAIR);
        $mission = $rows[0] ?? null;
        foreach ($rows as &$r) {
            $skills->execute(['id' => $r['id_etudiant']]);
            $r['competences'] = $skills->fetchAll(PDO::FETCH_COLUMN);
            $present = []; $scores = [];
            $present['competences'] = min(100, count($r['competences']) * 20); $scores['competences'] = stripos(implode(' ', $r['competences']), (string)$r['titre']) !== false ? 100 : $present['competences'];
            $present['experience_portfolio'] = min(100, (int)$r['nb_portfolio'] * 25); $scores['experience_portfolio'] = $present['experience_portfolio'];
            $present['portfolio'] = min(100, (int)$r['nb_portfolio'] * 20); $scores['portfolio'] = $present['portfolio'];
            $present['prix'] = 100; $scores['prix'] = max(0, min(100, 100 * (float)$r['budget'] / max(0.01, (float)$r['prix_propose'])));
            if (!empty($r['formation_requise']) && !empty($r['niveau_etude'])) { $present['formation']=100; $scores['formation']=stripos($r['niveau_etude'], $r['formation_requise']) !== false ? 100 : 0; }
            if (!empty($r['disponibilite'])) { $present['disponibilite']=100; $scores['disponibilite']=['immediate'=>100,'partielle'=>60,'indisponible'=>0][$r['disponibilite']] ?? 0; }
            if ($r['nb_notes'] > 0) { $present['evaluations']=100; $scores['evaluations']=((float)$r['note_moyenne']/5)*100; }
            $terms = preg_split('/\W+/u', mb_strtolower((string)$r['titre'].' '.(string)$r['description']), -1, PREG_SPLIT_NO_EMPTY);
            $hay = mb_strtolower(implode(' ', $r['competences'])); $matches = count(array_filter(array_unique($terms), fn($t)=>mb_strlen($t)>3 && str_contains($hay,$t)));
            $present['compatibilite']=100; $scores['compatibilite']=min(100,$matches*25);
            $weighted=0;$total=0;foreach($scores as $k=>$score){$w=(float)($weights[$k]??0);$weighted+=$score*$w;$total+=$w;}
            $r['score']= $total>0 ? round($weighted/$total) : 0; $r['criteres_scores']=$scores; $r['criteres_disponibles']=array_keys($present);
        }
        unset($r);
        usort($rows, fn($a,$b)=>$b['score']<=>$a['score']);
        return ['mission'=>$mission,'candidats'=>$rows,'poids'=>$weights];
    }
    /**
     * Récupérer les candidatures d'un étudiant.
     */
    public static function mesCandidatures(int $idEtudiant): array
    {
        $sql = "SELECT c.*, m.titre AS mission, m.budget,
                       u.nom AS nom_client, u.prenom AS prenom_client,
                       p.id_paiement, p.statut AS statut_paiement, p.montant, p.mode_test,
                       p.prix_etudiant, p.taux_commission, p.montant_commission, p.montant_net_etudiant, p.reference_transaction,
                       co.id_commande, co.statut AS statut_commande, co.date_limite, co.date_livraison, etst.statut AS statut_escrow_test,
                       l.id_livrable, l.description AS livrable_description, l.date_soumission
                FROM candidature c
                INNER JOIN mission m ON c.id_mission = m.id_mission
                INNER JOIN utilisateur u ON m.id_client = u.id_utilisateur
                LEFT JOIN paiement p ON c.id_candidature = p.id_candidature
                LEFT JOIN escrow_test etst ON etst.id_paiement = p.id_paiement
                LEFT JOIN commande co ON c.id_candidature = co.id_candidature
                LEFT JOIN livrable l ON l.id_livrable = (
                    SELECT MAX(l2.id_livrable) FROM livrable l2 WHERE l2.id_commande = co.id_commande
                )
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
        $sql = "SELECT c.*, m.titre AS mission, m.budget,
                       u.nom AS nom_etudiant, u.prenom AS prenom_etudiant,
                       co.id_commande, co.statut AS statut_commande, co.date_limite, co.date_livraison, etst.statut AS statut_escrow_test,
                       p.id_paiement, p.statut AS statut_paiement, p.mode_test,
                       e.id_evaluation, e.note AS note_client,
                       l.id_livrable, l.description AS livrable_description, l.date_soumission
                FROM candidature c
                INNER JOIN mission m ON c.id_mission = m.id_mission
                INNER JOIN utilisateur u ON c.id_etudiant = u.id_utilisateur
                LEFT JOIN commande co ON c.id_candidature = co.id_candidature
                LEFT JOIN paiement p ON p.id_candidature = c.id_candidature
                LEFT JOIN escrow_test etst ON etst.id_paiement = p.id_paiement
                LEFT JOIN evaluation e ON e.id_commande = co.id_commande
                LEFT JOIN livrable l ON l.id_livrable = (
                    SELECT MAX(l2.id_livrable) FROM livrable l2 WHERE l2.id_commande = co.id_commande
                )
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
        $sql = "SELECT m.*, c.nom AS categorie
                FROM mission m
                LEFT JOIN categorie c
                    ON m.id_categorie = c.id_categorie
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
        float $prixPropose
    ): bool {
        $sql = "INSERT INTO candidature
                    (id_etudiant, id_mission, message, prix_propose)
                VALUES
                    (:etudiant, :mission, :message, :prix)";

        $db = self::db();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare($sql);
            $stmt->execute([
                'etudiant' => $idEtudiant,
                'mission' => $idMission,
                'message' => $message,
                'prix' => $prixPropose
            ]);
            $history = $db->prepare(
                'INSERT INTO historique_candidature
                    (id_candidature, ancien_statut, nouveau_statut, id_acteur, raison)
                 VALUES (:id, NULL, \'en_attente\', :acteur, \'Candidature soumise\')'
            );
            $idCandidature = (int) $db->lastInsertId();
            $history->execute(['id' => $idCandidature, 'acteur' => $idEtudiant]);
            $mission = $db->prepare('SELECT id_client, titre FROM mission WHERE id_mission = :id');
            $mission->execute(['id' => $idMission]);
            $details = $mission->fetch(PDO::FETCH_ASSOC);
            if ($details) {
                Notification::creer((int) $details['id_client'], 'candidature', 'Nouvelle candidature', 'Une candidature a été reçue pour « ' . $details['titre'] . ' ».', $idEtudiant, 'candidatures-recues', $idCandidature);
            }
            $admins = $db->query("SELECT id_utilisateur FROM utilisateur WHERE role = 'admin' AND statut = 'actif'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($admins as $adminId) {
                Notification::creer((int) $adminId, 'candidature', 'Nouvelle candidature', 'Une nouvelle candidature a été déposée.', $idEtudiant, 'admin-historique-candidatures', $idCandidature);
            }
            $db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Modifier le statut d'une candidature par le client propriétaire.
     */
    public static function changerStatut(
        int $idCandidature,
        int $idClient,
        string $statut,
        ?int $idActeur = null,
        ?string $raison = null
    ): bool {
        if (!in_array($statut, ['acceptee', 'refusee'], true)) {
            return false;
        }

        $db = self::db();
        $db->beginTransaction();
        try {
            $lock = $db->prepare(
                "SELECT c.statut, c.id_etudiant, m.titre FROM candidature c JOIN mission m ON m.id_mission = c.id_mission
                 WHERE c.id_candidature = :id AND m.id_client = :client AND c.statut = 'en_attente'
                 FOR UPDATE"
            );
            $lock->execute(['id' => $idCandidature, 'client' => $idClient]);
            $current = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$current) {
                $db->rollBack();
                return false;
            }

            $update = $db->prepare('UPDATE candidature SET statut = :statut WHERE id_candidature = :id');
            $update->execute(['statut' => $statut, 'id' => $idCandidature]);
            $history = $db->prepare(
                'INSERT INTO historique_candidature
                    (id_candidature, ancien_statut, nouveau_statut, id_acteur, raison)
                 VALUES (:id, :ancien, :nouveau, :acteur, :raison)'
            );
            $history->execute([
                'id' => $idCandidature,
                'ancien' => $current['statut'],
                'nouveau' => $statut,
                'acteur' => $idActeur,
                'raison' => $raison !== null ? mb_substr(trim($raison), 0, 500) : null,
            ]);
            if ($statut === 'acceptee') {
                $order = $db->prepare(
                    'INSERT INTO commande (id_candidature, date_limite)
                     SELECT c.id_candidature, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL m.delai_jours DAY)
                     FROM candidature c JOIN mission m ON m.id_mission = c.id_mission
                     WHERE c.id_candidature = :id'
                );
                $order->execute(['id' => $idCandidature]);
            }
            $statusLabel = $statut === 'acceptee' ? 'acceptée' : 'refusée';
            Notification::creer((int) $current['id_etudiant'], 'candidature', 'Candidature ' . $statusLabel, 'Votre candidature pour « ' . $current['titre'] . ' » a été ' . $statusLabel . '.', $idClient, 'mes-candidatures', $idCandidature);
            $db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function historique(int $idCandidature): array
    {
        $stmt = self::db()->prepare(
            'SELECT h.*, u.nom AS nom_acteur, u.prenom AS prenom_acteur
             FROM historique_candidature h
             LEFT JOIN utilisateur u ON u.id_utilisateur = h.id_acteur
             WHERE h.id_candidature = :id ORDER BY h.date_action, h.id_historique'
        );
        $stmt->execute(['id' => $idCandidature]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** History grouped by candidature IDs already authorized by the caller's listing query. */
    public static function historiquesPourCandidatures(array $idsCandidature): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $idsCandidature),
            static fn (int $id): bool => $id > 0
        )));
        if (!$ids) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = self::db()->prepare(
            'SELECT h.*, u.nom AS nom_acteur, u.prenom AS prenom_acteur
             FROM historique_candidature h
             LEFT JOIN utilisateur u ON u.id_utilisateur = h.id_acteur
             WHERE h.id_candidature IN (' . $placeholders . ')
             ORDER BY h.id_candidature, h.date_action, h.id_historique'
        );
        $stmt->execute($ids);

        $history = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $event) {
            $history[(int) $event['id_candidature']][] = $event;
        }
        return $history;
    }

    /**
     * Retirer une candidature en attente.
     */
    public static function retirer(int $idCandidature, int $idEtudiant): bool
    {
        $db = self::db();
        $db->beginTransaction();
        try {
            $lock = $db->prepare("SELECT c.statut, m.id_client, m.titre FROM candidature c JOIN mission m ON m.id_mission = c.id_mission WHERE c.id_candidature = :id AND c.id_etudiant = :etudiant AND c.statut = 'en_attente' FOR UPDATE");
            $lock->execute(['id' => $idCandidature, 'etudiant' => $idEtudiant]);
            $current = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$current) {
                $db->rollBack();
                return false;
            }
            $db->prepare("UPDATE candidature SET statut = 'annulee' WHERE id_candidature = :id")
                ->execute(['id' => $idCandidature]);
            $history = $db->prepare(
                'INSERT INTO historique_candidature
                    (id_candidature, ancien_statut, nouveau_statut, id_acteur, raison)
                 VALUES (:id, :ancien, \'annulee\', :acteur, \'Candidature retirée par l’étudiant\')'
            );
            $history->execute(['id' => $idCandidature, 'ancien' => $current['statut'], 'acteur' => $idEtudiant]);
            Notification::creer((int) $current['id_client'], 'candidature', 'Candidature retirée', 'Une candidature pour « ' . $current['titre'] . ' » a été retirée par l’étudiant.', $idEtudiant, 'candidatures-recues', $idCandidature);
            $db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }
}
