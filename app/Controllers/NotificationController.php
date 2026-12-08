<?php

namespace App\Controllers;

use App\Models\Notification;

class NotificationController extends Controller
{
    public function index(): void
    {
        $this->requireLogin('notifications');
        $user = currentUser();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            if (isset($_POST['tout_lire'])) {
                Notification::toutMarquerLu((int) $user['id']);
            } else {
                $id = filter_var($_POST['id_notification'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($id !== false) {
                    Notification::marquerLue((int) $id, (int) $user['id']);
                }
            }
            $this->redirect('notifications');
        }

        $page = max(1, (int) ($_GET['p'] ?? 1));
        $limit = 30;
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM notification WHERE id_destinataire = :user');
        $stmt->execute(['user' => $user['id']]);
        $total = (int) $stmt->fetchColumn();
        $notifications = Notification::inbox((int) $user['id'], $limit, ($page - 1) * $limit);
        $nonLues = Notification::nonLues((int) $user['id']);
        $this->renderFront('notifications', compact('notifications', 'page', 'limit', 'total', 'user', 'nonLues'));
    }

    public function count(): void
    {
        $this->requireLogin('notifications');
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        echo json_encode(['unread' => Notification::nonLues((int) $_SESSION['user_id'])], JSON_THROW_ON_ERROR);
    }
}
