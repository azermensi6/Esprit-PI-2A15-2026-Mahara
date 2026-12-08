<?php

namespace App\Controllers;

use App\Models\Candidature;
use App\Models\TachesAuto;

class MesCandidaturesController extends Controller
{
    public function index(): void
    {
        $this->requireLogin('mes-candidatures');

        $user = currentUser();

        if ($user['role'] !== 'etudiant') {
            header('Location: index.php?page=accueil');
            exit;
        }

        $message = null;
        TachesAuto::lancerSiNecessaire();                  // métier avancé : réclamations automatiques (délais dépassés)

        // Métier avancé : l'étudiant déclare la mission livrée (démarre le délai de confirmation du client)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['livrer'])) {
            $this->verifierCsrf();
            $id = (int) filter_input(INPUT_POST, 'id_candidature', FILTER_VALIDATE_INT);
            $message = Candidature::livrer($id, (int) $user['id'])
                ? 'Mission déclarée livrée : le client a ' . TachesAuto::DELAI_CONFIRMATION_JOURS . ' jours pour confirmer et libérer ton paiement.'
                : 'Impossible : la mission doit être acceptée et payée (paiement bloqué chez Mahara).';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST'
            && isset($_POST['retirer'])) {
            $this->verifierCsrf();

            $id = filter_input(INPUT_POST, 'id_candidature', FILTER_VALIDATE_INT);

            if ($id && Candidature::retirer($id, (int) $user['id'])) {
                $message = 'Candidature retirée avec succès.';
            } else {
                $message = 'Impossible de retirer cette candidature.';
            }
        }

        $candidatures = Candidature::mesCandidatures((int) $user['id']);

        $this->renderFront('mes-candidatures', compact(
            'candidatures',
            'message'
        ));
    }
}