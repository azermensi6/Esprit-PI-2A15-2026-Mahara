<?php
namespace App\Controllers;

use App\Models\ServiceEtudiant;

class ServiceController extends Controller
{
    private const PAGE_SIZE=12;

    public function liste(): void
    {
        $q=trim(input($_GET,'q'));$rawMin=input($_GET,'min');$rawMax=input($_GET,'max');$min=is_numeric($rawMin)&&$rawMin>=0?(string)$rawMin:'';$max=is_numeric($rawMax)&&$rawMax>=0?(string)$rawMax:'';
        $filters=['q'=>mb_substr($q,0,100),'category'=>max(0,(int)input($_GET,'category')),'skill'=>max(0,(int)input($_GET,'skill')),'min'=>$min,'max'=>$max];$rows=ServiceEtudiant::catalogue($filters);$total=count($rows);$pages=max(1,(int)ceil($total/self::PAGE_SIZE));$page=min(max(1,(int)input($_GET,'p')),$pages);$services=array_slice($rows,($page-1)*self::PAGE_SIZE,self::PAGE_SIZE);$user=currentUser();
        $this->renderFront('services',['services'=>$services,'filters'=>$filters,'categories'=>ServiceEtudiant::categories(),'competences'=>ServiceEtudiant::competences(),'page'=>$page,'pages'=>$pages,'total'=>$total,'role'=>$user['role']??'','flash'=>takeFlash()]);
    }

    public function detail(): void
    {
        $id=max(0,(int)input($_GET,'id'));$service=ServiceEtudiant::find($id);if(!$service){http_response_code(404);$this->redirect('services');}
        if($_SERVER['REQUEST_METHOD']==='POST'){$this->requireFrontRole(['client'],'service-detail',['id'=>$id]);$this->verifierCsrf();$verified=$this->db->prepare('SELECT email_verifie FROM utilisateur WHERE id_utilisateur=:id');$verified->execute(['id'=>$_SESSION['user_id']]);if(!(int)$verified->fetchColumn()){setFlash('danger','Vérifiez votre adresse email depuis votre profil avant de commander.');$this->redirect('service-detail',['id'=>$id]);}try{$key=input($_POST,'service_order_key');$candidature=ServiceEtudiant::commander($id,(int)$_SESSION['user_id'],$key);$this->redirect('payer',['id_candidature'=>$candidature]);}catch(\Throwable $e){setFlash('danger',$e instanceof \RuntimeException?$e->getMessage():'La commande n’a pas pu être créée.');$this->redirect('service-detail',['id'=>$id]);}}
        $user=currentUser();$verified=false;if(($user['role']??'')==='client'){$q=$this->db->prepare('SELECT email_verifie FROM utilisateur WHERE id_utilisateur=:id');$q->execute(['id'=>$user['id']]);$verified=(bool)$q->fetchColumn();}$this->renderFront('service-detail',['service'=>$service,'role'=>$user['role']??'','emailVerified'=>$verified,'serviceOrderKey'=>bin2hex(random_bytes(32)),'flash'=>takeFlash()]);
    }

    public function mesServices(): void
    {
        $this->requireFrontRole(['etudiant'],'mes-services');if($_SERVER['REQUEST_METHOD']==='POST'){$this->verifierCsrf();$id=(int)input($_POST,'id_service');$action=input($_POST,'action');$status=['publier'=>'publie','pause'=>'brouillon','retirer'=>'suspendu'][$action]??'';setFlash($status&&ServiceEtudiant::changerStatut($id,(int)$_SESSION['user_id'],$status)?'success':'danger',$status?'Statut du service mis à jour.':'Action impossible sur ce service.');$this->redirect('mes-services');}
        $services=ServiceEtudiant::pourEtudiant((int)$_SESSION['user_id']);$this->renderFront('mes-services',['services'=>$services,'flash'=>takeFlash()]);
    }

    public function formulaire(): void
    {
        $this->requireFrontRole(['etudiant'],'service-form',$_GET);$student=(int)$_SESSION['user_id'];$id=max(0,(int)input($_GET,'id'));$existing=$id?ServiceEtudiant::findOwnedForEdit($id,$student):null;if($id&&!$existing){setFlash('danger','Service introuvable.');$this->redirect('mes-services');}
        $old=['titre'=>$existing['titre']??'','description'=>$existing['description']??'','id_categorie'=>(string)($existing['id_categorie']??''),'prix'=>(string)($existing['prix']??''),'delai_jours'=>(string)($existing['delai_jours']??'7'),'statut'=>$existing['statut']??'brouillon'];$selected=array_map('intval',$existing['competences']??[]);$errors=[];
        if($_SERVER['REQUEST_METHOD']==='POST'){$this->verifierCsrf();foreach($old as $k=>$_)$old[$k]=input($_POST,$k);$selected=array_values(array_unique(array_filter(array_map('intval',is_array($_POST['competences']??null)?$_POST['competences']:[]))));$catIds=array_map(fn($x)=>(int)$x['id_categorie'],ServiceEtudiant::categories());if(mb_strlen($old['titre'])<5||mb_strlen($old['titre'])>120)$errors['titre']='Le titre doit contenir de 5 à 120 caractères.';if(!in_array((int)$old['id_categorie'],$catIds,true))$errors['id_categorie']='Choisissez une catégorie.';if(mb_strlen($old['description'])<30||mb_strlen($old['description'])>5000)$errors['description']='La description doit contenir de 30 à 5000 caractères.';if(!preg_match('/^(?:0|[1-9]\d{0,6})(?:\.\d{1,2})?$/D',$old['prix'])||(float)$old['prix']<=0||(float)$old['prix']>1000000)$errors['prix']='Le prix étudiant doit être positif et inférieur à 1 000 000 TND.';if(filter_var($old['delai_jours'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>365]])===false)$errors['delai_jours']='Délai entre 1 et 365 jours.';if(!in_array($old['statut'],['brouillon','publie','suspendu'],true))$errors['statut']='Statut invalide.';
            if(!$errors){[$priceWhole,$priceFraction]=array_pad(explode('.',$old['prix'],2),2,'');$price=$priceWhole.'.'.str_pad($priceFraction,2,'0');try{$sid=ServiceEtudiant::enregistrer($id,$student,['cat'=>(int)$old['id_categorie'],'title'=>trim($old['titre']),'description'=>trim($old['description']),'price'=>$price,'days'=>(int)$old['delai_jours'],'status'=>$old['statut']],$selected);setFlash('success','Service enregistré.');$this->redirect('mes-services');}catch(\Throwable $e){$errors['global']='Enregistrement impossible. Vérifiez les compétences et réessayez.';}}
        }
        $this->renderFront('service-form',['id'=>$id,'old'=>$old,'selected'=>$selected,'errors'=>$errors,'categories'=>ServiceEtudiant::categories(),'competences'=>ServiceEtudiant::competences()]);
    }
}
