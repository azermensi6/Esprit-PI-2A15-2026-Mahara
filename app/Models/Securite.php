<?php

namespace App\Models;

/**
 * Métier avancé · Détecteur d'humain et protection de la connexion.
 *
 * Correction de conception : Google reCAPTCHA est bloqué par la politique de sécurité du site (CSP : aucun
 * script extérieur) et demande Internet + des clés. On combine donc trois protections maison :
 *   1. un captcha image (code à recopier), généré par le serveur ;
 *   2. un champ piège invisible (« pot de miel ») et un temps minimum de remplissage : un robot remplit tout, tout de suite ;
 *   3. une limite de tentatives de connexion (anti force brute) : captcha après 3 échecs, blocage 15 min après 8.
 */
class Securite extends Model
{
    public const ECHECS_AVANT_CAPTCHA = 3;
    public const ECHECS_AVANT_BLOCAGE = 8;
    public const FENETRE_MINUTES      = 15;
    private const CARACTERES = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';     // sans 0/O, 1/I : pas d'ambiguïté

    // ---------- 1. Captcha image ----------

    /** Nouveau code (5 caractères), gardé en session 10 minutes */
    public static function nouveauCaptcha(): string
    {
        $code = '';
        for ($i = 0; $i < 5; $i++) {
            $code .= self::CARACTERES[random_int(0, strlen(self::CARACTERES) - 1)];
        }
        $_SESSION['captcha'] = ['code' => $code, 'temps' => time()];
        return $code;
    }

    /** Vérifie le code saisi (insensible à la casse) ; un code ne sert qu'une fois */
    public static function verifierCaptcha(string $saisie): bool
    {
        $captcha = $_SESSION['captcha'] ?? null;
        unset($_SESSION['captcha']);
        if (!$captcha || time() - $captcha['temps'] > 600) {
            return false;
        }
        return hash_equals($captcha['code'], strtoupper(trim($saisie)));
    }

    /** Envoie l'image du captcha (PNG avec GD si l'extension est active, sinon SVG) */
    public static function envoyerImageCaptcha(): never
    {
        $code = self::nouveauCaptcha();
        header('Cache-Control: no-store, no-cache, must-revalidate');

        if (function_exists('imagecreatetruecolor')) {
            $l = 170; $h = 56;
            $img = imagecreatetruecolor($l, $h);
            imagefill($img, 0, 0, imagecolorallocate($img, 242, 246, 251));
            for ($i = 0; $i < 6; $i++) {                                   // lignes parasites
                $c = imagecolorallocate($img, random_int(150, 210), random_int(160, 210), random_int(190, 230));
                imageline($img, random_int(0, $l), random_int(0, $h), random_int(0, $l), random_int(0, $h), $c);
            }
            for ($i = 0; $i < 220; $i++) {                                 // points parasites
                imagesetpixel($img, random_int(0, $l - 1), random_int(0, $h - 1), imagecolorallocate($img, random_int(120, 200), random_int(120, 200), random_int(150, 220)));
            }
            foreach (str_split($code) as $i => $car) {                     // lettres décalées, couleurs Mahara
                $couleur = $i % 2 ? imagecolorallocate($img, 243, 133, 44) : imagecolorallocate($img, 28, 51, 95);
                $x = 18 + $i * 29 + random_int(-3, 3);
                $y = random_int(10, 24);
                imagestring($img, 5, $x, $y, $car, $couleur);
                imagestring($img, 5, $x + 1, $y, $car, $couleur);         // trait plus épais
            }
            $img = imagescale($img, 220, 72);                              // agrandi : plus lisible pour un humain
            header('Content-Type: image/png');
            imagepng($img);
            exit;
        }

        // Repli sans GD : SVG (lettres tournées + bruit)
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="220" height="72" viewBox="0 0 220 72"><rect width="220" height="72" fill="#F2F6FB"/>';
        for ($i = 0; $i < 7; $i++) {
            $svg .= sprintf('<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="#B9C8DE" stroke-width="2"/>', random_int(0, 220), random_int(0, 72), random_int(0, 220), random_int(0, 72));
        }
        foreach (str_split($code) as $i => $car) {
            $svg .= sprintf('<text x="%d" y="%d" transform="rotate(%d %d 40)" font-family="Verdana" font-size="34" font-weight="bold" fill="%s">%s</text>',
                22 + $i * 38, random_int(42, 54), random_int(-25, 25), 30 + $i * 38, $i % 2 ? '#F3852C' : '#1C335F', $car);
        }
        header('Content-Type: image/svg+xml');
        echo $svg . '</svg>';
        exit;
    }

    // ---------- 2. Pot de miel + temps minimum ----------

    /** À appeler à l'affichage du formulaire */
    public static function marquerFormulaire(string $nom): void
    {
        $_SESSION['formulaire_' . $nom] = time();
    }

    /** Vrai si l'envoi ressemble à un robot : champ piège rempli ou formulaire envoyé en moins de 3 secondes */
    public static function estRobot(string $nom, array $post): bool
    {
        $affiche = $_SESSION['formulaire_' . $nom] ?? 0;
        $piege = $post['site_web'] ?? '';
        return (is_string($piege) && $piege !== '') || ($affiche > 0 && time() - $affiche < 3);
    }

    // ---------- 3. Limite des tentatives de connexion ----------

    public static function echecsRecents(string $email): int
    {
        try {
            return self::compterEchecs($email);
        } catch (\PDOException) {
            return 0;                                                  // table absente : base pas encore mise à jour
        }
    }

    private static function compterEchecs(string $email): int
    {
        $stmt = self::db()->prepare(
            'SELECT COUNT(*) FROM tentative_connexion
             WHERE (email = :e OR ip = :ip) AND date_tentative > (NOW() - INTERVAL ' . self::FENETRE_MINUTES . ' MINUTE)'
        );
        $stmt->execute(['e' => mb_strtolower($email), 'ip' => self::ip()]);
        return (int) $stmt->fetchColumn();
    }

    public static function enregistrerEchec(string $email): void
    {
        try {
            self::db()->prepare('INSERT INTO tentative_connexion (email, ip) VALUES (:e, :ip)')
                ->execute(['e' => mb_substr(mb_strtolower($email), 0, 100), 'ip' => self::ip()]);
            // ménage : on ne garde pas l'historique au-delà d'un jour
            self::db()->exec('DELETE FROM tentative_connexion WHERE date_tentative < (NOW() - INTERVAL 1 DAY)');
        } catch (\PDOException) {
        }
    }

    public static function effacerEchecs(string $email): void
    {
        try {
            self::db()->prepare('DELETE FROM tentative_connexion WHERE email = :e')->execute(['e' => mb_strtolower($email)]);
        } catch (\PDOException) {
        }
    }

    private static function ip(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }
}
