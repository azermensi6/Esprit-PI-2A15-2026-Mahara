<?php
/**
 * config/database.php
 * Connexion PDO sécurisée à la base « mahara » (patron Singleton).
 * Une seule connexion est créée puis partagée par toute l'application.
 *
 * Sans réglage : MySQL local de XAMPP. En ligne : variables MAHARA_DB_* (voir .env.example et docs/DEPLOIEMENT-VERCEL.md).
 */
require_once __DIR__ . '/env.php';

class Database
{
    /** @var array<int, PDO> une connexion par mode de préparation des requêtes */
    private static array $pdo = [];

    /** $emuler : les modèles (App\Models\Model) réutilisent un même paramètre plusieurs fois, ce que seul le mode émulé permet */
    public static function getConnexion(bool $emuler = false): PDO
    {
        if (!isset(self::$pdo[(int) $emuler])) {
            try {
                self::$pdo[(int) $emuler] = self::ouvrir(configValeur('MAHARA_DB_NAME', 'mahara'), $emuler);
            } catch (Exception $e) {
                // Message clair, sans afficher les paramètres de connexion (le détail va dans le journal du serveur)
                error_log('Mahara, connexion à la base : ' . $e->getMessage());
                http_response_code(500);
                die('Erreur : base de données indisponible. En local, démarrez MySQL dans XAMPP et importez database/mahara.sql.');
            }
        }
        return self::$pdo[(int) $emuler];
    }

    /** Nouvelle connexion ; $base = '' pour se connecter au serveur sans choisir de base (installation) */
    public static function ouvrir(string $base, bool $emuler = false): PDO
    {
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erreur SQL = exception
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // lignes en tableaux associatifs
            PDO::ATTR_EMULATE_PREPARES   => $emuler,                // non émulé : vraies requêtes préparées (anti injection SQL)
        ];
        $ca = configValeur('MAHARA_DB_SSL_CA');
        if ($ca !== '') {                                           // connexion chiffrée : obligatoire chez TiDB Cloud
            $options[class_exists('Pdo\Mysql') ? Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA] = $ca;
        }
        $pdo = new PDO(
            'mysql:host=' . configValeur('MAHARA_DB_HOST', 'localhost') . ';port=' . (int) configValeur('MAHARA_DB_PORT', '3306')
                . ($base !== '' ? ';dbname=' . $base : '') . ';charset=utf8mb4',
            configValeur('MAHARA_DB_USER', 'root'),
            configValeur('MAHARA_DB_PASSWORD'),
            $options
        );
        if (configValeur('MAHARA_EN_LIGNE') === '1') {
            // Mêmes règles SQL que XAMPP, et heure de Tunis (le serveur est à l'heure universelle)
            $pdo->exec("SET SESSION sql_mode = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION', time_zone = '+01:00'");
        }
        return $pdo;
    }
}
