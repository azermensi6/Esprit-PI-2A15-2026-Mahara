<?php
/**
 * Crée la base EN LIGNE de Mahara : tables, listes de référence, un administrateur et les données de démonstration
 * (personnes fictives). Aucune donnée de votre base XAMPP n'est envoyée.
 *
 *   php database/deploiement/installer.php             base vide seulement
 *   php database/deploiement/installer.php --demo      remet seulement la démo à neuf (dates du jour, mot de passe gardé)
 *
 * Lit la connexion dans .env.vercel (jamais dans git) et écrit les mots de passe créés dans acces-en-ligne.txt.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$racine = dirname(__DIR__, 2);
$env    = $argv[2] ?? $racine . '/.env.vercel';
$acces  = $argv[3] ?? $racine . '/acces-en-ligne.txt';
is_file($env) || exit("Fichier introuvable : .env.vercel (voir docs/DEPLOIEMENT-VERCEL.md)\n");
foreach (file($env, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $ligne) {
    if (!str_starts_with(trim($ligne), '#') && str_contains($ligne, '=')) {
        [$cle, $valeur] = explode('=', $ligne, 2);
        putenv(trim($cle) . '=' . trim(trim($valeur), "\"'"));
    }
}
if (getenv('MAHARA_DB_SSL_CA')) {
    // Le chemin du certificat est celui de Linux (Vercel) ; ici, on prend celui de XAMPP
    $ca = array_values(array_filter(['C:/xampp/apache/bin/curl-ca-bundle.crt', 'C:/xampp/php/extras/ssl/cacert.pem', getenv('MAHARA_DB_SSL_CA')], 'is_file'));
    $ca !== [] || exit("Aucun certificat trouvé pour la connexion chiffrée.\n");
    putenv('MAHARA_DB_SSL_CA=' . $ca[0]);
}
require $racine . '/config/database.php';

$lancerDemo = function (string $mdp) use ($racine): void {
    putenv('MAHARA_DEMO_MDP=' . $mdp);
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($racine . '/database/demo/seed-demo.php') . ' installer', $code);
    $code === 0 || exit("La démo n'a pas été installée.\n");
};

if (($argv[1] ?? '') === '--demo') {
    preg_match('/^Démo : .*mot de passe (\S+)$/mu', is_file($acces) ? file_get_contents($acces) : '', $m) || exit("Mot de passe de démo introuvable dans acces-en-ligne.txt\n");
    $lancerDemo($m[1]);
    exit;
}

$base = configValeur('MAHARA_DB_NAME', 'mahara');
preg_match('/^\w+$/', $base) || exit("Nom de base incorrect.\n");
try {
    Database::ouvrir('')->exec("CREATE DATABASE IF NOT EXISTS `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $db = Database::ouvrir($base);
} catch (PDOException $e) {
    exit('Connexion impossible : ' . $e->getMessage() . "\n");
}
if ($db->query('SHOW TABLES')->fetch() !== false) {
    exit("La base « $base » contient déjà des tables : rien n'a été changé.\n");
}

foreach (['deploiement/schema.sql', 'pass-etudiant.sql', 'hebergement.sql'] as $fichier) {
    $sql = (string) preg_replace('/(^|\s)--\s.*$/m', '$1', (string) file_get_contents("$racine/database/$fichier"));
    foreach (array_filter(array_map('trim', preg_split('/;\s*$/m', $sql))) as $instruction) {
        $db->exec($instruction);
    }
    echo "$fichier : ok\n";
}

$mdp = fn(): string => 'M' . rtrim(strtr(base64_encode(random_bytes(12)), '+/', 'xy'), '=') . '7';
[$mdpAdmin, $mdpDemo] = [$mdp(), $mdp()];
$db->prepare("INSERT INTO utilisateur (prenom, nom, email, mot_de_passe, role, statut) VALUES ('Admin', 'Mahara', 'admin@mahara.tn', :m, 'admin', 'actif')")
   ->execute(['m' => password_hash($mdpAdmin, PASSWORD_DEFAULT)]);
file_put_contents($acces, "Accès au site en ligne (ne pas partager, ne pas mettre dans git)\n\n"
    . "Admin : admin@mahara.tn, mot de passe $mdpAdmin\nDémo : rania@mahara.test, leila@mahara.test… mot de passe $mdpDemo\n");
$lancerDemo($mdpDemo);
echo "Terminé. Mots de passe : acces-en-ligne.txt\n";
