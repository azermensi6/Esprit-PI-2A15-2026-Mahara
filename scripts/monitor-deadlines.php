<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/Model.php';
require_once __DIR__ . '/../app/Models/Notification.php';

use App\Models\Notification;

$db = Database::getConnexion();
$reminders = 0;
$complaints = 0;

// The query deliberately ignores test-mode operations: they are not confirmed payments.
$base = "SELECT c.id_commande, c.id_candidature, c.date_limite,
                ca.id_etudiant, m.id_client, m.titre
         FROM commande c
         JOIN candidature ca ON ca.id_candidature = c.id_candidature
         JOIN mission m ON m.id_mission = ca.id_mission
         JOIN paiement p ON p.id_candidature = ca.id_candidature
         WHERE p.mode_test = 0 AND p.statut IN ('bloque','libere')
           AND c.date_livraison IS NULL";

$dueForReminder = $db->query($base . " AND c.statut IN ('paiement_confirme','fonds_reserves','livraison_attente')
    AND c.rappel_echeance_envoye = 0 AND c.date_limite > CURRENT_TIMESTAMP
    AND c.date_limite <= DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 1 DAY)")->fetchAll(PDO::FETCH_ASSOC);

foreach ($dueForReminder as $order) {
    $db->beginTransaction();
    try {
        $lock = $db->prepare('SELECT rappel_echeance_envoye FROM commande WHERE id_commande = :id FOR UPDATE');
        $lock->execute(['id' => $order['id_commande']]);
        $reminderAlreadySent = $lock->fetchColumn();
        if ($reminderAlreadySent === false || (int) $reminderAlreadySent !== 0) {
            $db->commit();
            continue;
        }
        $message = 'La mission « ' . $order['titre'] . ' » approche de son échéance (' . $order['date_limite'] . ').';
        Notification::creer((int) $order['id_client'], 'echeance', 'Rappel avant échéance', $message, null, 'mes-missions', (int) $order['id_commande']);
        Notification::creer((int) $order['id_etudiant'], 'echeance', 'Rappel avant échéance', $message, null, 'mes-candidatures', (int) $order['id_candidature']);
        $db->prepare('UPDATE commande SET rappel_echeance_envoye = 1 WHERE id_commande = :id')->execute(['id' => $order['id_commande']]);
        $db->commit();
        $reminders++;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

$overdue = $db->query($base . " AND c.statut IN ('paiement_confirme','fonds_reserves','livraison_attente','validation_client')
    AND c.date_limite < CURRENT_TIMESTAMP")->fetchAll(PDO::FETCH_ASSOC);

foreach ($overdue as $order) {
    $db->beginTransaction();
    try {
        $lock = $db->prepare('SELECT id_commande, date_livraison FROM commande WHERE id_commande = :id FOR UPDATE');
        $lock->execute(['id' => $order['id_commande']]);
        $lockedOrder = $lock->fetch(PDO::FETCH_ASSOC);
        if (!$lockedOrder || $lockedOrder['date_livraison'] !== null) {
            $db->commit();
            continue;
        }
        $existing = $db->prepare('SELECT id_reclamation FROM reclamation_automatique WHERE id_commande = :id');
        $existing->execute(['id' => $order['id_commande']]);
        if ($existing->fetchColumn()) {
            $db->commit();
            continue;
        }

        $sujet = 'Retard automatique — commande #' . (int) $order['id_commande'];
        $description = 'La date limite (' . $order['date_limite'] . ') de la mission « ' . $order['titre'] . ' » est dépassée sans livraison enregistrée.';
        $insert = $db->prepare("INSERT INTO reclamation (sujet, description, type_probleme, id_utilisateur)
            VALUES (:sujet, :description, 'mission', :client)");
        $insert->execute(['sujet' => $sujet, 'description' => $description, 'client' => $order['id_client']]);
        $idReclamation = (int) $db->lastInsertId();
        $db->prepare('INSERT INTO reclamation_automatique (id_commande, id_reclamation) VALUES (:commande, :reclamation)')
            ->execute(['commande' => $order['id_commande'], 'reclamation' => $idReclamation]);
        // Litige suspends any future release until an administrator resolves the complaint.
        $db->prepare("UPDATE commande SET statut = 'litige' WHERE id_commande = :id")->execute(['id' => $order['id_commande']]);

        $message = 'Une réclamation automatique a été créée pour le retard de la mission « ' . $order['titre'] . ' ».';
        Notification::creer((int) $order['id_client'], 'retard', 'Retard de livraison signalé', $message, null, 'mes-reclamations', $idReclamation);
        Notification::creer((int) $order['id_etudiant'], 'retard', 'Retard de livraison signalé', $message, null, 'mes-reclamations', $idReclamation);
        $admins = $db->query("SELECT id_utilisateur FROM utilisateur WHERE role = 'admin' AND statut = 'actif'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $adminId) {
            Notification::creer((int) $adminId, 'retard', 'Réclamation automatique créée', $message, null, 'admin-reclamation-form', $idReclamation);
        }
        $db->commit();
        $complaints++;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

echo json_encode(['reminders' => $reminders, 'complaints' => $complaints], JSON_THROW_ON_ERROR) . PHP_EOL;
