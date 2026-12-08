<?php
namespace App\Models;

use PDO;
use PDOException;

class ServiceEtudiant extends Model
{
    public static function categories(): array { return self::db()->query('SELECT id_categorie,nom FROM categorie ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC); }
    public static function competences(): array { return self::db()->query('SELECT id_competence,nom FROM competence ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC); }

    public static function catalogue(array $filters): array
    {
        $sql="SELECT s.*,c.nom AS categorie,u.id_utilisateur,u.prenom,u.nom AS nom_etudiant,u.niveau_etude,u.disponibilite,
          (SELECT COUNT(*) FROM realisation r WHERE r.id_etudiant=s.id_etudiant) AS nb_portfolio,
          (SELECT AVG(e.note) FROM evaluation e WHERE e.id_etudiant=s.id_etudiant) AS note_moyenne,
          (SELECT GROUP_CONCAT(cp.nom ORDER BY cp.nom SEPARATOR ', ') FROM service_competence sc JOIN competence cp ON cp.id_competence=sc.id_competence WHERE sc.id_service=s.id_service) AS competences,
          s.prix*(1+COALESCE((SELECT p.taux FROM parametre_commission p WHERE p.actif=1 AND p.id_categorie=s.id_categorie ORDER BY p.id_parametre DESC LIMIT 1),(SELECT p.taux FROM parametre_commission p WHERE p.actif=1 AND p.id_categorie IS NULL ORDER BY p.id_parametre DESC LIMIT 1),0)/100) AS prix_final
          FROM service_etudiant s JOIN categorie c ON c.id_categorie=s.id_categorie JOIN utilisateur u ON u.id_utilisateur=s.id_etudiant WHERE s.statut='publie'";
        $params=[];
        if($filters['q']!==''){$sql.=' AND (s.titre LIKE :q1 OR s.description LIKE :q2 OR u.nom LIKE :q3 OR u.prenom LIKE :q4 OR EXISTS (SELECT 1 FROM service_competence sc JOIN competence cp ON cp.id_competence=sc.id_competence WHERE sc.id_service=s.id_service AND cp.nom LIKE :q5))';foreach(range(1,5) as $i)$params['q'.$i]='%'.$filters['q'].'%';}
        if($filters['category']>0){$sql.=' AND s.id_categorie=:category';$params['category']=$filters['category'];}
        if($filters['skill']>0){$sql.=' AND EXISTS (SELECT 1 FROM service_competence sx WHERE sx.id_service=s.id_service AND sx.id_competence=:skill)';$params['skill']=$filters['skill'];}
        if($filters['min']!==''){$sql.=' AND s.prix*(1+COALESCE((SELECT p.taux FROM parametre_commission p WHERE p.actif=1 AND p.id_categorie=s.id_categorie ORDER BY p.id_parametre DESC LIMIT 1),(SELECT p.taux FROM parametre_commission p WHERE p.actif=1 AND p.id_categorie IS NULL ORDER BY p.id_parametre DESC LIMIT 1),0)/100)>=:min';$params['min']=(float)$filters['min'];}
        if($filters['max']!==''){$sql.=' AND s.prix*(1+COALESCE((SELECT p.taux FROM parametre_commission p WHERE p.actif=1 AND p.id_categorie=s.id_categorie ORDER BY p.id_parametre DESC LIMIT 1),(SELECT p.taux FROM parametre_commission p WHERE p.actif=1 AND p.id_categorie IS NULL ORDER BY p.id_parametre DESC LIMIT 1),0)/100)<=:max';$params['max']=(float)$filters['max'];}
        $sql.=' ORDER BY s.date_modification DESC,s.id_service DESC';$stmt=self::db()->prepare($sql);$stmt->execute($params);return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id, bool $publishedOnly=true): ?array
    {
        $sql='SELECT s.*,c.nom AS categorie,u.prenom,u.nom AS nom_etudiant,u.niveau_etude,u.disponibilite,u.id_utilisateur,(SELECT AVG(e.note) FROM evaluation e WHERE e.id_etudiant=u.id_utilisateur) AS note_moyenne,(SELECT COUNT(*) FROM evaluation e WHERE e.id_etudiant=u.id_utilisateur) AS nb_notes FROM service_etudiant s JOIN categorie c ON c.id_categorie=s.id_categorie JOIN utilisateur u ON u.id_utilisateur=s.id_etudiant WHERE s.id_service=:id'.($publishedOnly?" AND s.statut='publie'":'');$q=self::db()->prepare($sql);$q->execute(['id'=>$id]);$row=$q->fetch(PDO::FETCH_ASSOC);if(!$row)return null;
        $q=self::db()->prepare('SELECT cp.id_competence,cp.nom FROM service_competence sc JOIN competence cp ON cp.id_competence=sc.id_competence WHERE sc.id_service=:id ORDER BY cp.nom');$q->execute(['id'=>$id]);$row['competences']=$q->fetchAll(PDO::FETCH_ASSOC);
        $q=self::db()->prepare('SELECT r.id_realisation,r.titre,r.description,r.lien,r.date_realisation,cp.nom AS competence FROM realisation r JOIN competence cp ON cp.id_competence=r.id_competence WHERE r.id_etudiant=:id ORDER BY r.date_realisation DESC,r.id_realisation DESC LIMIT 12');$q->execute(['id'=>$row['id_etudiant']]);$row['portfolio']=$q->fetchAll(PDO::FETCH_ASSOC);
        $price=Paiement::calculerPrix((string)$row['prix'],(int)$row['id_categorie']);$row['prix_final']=$price['montant_final']??$row['prix'];$row['commission']=$price['montant_commission']??'0.00';$row['taux_commission']=$price['taux_commission']??0;return $row;
    }

    public static function pourEtudiant(int $studentId): array
    {
        $q=self::db()->prepare('SELECT s.*,c.nom AS categorie,(SELECT COUNT(*) FROM mission m WHERE m.source_service_id=s.id_service) AS nb_commandes FROM service_etudiant s JOIN categorie c ON c.id_categorie=s.id_categorie WHERE s.id_etudiant=:id ORDER BY s.date_modification DESC');$q->execute(['id'=>$studentId]);return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function findOwnedForEdit(int $id,int $studentId): ?array
    {
        $q=self::db()->prepare('SELECT * FROM service_etudiant WHERE id_service=:id AND id_etudiant=:student');$q->execute(['id'=>$id,'student'=>$studentId]);$row=$q->fetch(PDO::FETCH_ASSOC);if(!$row)return null;$q=self::db()->prepare('SELECT id_competence FROM service_competence WHERE id_service=:id');$q->execute(['id'=>$id]);$row['competences']=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));return $row;
    }

    public static function enregistrer(int $id,int $studentId,array $data,array $skills): int
    {
        $db=self::db();$skills=array_values(array_unique(array_map('intval',$skills)));
        if($skills){$valid=$db->prepare('SELECT COUNT(*) FROM competence WHERE id_competence IN ('.implode(',',array_fill(0,count($skills),'?')).')');$valid->execute($skills);if((int)$valid->fetchColumn()!==count($skills))throw new \InvalidArgumentException('Compétence invalide.');}
        $db->beginTransaction();try{
            if($id>0){$check=$db->prepare('SELECT statut FROM service_etudiant WHERE id_service=:id AND id_etudiant=:student FOR UPDATE');$check->execute(['id'=>$id,'student'=>$studentId]);$current=$check->fetchColumn();if($current===false)throw new \RuntimeException('Service introuvable.');if($current==='suspendu')$data['status']='suspendu';$q=$db->prepare('UPDATE service_etudiant SET id_categorie=:cat,titre=:title,description=:description,prix=:price,delai_jours=:days,statut=:status WHERE id_service=:id AND id_etudiant=:student');$q->execute($data+['id'=>$id,'student'=>$studentId]);$serviceId=$id;
            }else{$q=$db->prepare('INSERT INTO service_etudiant (id_etudiant,id_categorie,titre,description,prix,delai_jours,statut) VALUES (:student,:cat,:title,:description,:price,:days,:status)');$q->execute($data+['student'=>$studentId]);$serviceId=(int)$db->lastInsertId();}
            $db->prepare('DELETE FROM service_competence WHERE id_service=:id')->execute(['id'=>$serviceId]);if($skills){$link=$db->prepare('INSERT INTO service_competence (id_service,id_competence) VALUES (:service,:skill)');foreach(array_unique($skills) as $skill)$link->execute(['service'=>$serviceId,'skill'=>$skill]);}$db->commit();return $serviceId;
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }

    public static function changerStatut(int $id,int $studentId,string $status): bool
    {if(!in_array($status,['brouillon','publie'],true))return false;$q=self::db()->prepare("UPDATE service_etudiant SET statut=:status WHERE id_service=:id AND id_etudiant=:student AND statut<>'suspendu'");$q->execute(['status'=>$status,'id'=>$id,'student'=>$studentId]);return $q->rowCount()>0;}

    public static function adminListe(string $q,string $status,int $limit=30,int $offset=0): array
    {$sql='SELECT s.*,c.nom AS categorie,u.nom AS nom_etudiant,u.prenom AS prenom_etudiant,(SELECT COUNT(*) FROM mission m WHERE m.source_service_id=s.id_service) AS nb_commandes FROM service_etudiant s JOIN categorie c ON c.id_categorie=s.id_categorie JOIN utilisateur u ON u.id_utilisateur=s.id_etudiant WHERE 1=1';$params=[];if($q!==''){$sql.=' AND (s.titre LIKE :title OR u.nom LIKE :last OR u.prenom LIKE :first)';$params=['title'=>'%'.$q.'%','last'=>'%'.$q.'%','first'=>'%'.$q.'%'];}if(in_array($status,['brouillon','publie','suspendu'],true)){$sql.=' AND s.statut=:status';$params['status']=$status;}$sql.=' ORDER BY s.date_creation DESC,s.id_service DESC LIMIT :limit OFFSET :offset';$stmt=self::db()->prepare($sql);foreach($params as $key=>$value)$stmt->bindValue($key,$value);$stmt->bindValue('limit',max(1,min(100,$limit)),PDO::PARAM_INT);$stmt->bindValue('offset',max(0,$offset),PDO::PARAM_INT);$stmt->execute();return $stmt->fetchAll(PDO::FETCH_ASSOC);}

    public static function adminCount(string $q,string $status): int
    {$sql='SELECT COUNT(*) FROM service_etudiant s JOIN utilisateur u ON u.id_utilisateur=s.id_etudiant WHERE 1=1';$params=[];if($q!==''){$sql.=' AND (s.titre LIKE :title OR u.nom LIKE :last OR u.prenom LIKE :first)';$params=['title'=>'%'.$q.'%','last'=>'%'.$q.'%','first'=>'%'.$q.'%'];}if(in_array($status,['brouillon','publie','suspendu'],true)){$sql.=' AND s.statut=:status';$params['status']=$status;}$stmt=self::db()->prepare($sql);$stmt->execute($params);return (int)$stmt->fetchColumn();}

    public static function adminStatut(int $id,string $status): bool
    {if(!in_array($status,['publie','suspendu'],true))return false;$q=self::db()->prepare('UPDATE service_etudiant SET statut=:status WHERE id_service=:id');$q->execute(['status'=>$status,'id'=>$id]);return $q->rowCount()>0;}

    public static function commander(int $serviceId,int $clientId,string $idempotencyKey): int
    {
        if(!preg_match('/^[a-f0-9]{64}$/',$idempotencyKey))throw new \InvalidArgumentException('Clé de commande invalide.');$db=self::db();$db->beginTransaction();try{$existing=$db->prepare('SELECT ca.id_candidature FROM mission m JOIN candidature ca ON ca.id_mission=m.id_mission WHERE m.service_order_key=:key AND m.id_client=:client LIMIT 1');$existing->execute(['key'=>$idempotencyKey,'client'=>$clientId]);$existingId=$existing->fetchColumn();if($existingId){$db->commit();return (int)$existingId;}
            $q=$db->prepare("SELECT s.*,u.statut AS etudiant_statut FROM service_etudiant s JOIN utilisateur u ON u.id_utilisateur=s.id_etudiant WHERE s.id_service=:id AND s.statut='publie' FOR UPDATE");$q->execute(['id'=>$serviceId]);$service=$q->fetch(PDO::FETCH_ASSOC);if(!$service||(int)$service['id_etudiant']===$clientId||$service['etudiant_statut']!=='actif')throw new \RuntimeException('Service indisponible.');
            $mission=$db->prepare("INSERT INTO mission (titre,description,budget,delai_jours,statut,id_categorie,id_client,source_service_id,service_order_key) VALUES (:title,:description,:price,:days,'en_cours',:cat,:client,:service,:key)");$mission->execute(['title'=>mb_substr('Service : '.$service['titre'],0,120),'description'=>$service['description'],'price'=>$service['prix'],'days'=>$service['delai_jours'],'cat'=>$service['id_categorie'],'client'=>$clientId,'service'=>$serviceId,'key'=>$idempotencyKey]);$missionId=(int)$db->lastInsertId();
            $apply=$db->prepare("INSERT INTO candidature (message,prix_propose,statut,id_etudiant,id_mission) VALUES ('Commande directe du service publié',:price,'acceptee',:student,:mission)");$apply->execute(['price'=>$service['prix'],'student'=>$service['id_etudiant'],'mission'=>$missionId]);$candidatureId=(int)$db->lastInsertId();
            $days=max(1,min(365,(int)$service['delai_jours']));$db->prepare("INSERT INTO historique_candidature (id_candidature,ancien_statut,nouveau_statut,id_acteur,raison) VALUES (:id,NULL,'acceptee',:client,'Service sélectionné par le client; candidature acceptée à la commande.')")->execute(['id'=>$candidatureId,'client'=>$clientId]);$db->exec("INSERT INTO commande (id_candidature,date_limite) VALUES (".(int)$candidatureId.",DATE_ADD(CURRENT_TIMESTAMP,INTERVAL {$days} DAY))");
            Notification::creer((int)$service['id_etudiant'],'commande','Nouvelle commande de service','Un client a commandé le service « '.$service['titre'].' ». Le paiement est à confirmer.', $clientId,'mes-candidatures',$candidatureId);$admins=$db->query("SELECT id_utilisateur FROM utilisateur WHERE role='admin' AND statut='actif'")->fetchAll(PDO::FETCH_COLUMN);foreach($admins as $admin)Notification::creer((int)$admin,'commande','Nouvelle commande de service','Une commande a été créée pour le service « '.$service['titre'].' ».',$clientId,'admin-commandes',$candidatureId);$db->commit();return $candidatureId;
        }catch(PDOException $e){if($db->inTransaction())$db->rollBack();if($e->getCode()==='23000'){$existing=$db->prepare('SELECT ca.id_candidature FROM mission m JOIN candidature ca ON ca.id_mission=m.id_mission WHERE m.service_order_key=:key AND m.id_client=:client LIMIT 1');$existing->execute(['key'=>$idempotencyKey,'client'=>$clientId]);$existingId=$existing->fetchColumn();if($existingId)return (int)$existingId;}throw $e;}catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
