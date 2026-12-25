<?php

namespace App\Controllers;

use App\Models\Lieu;
use App\Models\Candidature;
use App\Models\Matching;
use App\Models\Notification;
use App\Models\Tunisie;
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
        $citoyenne = ($mission['type_mission'] ?? 'standard') === 'citoyenne';

        // Métier avancé · carte : ville de l'étudiant (profil par défaut), jamais son adresse exacte
        $profil = Matching::profil((int) $user['id']);
        $old = ['message' => '', 'prix_propose' => $citoyenne ? '0' : (string) (0 + $mission['budget']), 'ville' => Tunisie::cle($profil['ville'])];

        // Traitement du formulaire.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $message = input($_POST, 'message');   // pas d'erreur fatale si le champ arrive sous forme de tableau
            $ville   = input($_POST, 'ville');
            $old     = ['message' => $message, 'prix_propose' => input($_POST, 'prix_propose'), 'ville' => $ville];

            $prix = $citoyenne ? 0.0 : filter_var(           // mission citoyenne : bénévole, pas de prix
                $_POST['prix_propose'] ?? null,
                FILTER_VALIDATE_FLOAT
            );

            if (mb_strlen($message) < 10) {
                $erreur = 'Présentez-vous en au moins 10 caractères.';
            } elseif (!$citoyenne && ($prix === false || $prix <= 0 || $prix > 100000)) {
                $erreur = 'Veuillez saisir un prix valide.';
            } elseif ($ville !== '' && !isset(Tunisie::VILLES[$ville])) {
                $erreur = 'Choisissez votre ville dans la liste.';
            } else {
                try {
                    Candidature::create(
                        (int) $user['id'],
                        (int) $idMission,
                        $message,
                        (float) $prix,
                        $ville !== '' ? Tunisie::VILLES[$ville][0] : null
                    );
                    Notification::envoyer((int) $mission['id_client'], 'candidature',
                        $user['prenom'] . ' a postulé à « ' . $mission['titre'] . ' »' . ($citoyenne ? '' : ' (' . (0 + $prix) . ' TND)'),
                        'index.php?page=candidatures-recues');

                    header('Location: index.php?page=mes-candidatures&success=1');
                    exit;

                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        $erreur = 'Vous avez déjà postulé à cette mission.';
                    } else {
                        $erreur = 'Une erreur est survenue, réessayez plus tard.';
                    }
                }
            }
        }

        // Métier avancé · Google Maps : zone de la mission (≈ 1 km tant que la candidature n'est pas acceptée)
        $pointCarte = null;
        if (Lieu::aUnLieu($mission)) {
            autoriserService('cartes');
            $pointCarte = Lieu::point($mission, Lieu::acces($mission, currentUser()) ?? 'approx');
        }

        // Affichage de la vue.
        $this->renderFront('postuler', [
            'pointCarte' => $pointCarte,
            'cleCartes'  => googleMapsCle(),
            'mission'   => $mission,
            'erreur'    => $erreur,
            'idMission' => (int) $idMission,
            'old'       => $old,
            'citoyenne' => $citoyenne,
            'villes'    => Tunisie::listeVilles(),
            'match'     => Matching::score($mission, $profil),
        ]);
    }
}
