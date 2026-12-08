<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/app/Models/Model.php';
require_once dirname(__DIR__) . '/app/Models/Paiement.php';
require_once dirname(__DIR__) . '/app/Models/Facture.php';
require_once dirname(__DIR__) . '/app/Models/Remboursement.php';
require_once dirname(__DIR__) . '/app/Models/Candidature.php';
require_once dirname(__DIR__) . '/app/Models/EscrowTest.php';
require_once dirname(__DIR__) . '/app/Models/Commande.php';
require_once dirname(__DIR__) . '/app/Services/InvoicePdf.php';
if (is_file(dirname(__DIR__) . '/vendor/autoload.php')) require_once dirname(__DIR__) . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $relative = str_replace(['App\\', '\\'], ['', '/'], $class);
    $file = dirname(__DIR__) . '/app/' . $relative . '.php';
    if (is_file($file)) require_once $file;
});

use App\Models\Candidature;
use App\Models\Commande;
use App\Models\EscrowTest;
use App\Models\Facture;
use App\Models\Paiement;
use App\Models\PaymentOtp;
use App\Models\Remboursement;
use App\Services\InvoicePdf;

$db = Database::getConnexion();
$results = [];
$failed = 0;

$check = static function (string $name, bool $ok, string $detail = '') use (&$results, &$failed): void {
    $results[] = ['test' => $name, 'result' => $ok ? 'PASS' : 'FAIL', 'detail' => $detail];
    if (!$ok) $failed++;
};

$routes = require dirname(__DIR__) . '/app/routes.php';
$routeErrors = [];
foreach ($routes as $page => $target) {
    [$controller, $method] = array_pad(explode('@', $target, 2), 2, 'index');
    $class = 'App\\Controllers\\' . $controller;
    if (!class_exists($class) || !method_exists($class, $method)) $routeErrors[] = $page . ' -> ' . $target;
}
$check('Résolution de toutes les routes MVC', $routeErrors === [], count($routes) . ' route(s)' . ($routeErrors ? ' invalides : ' . implode(', ', $routeErrors) : ''));

$count = static function (string $sql) use ($db): int {
    return (int) $db->query($sql)->fetchColumn();
};

// Detect dangling links without changing any application rows.
$orphans = [
    'paiements sans candidature' => $count('SELECT COUNT(*) FROM paiement p LEFT JOIN candidature c ON c.id_candidature=p.id_candidature WHERE c.id_candidature IS NULL'),
    'commandes sans candidature' => $count('SELECT COUNT(*) FROM commande co LEFT JOIN candidature c ON c.id_candidature=co.id_candidature WHERE c.id_candidature IS NULL'),
    'remboursements sans paiement' => $count('SELECT COUNT(*) FROM remboursement r LEFT JOIN paiement p ON p.id_paiement=r.id_paiement WHERE p.id_paiement IS NULL'),
    'factures sans paiement' => $count('SELECT COUNT(*) FROM facture f LEFT JOIN paiement p ON p.id_paiement=f.id_paiement WHERE p.id_paiement IS NULL'),
    'journaux escrow sans paiement de test' => $count('SELECT COUNT(*) FROM escrow_test e LEFT JOIN paiement p ON p.id_paiement=e.id_paiement WHERE p.id_paiement IS NULL OR p.mode_test<>1'),
    'historique escrow sans parent' => $count('SELECT COUNT(*) FROM historique_escrow_test h LEFT JOIN escrow_test e ON e.id_escrow=h.id_escrow WHERE e.id_escrow IS NULL'),
];
foreach ($orphans as $label => $value) $check('Intégrité référentielle : ' . $label, $value === 0, (string) $value);

$duplicateRefs = $count("SELECT COUNT(*) FROM (SELECT reference_transaction FROM paiement WHERE reference_transaction IS NOT NULL GROUP BY reference_transaction HAVING COUNT(*)>1) d");
$duplicateProviders = $count("SELECT COUNT(*) FROM (SELECT id_prestataire FROM paiement WHERE id_prestataire IS NOT NULL GROUP BY id_prestataire HAVING COUNT(*)>1) d");
$duplicateRefunds = $count('SELECT COUNT(*) FROM (SELECT id_paiement FROM remboursement GROUP BY id_paiement HAVING COUNT(*)>1) d');
$duplicateLateClaims = $count('SELECT COUNT(*) FROM (SELECT id_commande FROM reclamation_automatique GROUP BY id_commande HAVING COUNT(*)>1) d');
$check('Références de transaction uniques', $duplicateRefs === 0, (string) $duplicateRefs);
$check('Identifiants fournisseur uniques', $duplicateProviders === 0, (string) $duplicateProviders);
$check('Un remboursement maximum par paiement', $duplicateRefunds === 0, (string) $duplicateRefunds);
$check('Une réclamation automatique maximum par commande', $duplicateLateClaims === 0, (string) $duplicateLateClaims);

