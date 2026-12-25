<?php

namespace App\Controllers;

use App\Models\TachesAuto;
use App\Models\Tunisie;
use PDOException;

/**
 * Métier avancé · Tableau de bord admin EN DIRECT (index.php?page=admin-live).
 * La page se met à jour toute seule toutes les 10 secondes grâce à index.php?page=admin-live-data (JSON) :
 * indicateurs clés, graphiques (14 derniers jours), carte de la Tunisie par gouvernorat, fil d'activité.
 * « En direct » = interrogation régulière (XAMPP n'a pas de WebSocket) : simple, fiable et suffisant ici.
 */
class AdminLiveController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $this->page  = 'admin-live';
        $this->title = 'Tableau de bord en direct | Mahara Admin';
        $this->render('admin-live', [], 'admin-live-scripts');
    }

    public function donnees(): void
    {
        $this->requireAdmin();
        TachesAuto::lancerSiNecessaire();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'heure'       => date('H:i:s'),
            'kpi'         => $this->indicateurs(),
            'jours'       => $this->parJour(),
            'categories'  => $this->db->query(
                "SELECT c.nom AS label, COUNT(m.id_mission) AS valeur FROM categorie c
                 LEFT JOIN mission m ON m.id_categorie = c.id_categorie GROUP BY c.id_categorie ORDER BY valeur DESC"
            )->fetchAll(),
            'paiements'   => $this->db->query("SELECT statut AS label, COUNT(*) AS valeur, COALESCE(SUM(montant), 0) AS montant FROM paiement GROUP BY statut")->fetchAll(),
            'gouvernorats' => $this->parGouvernorat(),
            'activite'    => $this->activite(),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function nombre(string $sql): float
    {
        try {
            return (float) $this->db->query($sql)->fetchColumn();
        } catch (PDOException) {
            return 0;
        }
    }

    private function indicateurs(): array
    {
        return [
            'utilisateurs'     => $this->nombre('SELECT COUNT(*) FROM utilisateur'),
            'nouveaux_7j'      => $this->nombre('SELECT COUNT(*) FROM utilisateur WHERE date_inscription >= NOW() - INTERVAL 7 DAY'),
            'comptes_attente'  => $this->nombre("SELECT COUNT(*) FROM utilisateur WHERE statut = 'en_attente'"),
            'missions_ouvertes' => $this->nombre("SELECT COUNT(*) FROM mission WHERE statut = 'ouverte'"),
            'missions_en_cours' => $this->nombre("SELECT COUNT(*) FROM mission WHERE statut = 'en_cours'"),
            'missions_urgentes' => $this->nombre("SELECT COUNT(*) FROM mission WHERE statut = 'ouverte' AND urgente = 1"),
            'candidatures_7j'  => $this->nombre('SELECT COUNT(*) FROM candidature WHERE date_candidature >= NOW() - INTERVAL 7 DAY'),
            'volume'           => $this->nombre('SELECT COALESCE(SUM(montant), 0) FROM paiement'),
            'marge'            => $this->nombre("SELECT COALESCE(SUM(commission + frais_urgence), 0) FROM paiement WHERE statut = 'libere'"),
            'bloque'           => $this->nombre("SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE statut = 'bloque'"),
            'reclamations'     => $this->nombre("SELECT COUNT(*) FROM reclamation WHERE statut IN ('en_attente','en_cours')"),
            'reclamations_auto' => $this->nombre("SELECT COUNT(*) FROM reclamation WHERE automatique = 1 AND statut IN ('en_attente','en_cours')"),
            'inscriptions'     => $this->nombre('SELECT COUNT(*) FROM inscription_formation'),
            'certificats'      => $this->nombre("SELECT COUNT(*) FROM inscription_formation WHERE statut = 'terminee'"),
            'messages_24h'     => $this->nombre('SELECT COUNT(*) FROM message WHERE date_envoi >= NOW() - INTERVAL 1 DAY'),
            'note_moyenne'     => round($this->nombre('SELECT COALESCE(AVG(note), 0) FROM avis'), 1),
        ];
    }

    /** Inscriptions, missions et candidatures par jour sur les 14 derniers jours */
    private function parJour(): array
    {
        $jours = [];
        for ($i = 13; $i >= 0; $i--) {
            $jours[date('Y-m-d', strtotime("-$i days"))] = ['inscriptions' => 0, 'missions' => 0, 'candidatures' => 0];
        }
        $series = [
            'inscriptions' => 'SELECT DATE(date_inscription) AS j, COUNT(*) AS n FROM utilisateur WHERE date_inscription >= CURDATE() - INTERVAL 13 DAY GROUP BY j',
            'missions'     => 'SELECT DATE(date_publication) AS j, COUNT(*) AS n FROM mission WHERE date_publication >= CURDATE() - INTERVAL 13 DAY GROUP BY j',
            'candidatures' => 'SELECT DATE(date_candidature) AS j, COUNT(*) AS n FROM candidature WHERE date_candidature >= CURDATE() - INTERVAL 13 DAY GROUP BY j',
        ];
        foreach ($series as $nom => $sql) {
            foreach ($this->db->query($sql) as $l) {
                if (isset($jours[$l['j']])) {
                    $jours[$l['j']][$nom] = (int) $l['n'];
                }
            }
        }
        $sortie = [];
        foreach ($jours as $date => $v) {
            $sortie[] = ['jour' => date('d/m', strtotime($date))] + $v;
        }
        return $sortie;
    }

    /** Activité par gouvernorat (missions, étudiants, offres), à partir des villes saisies */
    private function parGouvernorat(): array
    {
        $g = [];
        $ajouter = function (string $sql, string $cle) use (&$g): void {
            try {
                foreach ($this->db->query($sql) as $l) {
                    $gouv = Tunisie::gouvernorat($l['ville']);
                    if ($gouv !== null) {
                        $g[$gouv][$cle] = ($g[$gouv][$cle] ?? 0) + (int) $l['n'];
                    }
                }
            } catch (PDOException) {
            }
        };
        $ajouter("SELECT ville, COUNT(*) AS n FROM mission WHERE ville IS NOT NULL AND ville <> '' GROUP BY ville", 'missions');
        $ajouter("SELECT ville, COUNT(*) AS n FROM utilisateur WHERE role = 'etudiant' AND ville IS NOT NULL GROUP BY ville", 'etudiants');
        $ajouter("SELECT ville, COUNT(*) AS n FROM offre_emploi WHERE ville IS NOT NULL AND ville <> '' GROUP BY ville", 'offres');
        foreach ($g as $nom => $v) {
            $g[$nom] = ['missions' => $v['missions'] ?? 0, 'etudiants' => $v['etudiants'] ?? 0, 'offres' => $v['offres'] ?? 0];
            $g[$nom]['total'] = array_sum($g[$nom]);
        }
        return $g;
    }

    /** Fil des 12 derniers événements de la plateforme */
    private function activite(): array
    {
        $sql = "(SELECT 'mission' AS type, CONCAT('Nouvelle mission : ', titre) AS texte, date_publication AS d FROM mission ORDER BY id_mission DESC LIMIT 6)
                UNION ALL (SELECT 'candidature', CONCAT(u.prenom, ' a postulé à « ', m.titre, ' »'), c.date_candidature FROM candidature c JOIN utilisateur u ON u.id_utilisateur = c.id_etudiant JOIN mission m ON m.id_mission = c.id_mission ORDER BY c.id_candidature DESC LIMIT 6)
                UNION ALL (SELECT 'paiement', CONCAT('Paiement de ', FORMAT(montant, 2), ' TND (', statut, ')'), date_paiement FROM paiement ORDER BY id_paiement DESC LIMIT 6)
                UNION ALL (SELECT 'compte', CONCAT('Nouveau compte : ', prenom, ' (', role, ')'), date_inscription FROM utilisateur ORDER BY id_utilisateur DESC LIMIT 6)
                UNION ALL (SELECT 'reclamation', CONCAT(IF(automatique = 1, '🤖 ', ''), 'Réclamation : ', sujet), date_reclamation FROM reclamation ORDER BY id_reclamation DESC LIMIT 6)
                ORDER BY d DESC LIMIT 12";
        try {
            return array_map(fn($l) => ['type' => $l['type'], 'texte' => $l['texte'], 'date' => dateFr($l['d'], true)], $this->db->query($sql)->fetchAll());
        } catch (PDOException) {
            return [];
        }
    }
}
