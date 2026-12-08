<?php
namespace App\Controllers;

use App\Models\Notification;
use App\Services\SecurityImageStorage;
use PDO;
use Throwable;

class SecurityController extends Controller
{
    private const MAX_IMAGE = 5242880;

    public function enregistrerPhoto(): void
    {
        $this->requireFrontRole(['client'], 'payer');
        $this->verifierCsrf();
        $id = filter_var($_POST['event_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $file = $_FILES['security_image'] ?? null;
        if (!$id || ($_POST['consent'] ?? '') !== '1' || !is_array($file)
            || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])
            || !is_int($file['size'] ?? null) || $file['size'] < 1 || $file['size'] > self::MAX_IMAGE) {
            http_response_code(400);
            exit('Image invalide ou consentement explicite absent.');
        }

        $actualSize = filesize($file['tmp_name']);
        if ($actualSize === false || $actualSize < 1 || $actualSize > self::MAX_IMAGE || $actualSize !== $file['size']) {
            http_response_code(400);
            exit('Image invalide.');
        }
        $bytes = file_get_contents($file['tmp_name']);
        if ($bytes === false || strlen($bytes) !== $actualSize) {
            http_response_code(400);
            exit('Image invalide.');
        }

        $storage = null;
        try {
            $storage = new SecurityImageStorage();
            $this->db->beginTransaction();
            $eventQuery = $this->db->prepare(
                "SELECT s.id_evenement, s.id_utilisateur, s.id_otp
                 FROM evenement_securite s
                 JOIN verification_otp_paiement o ON o.id_otp=s.id_otp
                 JOIN candidature c ON c.id_candidature=o.id_candidature
                 JOIN mission m ON m.id_mission=c.id_mission AND m.id_client=:client
                 JOIN utilisateur account ON account.id_utilisateur=s.id_utilisateur
                    AND account.role='client' AND account.statut='actif' AND account.email_verifie=1
                 WHERE s.id_evenement=:event AND s.id_utilisateur=:user
                   AND o.id_utilisateur=:otp_user AND o.id_candidature IS NOT NULL
                   AND o.echecs_consecutifs>=2 AND o.bloque_jusqua IS NOT NULL
                   AND s.categorie='otp_lock' AND s.echecs_otp>=2
                   AND s.consentement_image=0 AND s.image_path IS NULL
                   AND s.date_retention_fin>CURRENT_TIMESTAMP
                 FOR UPDATE"
            );
            $userId = (int) $_SESSION['user_id'];
            $eventQuery->execute(['client' => $userId, 'event' => $id, 'user' => $userId, 'otp_user' => $userId]);
            if (!$eventQuery->fetch(PDO::FETCH_ASSOC)) {
                $this->db->rollBack();
                http_response_code(404);
                exit('Alerte OTP indisponible ou non autorisée.');
            }

            $name = $storage->saveJpeg($file['tmp_name'], $bytes);
            $storedPath = $name;
            $save = $this->db->prepare(
                "UPDATE evenement_securite SET image_path=:path, consentement_image=1,
                    date_image_recue=CURRENT_TIMESTAMP, statut_traitement='nouveau'
                 WHERE id_evenement=:event AND id_utilisateur=:user
                   AND consentement_image=0 AND image_path IS NULL"
            );
            $save->execute(['path' => $name, 'event' => $id, 'user' => $userId]);
            if ($save->rowCount() !== 1) throw new \RuntimeException('L’alerte a déjà reçu une image.');

            $admins = $this->db->query("SELECT id_utilisateur FROM utilisateur WHERE role='admin' AND statut='actif'")->fetchAll(PDO::FETCH_COLUMN);
            if (!$admins) throw new \RuntimeException('Aucun administrateur actif ne peut recevoir l’alerte.');
            foreach ($admins as $adminId) {
                Notification::creer(
                    (int) $adminId,
                    'securite',
                    'Image de sécurité reçue',
                    'Une image consentie est disponible pour l’événement #' . (int) $id . '.',
                    null,
                    'admin-securite-detail',
                    (int) $id
                );
            }
            $this->db->commit();
            http_response_code(204);
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if (isset($storedPath) && $storage instanceof SecurityImageStorage) $storage->delete($storedPath);
            if ($error instanceof \InvalidArgumentException) {
                http_response_code(415);
                exit('Seule une image JPEG valide issue de la capture est acceptée.');
            }
            http_response_code(503);
            exit('Réception sécurisée indisponible. Aucun signalement n’a été enregistré.');
        }
    }

