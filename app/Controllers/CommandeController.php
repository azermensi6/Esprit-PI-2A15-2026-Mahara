<?php

namespace App\Controllers;

use App\Models\Commande;
use finfo;
use PDOException;

class CommandeController extends Controller
{
    private const MAX_FILE = 20971520;

    public function mesCommandes(): void
    {
        $this->requireFrontRole(['client'], 'mes-commandes');
        $orders = Commande::pourClient((int) $_SESSION['user_id']);
        $this->renderFront('mes-commandes', ['orders' => $orders, 'flash' => takeFlash()]);
    }

    public function messages(): void
    {
        $this->requireLogin('messages-commande');
        $orderId = max(0, (int) input($_GET, 'id'));
        $userId = (int) $_SESSION['user_id'];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $orderId = max(0, (int) input($_POST, 'id_commande'));
            $content = trim(input($_POST, 'contenu'));
            if (mb_strlen($content) < 1 || mb_strlen($content) > 4000 || !Commande::envoyerMessage($orderId, $userId, $content)) {
                setFlash('danger', 'Message invalide ou commande inaccessible.');
            } else {
                setFlash('success', 'Message envoyé.');
            }
            $this->redirect('messages-commande', ['id'=>$orderId]);
        }
        $messages = $orderId ? Commande::messages($orderId, $userId) : null;
        if ($messages === null) { http_response_code(404); exit('Conversation introuvable.'); }
        $order = $this->db->prepare('SELECT co.id_commande,m.titre FROM commande co JOIN candidature ca ON ca.id_candidature=co.id_candidature JOIN mission m ON m.id_mission=ca.id_mission WHERE co.id_commande=:id');
        $order->execute(['id'=>$orderId]);
        $this->renderFront('messages-commande', ['messages'=>$messages,'order'=>$order->fetch(\PDO::FETCH_ASSOC),'flash'=>takeFlash()]);
    }

    public function livrer(): void
    {
        $this->requireFrontRole(['etudiant'], 'mes-candidatures');
        $this->verifierCsrf();
        $student = currentUser();
        $orderId = filter_var($_POST['id_commande'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $description = input($_POST, 'description');
        if ($orderId === false || mb_strlen($description) < 5 || mb_strlen($description) > 1000) {
            setFlash('danger', 'Choisis une commande et décris le livrable (5 à 1000 caractères).');
            $this->redirect('mes-candidatures');
        }
        $file = $_FILES['livrable'] ?? null;
        if (!is_array($file) || !isset($file['error'], $file['size'], $file['tmp_name'])
            || !is_int($file['error']) || !is_int($file['size']) || !is_string($file['tmp_name'])
            || $file['error'] !== UPLOAD_ERR_OK || $file['size'] < 1 || $file['size'] > self::MAX_FILE
            || !is_uploaded_file($file['tmp_name'])) {
            setFlash('danger', 'Le fichier est invalide ou dépasse 20 Mo.');
            $this->redirect('mes-candidatures');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $extensions = ['application/pdf'=>'pdf','application/zip'=>'zip','application/x-zip-compressed'=>'zip','text/plain'=>'txt','image/jpeg'=>'jpg','image/png'=>'png'];
        if (!isset($extensions[$mime])) {
            setFlash('danger', 'Formats acceptés : PDF, ZIP, TXT, JPG ou PNG.');
            $this->redirect('mes-candidatures');
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        $directory = dirname(__DIR__, 2) . '/uploads/deliverables';
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            setFlash('danger', 'Le stockage protégé des livrables est indisponible.');
            $this->redirect('mes-candidatures');
        }
        $path = $directory . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $path)) {
            setFlash('danger', 'Le livrable n’a pas pu être enregistré.');
            $this->redirect('mes-candidatures');
        }
        try {
            if (!Commande::soumettreLivrable((int) $orderId, (int) $student['id'], $filename, $description)) {
                @unlink($path);
                setFlash('danger', 'Cette commande ne peut pas recevoir de livrable avec son statut actuel.');
            } else {
                setFlash('success', 'Le livrable est transmis au client pour validation.');
            }
        } catch (PDOException $e) {
            @unlink($path);
            setFlash('danger', $e->getCode() === '23000' ? 'Ce livrable est déjà enregistré.' : 'Une erreur est survenue lors de la transmission.');
        }
        $this->redirect('mes-candidatures');
    }

    public function valider(): void
    {
        $this->requireFrontRole(['client'], 'candidatures-recues');
        $this->verifierCsrf();
        $id = filter_var($_POST['id_commande'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || !Commande::confirmerLivraison((int) $id, (int) $_SESSION['user_id'])) {
            setFlash('danger', 'Cette livraison ne peut pas être validée.');
        } else {
            setFlash('success', 'Livraison validée. Cette action ne libère pas de fonds : aucun prestataire compatible n’est configuré.');
        }
        $this->redirect('mes-commandes');
    }

    public function noter(): void
    {
        $this->requireFrontRole(['client'], 'candidatures-recues');
        $this->verifierCsrf();
        $id = filter_var($_POST['id_commande'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $note = filter_var($_POST['note'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>5]]);
        $commentaire = trim(input($_POST, 'commentaire'));
        if ($id === false || $note === false || mb_strlen($commentaire)>1000) { setFlash('danger','Note ou commentaire invalide.'); $this->redirect('candidatures-recues'); }
        $stmt=$this->db->prepare("INSERT INTO evaluation (id_commande,id_client,id_etudiant,note,commentaire) SELECT co.id_commande,m.id_client,c.id_etudiant,:note,:commentaire FROM commande co JOIN candidature c ON c.id_candidature=co.id_candidature JOIN mission m ON m.id_mission=c.id_mission WHERE co.id_commande=:id AND co.statut='livraison_validee' AND m.id_client=:client");
        try { $stmt->execute(['note'=>$note,'commentaire'=>$commentaire !== '' ? $commentaire : null,'id'=>$id,'client'=>(int)$_SESSION['user_id']]); setFlash($stmt->rowCount() ? 'success':'danger',$stmt->rowCount() ? 'Évaluation enregistrée.':'Cette commande ne peut pas être évaluée ou l’a déjà été.'); }
        catch (PDOException $e) { setFlash('danger',$e->getCode()==='23000'?'Une évaluation existe déjà pour cette commande.':'Impossible d’enregistrer cette évaluation.'); }
        $this->redirect('mes-commandes');
    }

    public function document(): void
    {
        $this->requireLogin('mes-candidatures');
        $user = currentUser();
        $id = filter_input(INPUT_GET, 'id_livrable', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $file = $id ? Commande::fichierAccessible((int) $id, (int) $user['id'], $user['role'] === 'admin') : null;
        if (!$file) { http_response_code(404); exit('Livrable introuvable.'); }
        $root = realpath(dirname(__DIR__, 2) . '/uploads/deliverables');
        $path = realpath(dirname(__DIR__, 2) . '/uploads/deliverables/' . $file['nom_fichier']);
        if (!$root || !$path || !str_starts_with($path, $root . DIRECTORY_SEPARATOR)) { http_response_code(404); exit('Livrable introuvable.'); }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!in_array($mime, ['application/pdf','application/zip','application/x-zip-compressed','text/plain','image/jpeg','image/png'], true)) { http_response_code(404); exit('Livrable invalide.'); }
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="livrable-' . (int) $id . '.' . $extension . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
    }
}
