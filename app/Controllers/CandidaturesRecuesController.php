<?php

namespace App\Controllers;

use App\Models\Candidature;

class CandidaturesRecuesController extends Controller
{
    public function comparer(): void
    {
        $this->requireLogin('candidatures-recues');
        $user = currentUser();
        if (!in_array($user['role'], ['client', 'admin'], true)) { $this->redirect('accueil'); }
        $idMission = (int) input($_GET, 'id_mission');
        $data = Candidature::comparison($idMission);
        if (!$data['mission'] || ($user['role'] === 'client' && (int)$data['mission']['id_client'] !== (int)$user['id'])) {
            http_response_code(404); $this->redirect('candidatures-recues');
        }
        $this->renderFront('comparaison-candidats', ['mission'=>$data['mission'],'candidats'=>$data['candidats'],'poids'=>$data['poids'],'flash'=>takeFlash()]);
    }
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
                && Candidature::changerStatut($id, (int) $user['id'], $statut, (int) $user['id'])) {
                $message = 'Statut de la candidature mis à jour.';
            } else {
                $message = 'Impossible de modifier cette candidature.';
            }
        }

        $candidatures = Candidature::candidaturesRecues((int) $user['id']);
        $flash = takeFlash();
        $historiques = [];
        foreach ($candidatures as $candidature) {
            $historiques[(int) $candidature['id_candidature']] = Candidature::historique((int) $candidature['id_candidature']);
        }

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
            'historiques',
            'profils',
            'message',
            'flash'
        ));
    }
}
