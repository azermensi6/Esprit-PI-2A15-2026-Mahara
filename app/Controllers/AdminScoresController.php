<?php
namespace App\Controllers;

class AdminScoresController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $this->db->beginTransaction();
            try {
                $update=$this->db->prepare('UPDATE regle_score_candidat SET poids=:poids, actif=:actif WHERE code_critere=:code');
                foreach ($this->db->query('SELECT code_critere FROM regle_score_candidat')->fetchAll(\PDO::FETCH_COLUMN) as $code) {
                    $poids=filter_var($_POST['poids'][$code] ?? null,FILTER_VALIDATE_FLOAT);
                    if ($poids===false || $poids<0 || $poids>100) throw new \InvalidArgumentException('Chaque poids doit être entre 0 et 100.');
                    $update->execute(['poids'=>$poids,'actif'=>isset($_POST['actif'][$code])?1:0,'code'=>$code]);
                }
                $this->db->commit(); setFlash('success','Poids de comparaison enregistrés.');
            } catch (\Throwable $e) {
                if($this->db->inTransaction())$this->db->rollBack();
                setFlash('danger',$e instanceof \InvalidArgumentException ? $e->getMessage() : 'Impossible d’enregistrer les réglages.');
            }
            $this->redirect('admin-scores-candidats');
        }
        $regles=$this->db->query('SELECT * FROM regle_score_candidat ORDER BY code_critere')->fetchAll();
        $this->page='admin-scores-candidats'; $this->title='Comparaison des candidats | Mahara Admin';
        $this->render('scores-candidats',compact('regles'));
    }
}
