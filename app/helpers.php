<?php
/**
 * Petites fonctions d'affichage utilisées par les vues (navbar, sidebar, formulaires).
 * Aucune requête SQL ici : la logique métier est dans les contrôleurs.
 */

/** 'active' si $page est la page courante */
function isActive(string $page, string $currentPage): string
{
    return $page === $currentPage ? 'active' : '';
}

/** 'show' si la page courante fait partie du sous-menu (sous-menu ouvert) */
function isOpen(array $pages, string $currentPage): string
{
    return in_array($currentPage, $pages, true) ? 'show' : '';
}

/** 'collapsed' si la page courante n'est PAS dans le sous-menu (flèche fermée) */
function isCollapsed(array $pages, string $currentPage): string
{
    return in_array($currentPage, $pages, true) ? '' : 'collapsed';
}

/** 'true' / 'false' pour l'attribut aria-expanded du sous-menu */
function groupIsExpanded(array $pages, string $currentPage): string
{
    return in_array($currentPage, $pages, true) ? 'true' : 'false';
}

/* ---------- Lecture de la session (remplie par AuthController à la connexion) ---------- */

/** Utilisateur connecté ['id', 'nom', 'prenom', 'email', 'role'] ou null */
function currentUser(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id'     => (int) $_SESSION['user_id'],
        'nom'    => $_SESSION['nom'] ?? '',
        'prenom' => $_SESSION['prenom'] ?? '',
        'email'  => $_SESSION['email'] ?? '',
        'role'   => $_SESSION['role'] ?? '',
    ];
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function isAdmin(): bool
{
    return isLoggedIn() && ($_SESSION['role'] ?? null) === 'admin';
}

/** Page de retour après connexion : uniquement une page connue (pas d'URL externe) */
function safeRedirectPage(?string $page): string
{
    $routes = require __DIR__ . '/routes.php';
    return ($page !== null && isset($routes[$page])) ? $page : 'accueil';
}

/**
 * Paramètres à conserver dans l'URL de retour après connexion (ex : mot-clé de recherche, mission choisie).
 * Liste blanche : seuls q (texte court) et id / id_mission (entiers positifs) sont gardés.
 */
function safeRedirectParams(array $source): array
{
    $params = [];
    $q = $source['q'] ?? null;
    if (is_string($q) && trim($q) !== '') {
        $params['q'] = mb_substr(trim($q), 0, 80);
    }
    foreach (['id', 'id_mission'] as $cle) {
        $id = filter_var($source[$cle] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id !== false) {
            $params[$cle] = $id;
        }
    }
    return $params;
}

/* ---------- Saisie et affichage ---------- */

/**
 * Lit un champ texte de $_POST ou $_GET sans risque d'erreur fatale.
 * Renvoie '' si le champ est absent ou si ce n'est pas du texte (ex : nom[]=x envoyé comme tableau).
 * $trim = false pour les mots de passe (les espaces en font partie).
 */
function input(array $source, string $key, bool $trim = true): string
{
    $valeur = $source[$key] ?? '';
    if (!is_string($valeur)) {
        return '';
    }
    return $trim ? trim($valeur) : $valeur;
}

/**
 * Majuscule automatique au début de chaque mot d'un nom ou d'un prénom :
 * « esra » -> « Esra », « ben salah » -> « Ben Salah », « mohamed-amine » -> « Mohamed-Amine ».
 * Le reste du mot est gardé tel qu'il a été écrit (un sigle comme « SARL » reste en majuscules).
 * Même règle en JavaScript pendant la saisie (assets/js/validation.js).
 */
function majusculeNom(string $texte): string
{
    return preg_replace_callback(
        "/(^|[\\s'’-])(\\p{Ll})/u",
        fn (array $m): string => $m[1] . mb_strtoupper($m[2], 'UTF-8'),
        $texte
    ) ?? $texte;
}

