<?php

namespace App\Models;

use PDO;

/**
 * Modèle de base : connexion unique à la base « mahara » (PDO).
 * Paramètres par défaut de XAMPP / WAMP : utilisateur root, sans mot de passe.
 */
abstract class Model
{
    protected static function db(): PDO
    {
        return \Database::getConnexion();
    }
}
