<?php

namespace App\Controllers;

use App\Models\Historique;

/**
 * Back office · P4 : historique des candidatures (qui a changé quel statut, quand et pourquoi).
 * index.php?page=admin-historique-candidatures            : 300 derniers événements
 * index.php?page=admin-historique-candidatures&id=12      : tous les événements de la candidature n° 12
 */
class AdminHistoriqueCandidaturesController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $this->page  = 'admin-historique-candidatures';
        $this->title = 'Historique des candidatures | Mahara Admin';

        $idCandidature = max(0, (int) input($_GET, 'id'));
        $evenements    = Historique::dernieresCandidatures($idCandidature);

        $this->render('historique-candidatures', [
            'evenements'    => $evenements ?? [],
            'tableAbsente'  => $evenements === null,      // script P4 pas encore exécuté
            'idCandidature' => $idCandidature,
        ]);
    }
}
