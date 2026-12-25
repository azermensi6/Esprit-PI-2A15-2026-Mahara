<?php

namespace App\Controllers;

use App\Models\Notification;
use App\Models\TachesAuto;

/**
 * Notifications en temps réel : la cloche de la navbar interroge notifications-live toutes les 15 secondes.
 *   index.php?page=notifications-live   (GET, JSON)  : nombre de non lues + 15 dernières
 *   index.php?page=notifications-lues   (POST, JSON) : marquer une notification (id) ou toutes comme lues
 *   index.php?page=mes-notifications    (page)       : historique complet
 */
class NotificationController extends Controller
{
    private function json(array $data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function live(): void
    {
        $user = currentUser();
        if ($user === null) {
            $this->json(['connecte' => false], 401);
        }
        TachesAuto::lancerSiNecessaire();                      // réclamations automatiques (au plus toutes les 10 min)
        $this->json([
            'connecte'      => true,
            'nonLues'       => Notification::nonLues($user['id']),
            'notifications' => array_map(fn(array $n): array => [
                'id'      => (int) $n['id_notification'],
                'type'    => $n['type'],
                'message' => $n['message'],
                'lien'    => $n['lien'],
                'lu'      => (bool) $n['lu'],
                'date'    => dateFr($n['date_creation'], true),
            ], Notification::dernieres($user['id'])),
        ]);
    }

    public function marquerLues(): void
    {
        $user = currentUser();
        if ($user === null || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false], 401);
        }
        if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $this->json(['ok' => false, 'erreur' => 'Jeton de sécurité invalide'], 403);
        }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        Notification::marquerLues($user['id'], $id === false ? null : $id);
        $this->json(['ok' => true, 'nonLues' => Notification::nonLues($user['id'])]);
    }

    public function liste(): void
    {
        $this->requireLogin('mes-notifications');
        $user = currentUser();
        $notifications = Notification::dernieres($user['id'], 100);
        Notification::marquerLues($user['id']);
        $this->renderFront('mes-notifications', ['user' => $user, 'notifications' => $notifications]);
    }
}
