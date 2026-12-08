<?php

namespace App\Controllers;

class AdminCommandesController extends Controller
{
    private const STATUTS = ['attente_paiement','paiement_confirme','fonds_reserves','livraison_attente','validation_client','fonds_liberes','litige','remboursement'];

    public function index(): void
    {
        $this->requireAdmin();
        $this->page = 'admin-commandes';
        $this->title = 'Commandes | Mahara Admin';
        $filters = [
            'q' => mb_substr(input($_GET, 'q'), 0, 80),
            'statut' => input($_GET, 'statut'),
            'id_candidature' => max(0,(int)input($_GET,'id_candidature')),
        ];
        if (!in_array($filters['statut'], self::STATUTS, true)) $filters['statut'] = '';
        $where = [];
        $params = [];
        if ($filters['q'] !== '') {
            $where[] = '(m.titre LIKE :titre OR et.nom LIKE :nom_etudiant OR cl.nom LIKE :nom_client)';
            $params += ['titre' => '%' . $filters['q'] . '%', 'nom_etudiant' => '%' . $filters['q'] . '%', 'nom_client' => '%' . $filters['q'] . '%'];
        }
        if ($filters['statut'] !== '') {
            $where[] = 'co.statut = :statut';
            $params['statut'] = $filters['statut'];
        }
        if($filters['id_candidature']>0){$where[]='ca.id_candidature=:candidature';$params['candidature']=$filters['id_candidature'];}
        $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $joins = ' FROM commande co JOIN candidature ca ON ca.id_candidature = co.id_candidature
                   JOIN mission m ON m.id_mission = ca.id_mission
                   JOIN utilisateur et ON et.id_utilisateur = ca.id_etudiant
                   JOIN utilisateur cl ON cl.id_utilisateur = m.id_client
                   LEFT JOIN paiement p ON p.id_candidature = ca.id_candidature
                   LEFT JOIN escrow_test e ON e.id_paiement = p.id_paiement';
        $count = $this->db->prepare('SELECT COUNT(*)' . $joins . $clause);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $page = max(1, (int) ($_GET['p'] ?? 1));
        $limit = 30;
        $stmt = $this->db->prepare(
            'SELECT co.*, ca.id_candidature, m.titre AS mission,
                    CONCAT(et.prenom," ",et.nom) AS etudiant,
                    CONCAT(cl.prenom," ",cl.nom) AS client,
                    p.statut AS paiement_statut, p.mode_test, e.statut AS escrow_test_statut
             ' . $joins . $clause . ' ORDER BY co.date_creation DESC LIMIT :limite OFFSET :decalage'
        );
        foreach ($params as $key => $value) $stmt->bindValue($key, $value);
        $stmt->bindValue('limite', $limit, \PDO::PARAM_INT);
        $stmt->bindValue('decalage', ($page - 1) * $limit, \PDO::PARAM_INT);
        $stmt->execute();
        $commandes = $stmt->fetchAll();
        $this->render('commandes', compact('commandes', 'filters', 'page', 'limit', 'total'));
    }
}
