<?php
/**
 * index.php : point d'entrée unique de Mahara (front controller).
 * Exemple : index.php?page=admin-utilisateurs  ->  UtilisateurController::liste()
 *
 * Ordre imposé par le workshop « Sessions et sécurité PHP » :
 *   1. chargement des classes (la session peut être rangée dans la base)
 *   2. configuration sécurisée de la session + session_start()
 *   3. expiration de la session après inactivité
 *   4. en-têtes HTTP de sécurité
 *   5. routage
 */
declare(strict_types=1);

// ---------- 1. Chargement des classes ----------
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/app/helpers.php';

// App\Controllers\X -> app/Controllers/X.php ; App\Models\X -> app/Models/X.php
spl_autoload_register(function (string $class): void {
    $relative = str_replace(['App\\', '\\'], ['', '/'], $class);
    $file = __DIR__ . '/app/' . $relative . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

// En ligne, le site est derrière le serveur de Vercel : la vraie adresse du visiteur et le HTTPS arrivent dans ces en-têtes.
// À n'activer que derrière un tel serveur (ailleurs, un visiteur pourrait inventer ces en-têtes).
if (configValeur('MAHARA_EN_LIGNE') === '1') {
    date_default_timezone_set('Africa/Tunis');
    $_SERVER['HTTPS']       = ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'on' : 'off';
    $_SERVER['REMOTE_ADDR'] = $_SERVER['HTTP_X_REAL_IP'] ?? $_SERVER['REMOTE_ADDR'];
    $_SERVER['HTTP_HOST']   = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'];
}

// ---------- 2. Configuration sécurisée de la session ----------
ini_set('session.use_strict_mode', '1');    // refuse les identifiants de session inventés par un attaquant
ini_set('session.cookie_httponly', '1');    // cookie PHPSESSID invisible pour JavaScript (vol de session via XSS)
ini_set('session.cookie_samesite', 'Lax');  // cookie non envoyé depuis un site tiers (première barrière CSRF)
if (($_SERVER['HTTPS'] ?? 'off') === 'on') {
    ini_set('session.cookie_secure', '1');  // site en HTTPS : cookie jamais envoyé en clair
}
if (configValeur('MAHARA_SESSIONS') === 'base') {
    session_set_save_handler(new App\Services\SessionBase(Database::getConnexion()), true);
}
session_start();

// ---------- 3. Expiration après 30 minutes d'inactivité ----------
$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $sessionLifetime)) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

// ---------- 4. En-têtes HTTP de sécurité ----------
header('X-Frame-Options: SAMEORIGIN');                   // anti clickjacking : seul ce site peut afficher ses pages
header('X-Content-Type-Options: nosniff');               // empêche le navigateur de deviner le type des fichiers
header('Referrer-Policy: strict-origin-when-cross-origin');
// Content-Security-Policy : limite le XSS, aucun script extérieur ni écrit dans la page
envoyerCsp();

// ---------- 5. Routage ----------
// routes.php : 'page' => 'NomController' (méthode index) ou 'NomController@methode'
$routes = require __DIR__ . '/app/routes.php';
$page   = $_GET['page'] ?? 'accueil';

$route = (is_string($page) && isset($routes[$page])) ? $routes[$page] : null;
[$controller, $method] = $route !== null ? array_pad(explode('@', $route), 2, 'index') : ['PageController', 'erreur'];

$class = 'App\\Controllers\\' . $controller;
if (!class_exists($class) || !method_exists($class, $method)) {
    $class  = 'App\\Controllers\\PageController';   // page introuvable : erreur() envoie le code 404
    $method = 'erreur';
}

(new $class())->$method();