/** Échappe un texte avant de l'afficher dans le HTML (protection contre les failles XSS) */
function e(mixed $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

/** Message affiché une seule fois, après une redirection */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function takeFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/** Date MySQL (AAAA-MM-JJ ...) -> JJ/MM/AAAA, ou '—' si vide */
function dateFr(?string $date, bool $heure = false): string
{
    if ($date === null || $date === '') {
        return '—';
    }
    return date($heure ? 'd/m/Y H:i' : 'd/m/Y', strtotime($date));
}

/* ---------- Métier avancé : site bilingue français / anglais ---------- */

/** Langue choisie (cookie « mahara_lang ») : 'fr' par défaut, ou 'en' */
function langue(): string
{
    $l = $_COOKIE['mahara_lang'] ?? 'fr';
    return in_array($l, ['fr', 'en'], true) ? $l : 'fr';
}

/**
 * Traduit un texte de l'interface : t('nav.missions') -> « Missions » / « Missions ».
 * Les textes sont dans app/lang/fr.php et app/lang/en.php. Clé inconnue : la clé elle-même (repérable).
 * Les contenus saisis par les membres (titres de missions…) ne sont pas traduits.
 */
function t(string $cle, array $remplacements = []): string
{
    static $textes = [];
    $l = langue();
    if (!isset($textes[$l])) {
        $textes[$l] = require __DIR__ . '/lang/' . $l . '.php';
        if ($l !== 'fr') {
            $textes[$l] += require __DIR__ . '/lang/fr.php';   // texte manquant en anglais : le français
        }
    }
    $texte = $textes[$l][$cle] ?? $cle;
    foreach ($remplacements as $nom => $valeur) {
        $texte = str_replace('{' . $nom . '}', (string) $valeur, $texte);
    }
    return $texte;
}

/* ---------- Métier avancé : affichage des prix dans la devise choisie ---------- */

/**
 * Montant en dinars, prêt à être converti par assets/js/parametres.js si l'utilisateur
 * a choisi l'euro ou le dollar (affichage indicatif : les paiements restent en TND).
 */
function prix(float|int|string|null $montant, int $decimales = 0): string
{
    $m = (float) $montant;
    return '<span data-prix-tnd="' . e(number_format($m, 2, '.', '')) . '">'
         . e(number_format($m, $decimales, ',', ' ')) . ' TND</span>';
}

/* ---------- Sécurité : Content-Security-Policy ---------- */

/**
 * Envoie l'en-tête Content-Security-Policy. Par défaut : aucun script extérieur ni écrit dans la page.
 * Une page qui a besoin d'un service extérieur l'autorise seulement pour elle (moindre privilège) :
 *   autoriserService('visage') : face-api (jsDelivr) pour Face ID par caméra
 *   autoriserService('cartes') : Google Maps
 */
function envoyerCsp(array $services = []): void
{
    $script  = ["'self'"];
    $connect = ["'self'"];
    $img     = ["'self'", 'data:'];
    $frame   = [];
    $worker  = [];
    if (in_array('visage', $services, true)) {
        $script[]  = 'https://cdn.jsdelivr.net';
        $connect[] = 'https://cdn.jsdelivr.net';                 // modèles du réseau de neurones
        $img[]     = 'blob:';
        $worker[]  = 'blob:';
    }
    if (in_array('cartes', $services, true)) {
        array_push($script, 'https://maps.googleapis.com', 'https://maps.gstatic.com');
        array_push($connect, 'https://maps.googleapis.com', 'https://*.googleapis.com', 'https://*.gstatic.com', 'https://*.google.com');
        array_push($img, 'https://*.googleapis.com', 'https://*.gstatic.com', 'https://*.google.com', 'https://*.ggpht.com', 'blob:');
        array_push($frame, 'https://www.google.com', 'https://maps.google.com');   // carte intégrée (sans clé API)
        $worker[] = 'blob:';
    }
    $csp = "default-src 'self'; script-src " . implode(' ', array_unique($script)) . '; '
         . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
         . "font-src 'self' https://fonts.gstatic.com; img-src " . implode(' ', array_unique($img)) . '; '
         . 'connect-src ' . implode(' ', array_unique($connect)) . '; '
         . ($frame ? 'frame-src ' . implode(' ', $frame) . '; ' : '')
         . ($worker ? 'worker-src ' . implode(' ', array_unique($worker)) . '; ' : '')
         . "media-src 'self' blob:; form-action 'self'; frame-ancestors 'self'; base-uri 'self'";
    header('Content-Security-Policy: ' . $csp);               // remplace l'en-tête déjà envoyé (rien n'est encore affiché)
}

/** Autorise un service extérieur pour la page en cours (voir envoyerCsp) */
function autoriserService(string ...$nouveaux): void
{
    static $services = [];
    $services = array_values(array_unique(array_merge($services, $nouveaux)));
    envoyerCsp($services);
}

/* ---------- Google Maps ---------- */

/** Clé API Google Maps saisie par l'admin (back office > Paramètres du site) ; '' = carte intégrée simple, sans clé */
function googleMapsCle(): string
{
    static $cle = null;
    if ($cle === null) {
        try {
            $stmt = \Database::getConnexion()->prepare("SELECT valeur FROM parametre WHERE cle = 'google_maps_cle'");
            $stmt->execute();
            $cle = (string) ($stmt->fetchColumn() ?: '');
        } catch (\Throwable) {
            $cle = '';
        }
    }
    return $cle;
}


/* ---------- Photo de profil et missions récentes ---------- */

/** Rond du membre : sa photo de profil, sinon ses initiales */
function avatar(int $id, string $prenom, string $nom, string $classe = '', string $style = ''): string
{
    $attributs = ' class="' . e(trim('avatar ' . $classe)) . '"' . ($style !== '' ? ' style="' . e($style) . '"' : '');
    $photo = \App\Models\PhotoProfil::pour($id);
    if ($photo !== null) {
        return '<img' . $attributs . ' src="' . e(\App\Models\PhotoProfil::DOSSIER . '/' . $photo) . '" alt="Photo de ' . e($prenom) . '">';
    }
    return '<span' . $attributs . ' aria-hidden="true">' . e(mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1))) . '</span>';
}

/** Badge clignotant « Nouveau » : mission publiée depuis moins de 48 heures ('' sinon) */
function badgeNouveau(?string $datePublication): string
{
    $age = $datePublication ? time() - strtotime($datePublication) : PHP_INT_MAX;
    return $age < 48 * 3600 ? '<span class="badge-nouveau">Nouveau</span>' : '';
}
