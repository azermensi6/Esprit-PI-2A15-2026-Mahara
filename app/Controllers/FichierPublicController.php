<?php

namespace App\Controllers;

use App\Services\Stockage;

/**
 * En ligne : images publiques (logos, photos de profil, réalisations) lues dans la base.
 * docker/apache.conf envoie ici les adresses uploads/logos/xxx.png ; avec XAMPP, Apache sert le fichier lui-même.
 */
class FichierPublicController extends Controller
{
    public function index(): void
    {
        $dossier = input($_GET, 'dossier');
        $nom     = input($_GET, 'nom');
        $chemin  = dirname(__DIR__, 2) . '/uploads/' . $dossier . '/' . $nom;
        if (!in_array($dossier, Stockage::PUBLICS, true) || !preg_match('/^[a-f0-9]{24,32}\.(png|jpg|webp)$/', $nom, $m) || !Stockage::present($chemin)) {
            http_response_code(404);
            exit;
        }
        foreach (['Pragma', 'Expires', 'Set-Cookie'] as $h) {
            header_remove($h);                                 // image identique pour tous : elle peut être mise en cache
        }
        header('Content-Type: image/' . ($m[1] === 'jpg' ? 'jpeg' : $m[1]));
        header('Content-Length: ' . filesize($chemin));
        header('Cache-Control: public, max-age=86400');
        readfile($chemin);
        exit;
    }
}