    public function liste(): void
    {
        $this->requireAdmin();
        $events = $this->db->query(
            "SELECT s.*, u.nom, u.prenom, u.email, o.id_candidature,
                    CONCAT(a.prenom, ' ', a.nom) AS administrateur_traitement
             FROM evenement_securite s
             JOIN utilisateur u ON u.id_utilisateur=s.id_utilisateur
             LEFT JOIN verification_otp_paiement o ON o.id_otp=s.id_otp
             LEFT JOIN utilisateur a ON a.id_utilisateur=s.id_admin_traitement
             ORDER BY COALESCE(s.date_image_recue,s.date_creation) DESC LIMIT 200"
        )->fetchAll();
        $this->page = 'admin-securite';
        $this->title = 'Signalements de sécurité | Mahara Admin';
        $this->render('securite', compact('events'));
    }

    public function detail(): void
    {
        $this->requireAdmin();
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $q = $this->db->prepare(
            "SELECT s.*, u.nom, u.prenom, u.email, o.id_candidature,
                    CONCAT(a.prenom, ' ', a.nom) AS administrateur_traitement
             FROM evenement_securite s
             JOIN utilisateur u ON u.id_utilisateur=s.id_utilisateur
             LEFT JOIN verification_otp_paiement o ON o.id_otp=s.id_otp
             LEFT JOIN utilisateur a ON a.id_utilisateur=s.id_admin_traitement
             WHERE s.id_evenement=:id"
        );
        $q->execute(['id' => $id]);
        $event = $q->fetch();
        if (!$event) { http_response_code(404); exit('Signalement introuvable.'); }
        $this->page = 'admin-securite';
        $this->title = 'Détail du signalement | Mahara Admin';
        $this->render('securite-detail', compact('event'));
    }

    public function image(): void
    {
        $this->requireAdmin();
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $q = $this->db->prepare('SELECT image_path FROM evenement_securite WHERE id_evenement=:id AND consentement_image=1');
        $q->execute(['id' => $id]);
        $name = $q->fetchColumn();
        $path = $name ? (new SecurityImageStorage())->resolve((string) $name) : null;
        if (!$path) { http_response_code(404); exit('Image introuvable.'); }
        header('Content-Type: image/jpeg');
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="security-event-' . (int) $id . '.jpg"');
        header('Cache-Control: private, no-store, max-age=0');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
    }

    public function traiter(): void
    {
        $this->requireAdmin();
        $this->verifierCsrf();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) { http_response_code(400); exit('Signalement invalide.'); }
        $q = $this->db->prepare(
            "UPDATE evenement_securite SET statut_traitement='traite', id_admin_traitement=:admin,
                    date_traitement=CURRENT_TIMESTAMP
             WHERE id_evenement=:id AND image_path IS NOT NULL AND consentement_image=1
               AND statut_traitement='nouveau'"
        );
        $q->execute(['admin' => (int) $_SESSION['user_id'], 'id' => $id]);
        $this->redirect('admin-securite-detail', ['id' => $id]);
    }

    public function supprimerImage(): void
    {
        $this->requireAdmin();
        $this->verifierCsrf();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) { http_response_code(400); exit('Signalement invalide.'); }
        $this->db->beginTransaction();
        try {
            $q = $this->db->prepare('SELECT image_path FROM evenement_securite WHERE id_evenement=:id AND consentement_image=1 FOR UPDATE');
            $q->execute(['id' => $id]);
            $name = $q->fetchColumn();
            if (!$name || !(new SecurityImageStorage())->delete((string) $name)) {
                $this->db->rollBack();
                http_response_code(404);
                exit('Image introuvable ou déjà supprimée.');
            }
            $this->db->prepare('UPDATE evenement_securite SET image_path=NULL WHERE id_evenement=:id')->execute(['id' => $id]);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            http_response_code(503);
            exit('Suppression sécurisée impossible.');
        }
        $this->redirect('admin-securite-detail', ['id' => $id]);
    }
}
