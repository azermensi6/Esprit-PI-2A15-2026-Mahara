<?php

namespace App\Controllers;

class AdminCommissionController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $this->page = 'admin-commissions';
        $this->title = 'Commissions | Mahara Admin';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $rawId = input($_POST, 'id_categorie');
            $idCategorie = $rawId === '' ? null : filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $rawRate = input($_POST, 'taux');
            $rate = filter_var($rawRate, FILTER_VALIDATE_FLOAT);
            if (($rawId !== '' && $idCategorie === false) || $rate === false || $rate < 0 || $rate > 100) {
                setFlash('danger', 'Choisis une catégorie valide et un taux entre 0 et 100 %.');
                $this->redirect('admin-commissions');
            }

            $this->db->beginTransaction();
            try {
                $rateValue = number_format((float) $rate, 2, '.', '');
                if ($idCategorie === null) {
                    $this->db->exec('UPDATE parametre_commission SET actif = 0 WHERE id_categorie IS NULL');
                    $insert = $this->db->prepare('INSERT INTO parametre_commission (id_categorie, taux, actif) VALUES (NULL, :taux, 1)');
                    $insert->execute(['taux' => $rateValue]);
                } else {
                    $update = $this->db->prepare('UPDATE parametre_commission SET taux = :taux, actif = 1 WHERE id_categorie = :categorie');
                    $update->execute(['taux' => $rateValue, 'categorie' => $idCategorie]);
                    if ($update->rowCount() === 0) {
                        $exists = $this->db->prepare('SELECT 1 FROM parametre_commission WHERE id_categorie = :categorie');
                        $exists->execute(['categorie' => $idCategorie]);
                        if (!$exists->fetchColumn()) {
                            $insert = $this->db->prepare('INSERT INTO parametre_commission (id_categorie, taux, actif) VALUES (:categorie, :taux, 1)');
                            $insert->execute(['categorie' => $idCategorie, 'taux' => $rateValue]);
                        }
                    }
                }
                $this->db->commit();
                setFlash('success', 'Le nouveau taux est actif. Les opérations déjà créées gardent leur taux initial.');
            } catch (\Throwable $e) {
                if ($this->db->inTransaction()) $this->db->rollBack();
                throw $e;
            }
            $this->redirect('admin-commissions');
        }

        $taux = $this->db->query('SELECT p.*, c.nom AS categorie FROM parametre_commission p LEFT JOIN categorie c ON c.id_categorie = p.id_categorie WHERE p.actif = 1 ORDER BY p.id_categorie IS NOT NULL, c.nom')->fetchAll();
        $categories = $this->db->query('SELECT id_categorie, nom FROM categorie ORDER BY nom')->fetchAll();
        $revenus = $this->db->query("SELECT COALESCE(SUM(montant_commission),0) FROM paiement WHERE mode_test = 0 AND statut IN ('bloque','libere')")->fetchColumn();
        $mensuel=$this->db->query("SELECT DATE_FORMAT(date_paiement,'%Y-%m') AS mois,SUM(montant_commission) AS montant FROM paiement WHERE mode_test=0 AND statut IN ('bloque','libere') GROUP BY DATE_FORMAT(date_paiement,'%Y-%m') ORDER BY mois DESC LIMIT 24")->fetchAll();
        $parEtudiant=$this->db->query("SELECT u.id_utilisateur,u.prenom,u.nom,SUM(p.montant_commission) AS commission,COUNT(*) AS transactions FROM paiement p JOIN candidature c ON c.id_candidature=p.id_candidature JOIN utilisateur u ON u.id_utilisateur=c.id_etudiant WHERE p.mode_test=0 AND p.statut IN ('bloque','libere') GROUP BY u.id_utilisateur ORDER BY commission DESC LIMIT 100")->fetchAll();
        $parCategorie=$this->db->query("SELECT cat.nom,SUM(p.montant_commission) AS commission,COUNT(*) AS transactions FROM paiement p JOIN candidature c ON c.id_candidature=p.id_candidature JOIN mission m ON m.id_mission=c.id_mission JOIN categorie cat ON cat.id_categorie=m.id_categorie WHERE p.mode_test=0 AND p.statut IN ('bloque','libere') GROUP BY cat.id_categorie ORDER BY commission DESC")->fetchAll();
        $transactions=$this->db->query("SELECT p.id_paiement,p.reference_transaction,p.montant,p.montant_commission,p.taux_commission,p.date_paiement,p.statut,m.titre,CONCAT(et.prenom,' ',et.nom) AS etudiant,CONCAT(cl.prenom,' ',cl.nom) AS client FROM paiement p JOIN candidature c ON c.id_candidature=p.id_candidature JOIN mission m ON m.id_mission=c.id_mission JOIN utilisateur et ON et.id_utilisateur=c.id_etudiant JOIN utilisateur cl ON cl.id_utilisateur=m.id_client WHERE p.mode_test=0 AND p.statut IN ('bloque','libere') ORDER BY p.date_paiement DESC LIMIT 200")->fetchAll();
        $this->render('commissions', compact('taux', 'categories', 'revenus','mensuel','parEtudiant','parCategorie','transactions'));
    }
}
