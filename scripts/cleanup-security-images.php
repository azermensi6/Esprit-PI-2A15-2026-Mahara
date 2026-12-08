<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/app/Services/SecurityImageStorage.php';

$db = Database::getConnexion();
$storage = new App\Services\SecurityImageStorage();
$expired = $db->query(
    'SELECT id_evenement,image_path FROM evenement_securite
     WHERE date_retention_fin<=CURRENT_TIMESTAMP AND image_path IS NOT NULL'
)->fetchAll(PDO::FETCH_ASSOC);
$removed = 0;
foreach ($expired as $row) {
    $path = $storage->resolve((string) $row['image_path']);
    $deleted = $path === null || $storage->delete((string) $row['image_path']);
    if ($deleted) {
        if ($path !== null) $removed++;
        // Keep consent and event history; only clear the expired image reference.
        $db->prepare(
            'UPDATE evenement_securite SET image_path=NULL
             WHERE id_evenement=:id AND date_retention_fin<=CURRENT_TIMESTAMP'
        )->execute(['id' => $row['id_evenement']]);
    }
}

$db->exec("DELETE FROM notification WHERE page_cible='admin-securite-detail'
    AND id_cible IN (SELECT id_evenement FROM evenement_securite
                     WHERE date_retention_fin<DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 60 DAY))");
$db->prepare('DELETE FROM verification_otp_paiement WHERE date_creation<DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 90 DAY)')->execute();
$db->prepare('DELETE FROM evenement_securite WHERE date_retention_fin<DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 60 DAY)')->execute();
$db->prepare('DELETE FROM verification_email WHERE date_creation<DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 90 DAY)')->execute();
echo json_encode(['expired_images' => $removed, 'old_audit_events' => 'purged per existing retention policy'], JSON_THROW_ON_ERROR) . PHP_EOL;