$requiredUniqueIndexes = [
    'paiement' => ['uq_paiement_reference', 'uq_paiement_provider_id', 'uq_paiement_idempotency'],
    'remboursement' => ['uq_remboursement_paiement'],
    'reclamation_automatique' => ['uq_retard_commande'],
];
$missingIndexes = [];
foreach ($requiredUniqueIndexes as $table => $indexes) {
    foreach ($indexes as $index) {
        $stmt = $db->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:table AND INDEX_NAME=:index AND NON_UNIQUE=0');
        $stmt->execute(['table' => $table, 'index' => $index]);
        if ((int) $stmt->fetchColumn() === 0) $missingIndexes[] = $table . '.' . $index;
    }
}
$check('Contraintes SQL d’idempotence et d’unicité présentes', $missingIndexes === [], $missingIndexes ? implode(', ', $missingIndexes) : 'OK');

$paidTestInvoices = $count("SELECT COUNT(*) FROM facture f JOIN paiement p ON p.id_paiement=f.id_paiement WHERE p.mode_test=1 OR p.id_prestataire IS NULL OR p.date_confirmation_fournisseur IS NULL");
$check('Aucune facture payée pour une intention non confirmée', $paidTestInvoices === 0, (string) $paidTestInvoices);

$quote = Paiement::calculerPrix('30.00');
$validQuote = is_array($quote)
    && number_format((float) $quote['prix_etudiant'] + (float) $quote['montant_commission'], 2, '.', '') === number_format((float) $quote['montant_final'], 2, '.', '')
    && (float) $quote['taux_commission'] >= 0
    && (float) $quote['taux_commission'] <= 100;
$check('Calcul du prix avec commission et taux valide', $validQuote, $validQuote ? json_encode($quote, JSON_UNESCAPED_UNICODE) : 'devis invalide');
$check('Rejet des prix négatifs', Paiement::calculerPrix('-1.00') === null);
$check('Rejet des prix avec précision excessive', Paiement::calculerPrix('1.001') === null);

