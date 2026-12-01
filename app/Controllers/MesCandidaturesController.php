<?php

namespace App\Controllers;

use App\Models\Candidature;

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