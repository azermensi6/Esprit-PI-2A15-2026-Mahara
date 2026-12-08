<?php

namespace App\Controllers;

use App\Models\Paiement;

class AdminPaiementsController extends Controller
{
    protected string $page = 'admin-paiements';
    protected string $title = 'Paiements | Mahara Admin';

    public function index(): void
    {
        // Vérifier les droits d'accès (AuthController::requireRole('admin'))
        $this->requireAdmin();
        $this->page  = 'admin-paiements';
        $this->title = 'Paiements | Mahara Admin';

        $flash = takeFlash();
        $message = $flash['message'] ?? null;

        $q=mb_substr(trim(input($_GET,'q')),0,80);$limit=30;$total=Paiement::compterAdmin($q);$pages=max(1,(int)ceil($total/$limit));$page=min(max(1,(int)input($_GET,'p')),$pages);
        $paiements = Paiement::allWithDetails($q,$limit,($page-1)*$limit);

        $this->render('paiements', compact('paiements','message','q','page','pages','total'));
    }
}
