<?php
/**
 * config/env.php
 * Lit un réglage : variable d'environnement du serveur (Vercel, Docker), sinon fichier .env à la racine (XAMPP).
 */
function configValeur(string $cle, string $defaut = ''): string
{
    static $fichier = null;
    $valeur = getenv($cle);
    if ($valeur !== false && $valeur !== '') {
        return $valeur;
    }
    if ($fichier === null) {
        $fichier = [];
        $chemin  = dirname(__DIR__) . '/.env';
        foreach (is_file($chemin) ? file($chemin, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $ligne) {
            if (!str_starts_with(trim($ligne), '#') && str_contains($ligne, '=')) {
                [$nom, $brut] = explode('=', $ligne, 2);
                $fichier[trim($nom)] ??= trim(trim($brut), " \t\n\r\0\x0B\"'");
            }
        }
    }
    return ($fichier[$cle] ?? '') !== '' ? $fichier[$cle] : $defaut;
}
