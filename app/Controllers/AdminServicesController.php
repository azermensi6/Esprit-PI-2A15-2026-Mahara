<?php
namespace App\Controllers;

use App\Models\ServiceEtudiant;

class AdminServicesController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();if($_SERVER['REQUEST_METHOD']==='POST'){$this->verifierCsrf();$id=(int)input($_POST,'id_service');$status=input($_POST,'statut');setFlash(ServiceEtudiant::adminStatut($id,$status)?'success':'danger',in_array($status,['publie','suspendu'],true)?'Statut du service modifié.':'Statut invalide.');$this->redirect('admin-services');}
        $q=mb_substr(trim(input($_GET,'q')),0,100);$status=input($_GET,'statut');if(!in_array($status,['brouillon','publie','suspendu'],true))$status='';$page=max(1,(int)input($_GET,'p'));$perPage=30;$total=ServiceEtudiant::adminCount($q,$status);$pages=max(1,(int)ceil($total/$perPage));$page=min($page,$pages);$services=ServiceEtudiant::adminListe($q,$status,$perPage,($page-1)*$perPage);$this->page='admin-services';$this->title='Services étudiants | Mahara Admin';$this->render('services',compact('services','q','status','page','pages','total'));
    }
}