$testInvoices = $count('SELECT COUNT(*) FROM facture f JOIN paiement p ON p.id_paiement=f.id_paiement WHERE p.mode_test=1');
$check('Aucun snapshot de facture pour paiement test', $testInvoices === 0, (string) $testInvoices);
$testPaymentId=$db->query('SELECT id_paiement FROM paiement WHERE mode_test=1 ORDER BY id_paiement LIMIT 1')->fetchColumn();
if($testPaymentId!==false){
    $check('Snapshot facture refusé pour paiement test', Facture::snapshot((int)$testPaymentId)===false);
    $owner=$db->prepare('SELECT m.id_client FROM paiement p JOIN candidature c ON c.id_candidature=p.id_candidature JOIN mission m ON m.id_mission=c.id_mission WHERE p.id_paiement=:id');$owner->execute(['id'=>$testPaymentId]);$ownerId=(int)$owner->fetchColumn();
    $otherUser=(int)$db->query('SELECT id_utilisateur FROM utilisateur WHERE id_utilisateur<>'.$ownerId.' ORDER BY id_utilisateur LIMIT 1')->fetchColumn();
    if($otherUser>0)$check('Accès client non propriétaire refusé',Facture::pourClient($otherUser,(int)$testPaymentId)===null);
}
$rejectedTestPdf=false;
try{InvoicePdf::render(['mode_test'=>1,'id_prestataire'=>null,'date_confirmation_fournisseur'=>null,'paiement_statut'=>'bloque']);}
catch(\InvalidArgumentException $e){$rejectedTestPdf=true;}
$check('Le générateur facture refuse les données de test', $rejectedTestPdf);
if(class_exists('Dompdf\\Dompdf')){
    $options=new \Dompdf\Options();$options->set('isRemoteEnabled',false);$options->set('isPhpEnabled',false);$options->set('isJavascriptEnabled',false);
    $dompdf=new \Dompdf\Dompdf($options);$dompdf->loadHtml('<html><body>Mahara PDF renderer check — not an invoice.</body></html>','UTF-8');$dompdf->render();$pdfSmoke=$dompdf->output();
    $check('Dompdf génère un PDF de contrôle non-facture', str_starts_with($pdfSmoke,'%PDF-')&&strlen($pdfSmoke)>500, (string)strlen($pdfSmoke).' octets en mémoire');
}else{$check('Dompdf installé',false,'vendor/autoload.php ou classe Dompdf absente');}
$testEscrow = $count("SELECT COUNT(*) FROM commande co JOIN paiement p ON p.id_candidature=co.id_candidature WHERE p.mode_test=1 AND co.statut IN ('fonds_reserves','fonds_liberes')");
$check('Aucun fonds test présenté comme réservé ou libéré', $testEscrow === 0, (string) $testEscrow);
$falseCompletedRefunds = $count("SELECT COUNT(*) FROM remboursement r JOIN paiement p ON p.id_paiement=r.id_paiement WHERE r.statut='rembourse' AND (p.mode_test=1 OR p.id_prestataire IS NULL OR p.date_confirmation_fournisseur IS NULL)");
$check('Aucun remboursement indiqué terminé sans confirmation réelle', $falseCompletedRefunds === 0, (string) $falseCompletedRefunds);
$hashCheck=$db->query('SELECT COUNT(*) FROM verification_otp_paiement WHERE code_hash NOT LIKE '.$db->quote('$2y$%').' AND code_hash NOT LIKE '.$db->quote('$argon2%'));
$badOtpHashes=(int)$hashCheck->fetchColumn();
$check('Codes OTP stockés sous forme de hash adaptatif', $badOtpHashes === 0, (string)$badOtpHashes);
$unverifiedUser=$db->query("SELECT id_utilisateur FROM utilisateur WHERE role='client' AND statut='actif' AND email_verifie=0 ORDER BY id_utilisateur LIMIT 1")->fetchColumn();
$anyCandidature=$db->query('SELECT id_candidature FROM candidature ORDER BY id_candidature LIMIT 1')->fetchColumn();
if($unverifiedUser!==false&&$anyCandidature!==false){
    $beforeOtpCount=$count('SELECT COUNT(*) FROM verification_otp_paiement');
    $otpAttempt=PaymentOtp::issue((int)$unverifiedUser,(int)$anyCandidature,'carte',Paiement::calculerPrix('10.00')??[]);
    $check('OTP bloqué sans vérification email et sans envoi',($otpAttempt['reason']??'')==='unverified'&&$count('SELECT COUNT(*) FROM verification_otp_paiement')===$beforeOtpCount);
    $missingOtp=PaymentOtp::verify(PHP_INT_MAX,(int)$unverifiedUser,(int)$anyCandidature,'000000');
    $check('Code OTP inconnu refusé',!$missingOtp['ok']&&$missingOtp['reason']==='expired');
}
$check('Suppression des paiements désactivée', !method_exists(Paiement::class, 'delete')
    && !str_contains((string) file_get_contents(dirname(__DIR__) . '/app/Controllers/AdminPaiementsController.php'), 'Paiement::delete')
    && !str_contains((string) file_get_contents(dirname(__DIR__) . '/app/Views/back/pages/paiements.php'), 'Supprimer ce paiement'));

// Exercise the test escrow transitions inside a transaction that is always rolled back.
$testCase = $db->query("SELECT c.id_candidature,e.id_escrow,e.statut FROM escrow_test e JOIN paiement p ON p.id_paiement=e.id_paiement JOIN candidature c ON c.id_candidature=p.id_candidature WHERE p.mode_test=1 AND e.statut='paiement_test' ORDER BY e.id_escrow LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if ($testCase) {
    $initialHistory = $count('SELECT COUNT(*) FROM historique_escrow_test WHERE id_escrow=' . (int)$testCase['id_escrow']);
    $transitionResult = false;
    $db->beginTransaction();
    try {
        $a=EscrowTest::transitionner((int)$testCase['id_candidature'],'livraison_soumise',null,'Verification automatisée; transaction annulée.');
        $b=EscrowTest::transitionner((int)$testCase['id_candidature'],'validation_client',null,'Verification automatisée; transaction annulée.');
        $c=EscrowTest::transitionner((int)$testCase['id_candidature'],'liberation_simulee',null,'Verification automatisée; aucun transfert; transaction annulée.');
        $state=$db->prepare('SELECT statut FROM escrow_test WHERE id_escrow=:id');$state->execute(['id'=>$testCase['id_escrow']]);
        $events=$db->prepare('SELECT COUNT(*) FROM historique_escrow_test WHERE id_escrow=:id');$events->execute(['id'=>$testCase['id_escrow']]);
        $transitionResult=$a&&$b&&$c&&$state->fetchColumn()==='liberation_simulee'&&(int)$events->fetchColumn()===$initialHistory+3;
    } finally {
        if($db->inTransaction())$db->rollBack();
    }
    $check('Transitions escrow de test + historique append-only (rollback)', $transitionResult, '3 transitions exercées; transaction annulée');
    $state=$db->prepare('SELECT statut FROM escrow_test WHERE id_escrow=:id');$state->execute(['id'=>$testCase['id_escrow']]);
    $events=$db->prepare('SELECT COUNT(*) FROM historique_escrow_test WHERE id_escrow=:id');$events->execute(['id'=>$testCase['id_escrow']]);
    $check('Rollback escrow sans modification persistante', $state->fetchColumn()===$testCase['statut']&&(int)$events->fetchColumn()===$initialHistory);
} else {
    $check('Transitions escrow de test + historique append-only (rollback)', true, 'ignoré : aucune intention test en état initial');
}

