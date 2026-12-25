<?php

namespace App\Controllers;

use App\Models\Lieu;

/**
 * Métier avancé · index.php?page=mission-lieu&id_mission=12 : carte Google Maps de la mission,
 * position de l'utilisateur (avec son accord), distance et itinéraire.
 * Point exact pour le client, l'admin et l'étudiant accepté ; zone d'environ 1 km pour les autres.
 */
class MissionLieuController extends Controller
{
    public function voir(): void
    {
        autoriserService('cartes');
        $id = (int) input($_GET, 'id_mission');
        $stmt = $this->db->prepare(
            "SELECT m.*, c.nom AS categorie FROM mission m LEFT JOIN categorie c ON c.id_categorie = m.id_categorie WHERE m.id_mission = :id"
        );
        $stmt->execute(['id' => $id]);
        $mission = $stmt->fetch() ?: null;

        $acces = $mission && Lieu::aUnLieu($mission) ? Lieu::acces($mission, currentUser()) : null;
        if ($acces === null) {
            http_response_code(404);
            setFlash('danger', 'Cette mission n\'a pas de lieu à afficher, ou vous n\'y avez pas accès.');
            $this->redirect('missions');
        }

        $this->renderFront('mission-lieu', [
            'mission' => $mission,
            'point'   => Lieu::point($mission, $acces),
            'cle'     => googleMapsCle(),
        ]);
    }
}
