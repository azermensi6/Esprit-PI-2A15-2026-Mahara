<?php

namespace App\Controllers;

use App\Models\Candidature;
use PDOException;

class PostulerController extends Controller
{
    public function index(): void
    {
        // Récupération de l'identifiant de la mission.
        $idMission = $_GET['id_mission']
            ?? $_GET['id']
            ?? $_POST['id_mission']
            ?? null;

        $idMission = filter_var($idMission, FILTER_VALIDATE_INT);

        if (!$idMission || $idMission <= 0) {
            http_response_code(400);
            echo 'Identifiant de mission invalide.';
            return;
        }

        // Vérification de la connexion.
        $this->requireLogin('postuler', [
            'id_mission' => $idMission
        ]);

        $user = currentUser();

        if (
            !is_array($user) ||
            empty($user['id']) ||
            ($user['role'] ?? '') !== 'etudiant'
        ) {
            header('Location: index.php?page=missions');
            exit;
        }

        // Récupération des informations de la mission.
        $mission = Candidature::findMission((int) $idMission);

        if (!$mission) {
            http_response_code(404);
            echo 'Mission introuvable ou non disponible.';
            return;
        }

        $erreur = '';

        // Traitement du formulaire.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $message = input($_POST, 'message');   // pas d'erreur fatale si le champ arrive sous forme de tableau

            $prix = filter_var(
                $_POST['prix_propose'] ?? null,
                FILTER_VALIDATE_FLOAT
            );

            if ($message === '') {
                $erreur = 'Le message est obligatoire.';
            } elseif ($prix === false || $prix <= 0) {
                $erreur = 'Veuillez saisir un prix valide.';
            } else {
                try {
                    Candidature::create(
                        (int) $user['id'],
                        (int) $idMission,
                        $message,
                        (float) $prix
                    );

                    header('Location: index.php?page=mes-candidatures&success=1');
                    exit;

                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        $erreur = 'Tu as déjà postulé à cette mission.';
                    } else {
                        $erreur = 'Une erreur est survenue, réessaie plus tard.';
                    }
                }
            }
        }

        // Affichage de la vue.
        $this->renderFront('postuler', [
            'mission' => $mission,
            'erreur' => $erreur,
            'idMission' => (int) $idMission
        ]);
    }
}