$missionId = $db->query("SELECT m.id_mission FROM mission m JOIN candidature c ON c.id_mission=m.id_mission WHERE c.statut IN ('en_attente','acceptee','refusee') LIMIT 1")->fetchColumn();
if ($missionId !== false) {
    $comparison = Candidature::comparison((int) $missionId);
    $scoresValid = isset($comparison['mission'], $comparison['candidats']) && is_array($comparison['candidats']);
    foreach ($comparison['candidats'] ?? [] as $candidate) {
        $scoresValid = $scoresValid && isset($candidate['score']) && $candidate['score'] >= 0 && $candidate['score'] <= 100;
    }
    $check('Comparaison candidats sur une mission existante', $scoresValid, count($comparison['candidats'] ?? []) . ' candidature(s)');
} else {
    $check('Comparaison candidats sur une mission existante', true, 'ignoré : aucune candidature à comparer');
}

try {
    $studentId=$db->query("SELECT id_utilisateur FROM utilisateur WHERE role='etudiant' ORDER BY id_utilisateur LIMIT 1")->fetchColumn();
    $clientId=$db->query("SELECT id_utilisateur FROM utilisateur WHERE role='client' ORDER BY id_utilisateur LIMIT 1")->fetchColumn();
    $studentRows=$studentId!==false?Candidature::mesCandidatures((int)$studentId):[];
    $clientRows=$clientId!==false?Candidature::candidaturesRecues((int)$clientId):[];
    $clientOrders=$clientId!==false?Commande::pourClient((int)$clientId):[];
    $check('Requêtes des vues P4 étudiant/client avec statut escrow', true, count($studentRows).' étudiant · '.count($clientRows).' candidatures client · '.count($clientOrders).' commandes client');
    $eligibleRefunds=$clientId!==false?Remboursement::paiementsEligibles((int)$clientId):[];
    $check('Aucun paiement test éligible au remboursement', count($eligibleRefunds)===0, (string)count($eligibleRefunds));
    $adminOrderRows=$count('SELECT COUNT(*) FROM commande co JOIN candidature ca ON ca.id_candidature=co.id_candidature JOIN mission m ON m.id_mission=ca.id_mission JOIN utilisateur et ON et.id_utilisateur=ca.id_etudiant JOIN utilisateur cl ON cl.id_utilisateur=m.id_client LEFT JOIN paiement p ON p.id_candidature=ca.id_candidature LEFT JOIN escrow_test e ON e.id_paiement=p.id_paiement');
    $check('Requête tableau admin commandes avec escrow', true, (string)$adminOrderRows.' commande(s)');
} catch (Throwable $e) {
    $check('Requêtes des vues P4 étudiant/client avec statut escrow', false, get_class($e));
    $check('Requête tableau admin commandes avec escrow', false, get_class($e));
}

$summary = [
    'mode' => 'lecture seule, sauf essai escrow transactionnel toujours annulé',
    'payments' => $count('SELECT COUNT(*) FROM paiement'),
    'provider_confirmed_payments' => $count("SELECT COUNT(*) FROM paiement WHERE mode_test=0 AND id_prestataire IS NOT NULL AND date_confirmation_fournisseur IS NOT NULL"),
    'invoice_snapshots' => $count('SELECT COUNT(*) FROM facture'),
    'refund_requests' => $count('SELECT COUNT(*) FROM remboursement'),
    'checks_failed' => $failed,
    'checks' => $results,
];

echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
exit($failed === 0 ? 0 : 1);
