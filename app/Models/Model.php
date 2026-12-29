<?php

namespace App\Models;

use Database;
use PDO;

/**
 * Modèle de base : connexion partagée à la base « mahara » (PDO).
 * Les paramètres de connexion sont dans config/database.php (XAMPP par défaut, variables MAHARA_DB_* en ligne).
 */
abstract class Model
{
    protected static function db(): PDO
    {
        return Database::getConnexion(true);
    }
}
