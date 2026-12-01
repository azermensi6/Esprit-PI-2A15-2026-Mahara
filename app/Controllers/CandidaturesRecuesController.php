<?php

namespace App\Controllers;

use App\Models\Candidature;

class CandidaturesRecuesController extends Controller
{
    public function index(): void
    {
        $this->requireLogin('candidatures-recues');

        $user = currentUser();

        if (!in_array($user['role'], ['client', 'admin'], true)) {
            header('Location: index.php?page=accueil');
            exit;
        }

        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST'
            && isset($_POST['changer_statut'])) {
            $this->verifierCsrf();

            $id = filter_input(INPUT_POST, 'id_candidature', FILTER_VALIDATE_INT);
            $statut = $_POST['statut'] ?? '';

            if ($id && $user['role'] === 'client'
                && Candidature::changerStatut($id, (int) $user['id'], $statut)) {
                $message = 'Statut de la candidature mis à jour.';
            } else {
                $message = 'Impossible de modifier cette candidature.';
            }
        }

        $candidatures = Candidature::candidaturesRecues((int) $user['id']);

        // P1 · métier avancé : le client voit si le candidat est vérifié et son niveau sur Mahara
        $portfolio = new PortfolioController();
        $profils   = [];
        foreach (array_unique(array_column($candidatures, 'id_etudiant')) as $idEtudiant) {
            $r = $portfolio->recompenses((int) $idEtudiant);
            $profils[$idEtudiant] = [
                'verifie' => in_array('verifie', array_keys(\App\Models\Recompense::codesObtenus($r)), true),
                'niveau'  => $r['niveau'],
                'points'  => $r['points'],
            ];
        }

        $this->renderFront('candidatures-recues', compact(
            'candidatures',
            'profils',
            'message'
        ));
    }
}