<?php
namespace App\Controllers;

use App\Models\EmailVerification;

class EmailVerificationController extends Controller
{
    public function demander(): void
    {
        $this->requireLogin('profil');$this->verifierCsrf();$status=EmailVerification::demander((int)$_SESSION['user_id']);
        $messages=['sent'=>['success','Un lien de vérification vient d’être envoyé.'],'verified'=>['info','Cette adresse est déjà vérifiée.'],'rate'=>['danger','Limite de demandes atteinte. Réessayez plus tard.'],'config'=>['danger','Le courriel n’est pas configuré. Aucun lien n’a été généré.'],'mail'=>['danger','Le serveur SMTP n’a pas accepté le message.'],'account'=>['danger','Compte introuvable.']];[$type,$message]=$messages[$status]??['danger','Échec de vérification.'];setFlash($type,$message);$this->redirect('profil');
    }

    public function confirmer(): void
    {
        $ok=EmailVerification::confirmer((string)($_GET['token']??''));setFlash($ok?'success':'danger',$ok?'Adresse courriel vérifiée.':'Lien invalide, expiré ou déjà utilisé.');$this->redirect('connexion');
    }
}
