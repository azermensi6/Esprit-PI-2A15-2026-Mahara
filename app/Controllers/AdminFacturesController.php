<?php
namespace App\Controllers;

use App\Models\Facture;

final class AdminFacturesController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $this->page = 'admin-factures';
        $this->title = 'Factures confirmées | Mahara Admin';
        Facture::synchroniserConfirmationsAdmin();
        $q=mb_substr(trim(input($_GET,'q')),0,80);$limit=30;$total=Facture::compterAdmin($q);$pages=max(1,(int)ceil($total/$limit));$page=min(max(1,(int)input($_GET,'p')),$pages);
        $this->render('factures', ['factures'=>Facture::pourAdmin(null,$q,$limit,($page-1)*$limit),'q'=>$q,'page'=>$page,'pages'=>$pages,'total'=>$total]);
    }
}
