<?php

namespace App\Controllers;

use PDOException;

/**
 * Back office · Paramètres du site : clé API Google Maps.
 * Sans clé, Mahara affiche une carte Google intégrée simple (sans marqueurs personnalisés) et le lien d'itinéraire.
 * Avec une clé (Maps JavaScript API, + Geocoding API pour la recherche d'adresse), la carte devient interactive.
 * Conseil sécurité : restreindre la clé aux sites « http://localhost/* » (et au domaine final) dans Google Cloud.
 */
class AdminParametresController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $this->page  = 'admin-parametres';
        $this->title = 'Paramètres du site | Mahara Admin';
        $message = null;
        $erreur  = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $cle = trim(input($_POST, 'google_maps_cle'));
            if ($cle !== '' && !preg_match('/^[A-Za-z0-9_-]{30,60}$/', $cle)) {
                $erreur = 'Cette clé ne ressemble pas à une clé Google (elle commence en général par « AIza »).';
            } else {
                try {
                    if ($cle === '') {
                        $this->db->exec("DELETE FROM parametre WHERE cle = 'google_maps_cle'");
                        $message = 'Clé supprimée : la carte intégrée simple est utilisée.';
                    } else {
                        $this->db->prepare("INSERT INTO parametre (cle, valeur) VALUES ('google_maps_cle', :v) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)")
                            ->execute(['v' => $cle]);
                        $message = 'Clé Google Maps enregistrée.';
                    }
                } catch (PDOException) {
                    $erreur = 'La base n\'est pas à jour : lancez d\'abord « Mise à jour de la base ».';
                }
            }
        }

        $cle = googleMapsCle();
        if ($message !== null) {                                       // valeur à jour après l'enregistrement
            $stmt = $this->db->query("SELECT valeur FROM parametre WHERE cle = 'google_maps_cle'");
            $cle = (string) ($stmt->fetchColumn() ?: '');
        }
        $this->render('parametres-site', ['cle' => $cle, 'message' => $message, 'erreur' => $erreur]);
    }
}
