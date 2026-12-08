<?php

namespace App\Controllers;

use App\Models\Remboursement;

class AdminRemboursementsController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $this->page = 'admin-remboursements';
        $this->title = 'Remboursements | Mahara Admin';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $id = filter_var($_POST['id_remboursement'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $status = input($_POST, 'statut');
            $reason = input($_POST, 'justification');
            if ($id === false || !in_array($status, ['examen','accepte','refuse'], true) || mb_strlen($reason) < 10 || mb_strlen($reason) > 1000) {
                setFlash('danger', 'Choisis une décision valide et justifie-la en 10 à 1000 caractères.');
            } elseif (Remboursement::traiter((int) $id, (int) $_SESSION['user_id'], $status, $reason)) {
                setFlash('success', 'La demande a été mise à jour. Un remboursement accepté attend toujours la confirmation du prestataire.');
            } else {
                setFlash('danger', 'La demande est introuvable ou a déjà été traitée.');
            }
            $this->redirect('admin-remboursements');
        }
        $statut = input($_GET, 'statut');
        $q = mb_substr(trim(input($_GET,'q')),0,80);
        $limit = 30;
        $total = Remboursement::adminCount($statut,$q);
        $pages = max(1,(int)ceil($total/$limit));
        $page = min(max(1,(int)input($_GET,'p')),$pages);
        $this->render('remboursements', [
            'demandes' => Remboursement::adminListe($statut,$q,$limit,($page-1)*$limit),
            'historique' => Remboursement::historique(),
            'statut' => $statut,
            'q'=>$q,'page'=>$page,'pages'=>$pages,'total'=>$total,
            'flash' => takeFlash(),
        ]);
    }
}
