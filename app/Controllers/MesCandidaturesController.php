<?php

namespace App\Controllers;

use App\Models\Candidature;
use App\Models\Historique;
use App\Models\Livrable;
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
        $succes  = false;
        TachesAuto::lancerSiNecessaire();                  // métier avancé : réclamations automatiques (délais dépassés)

        // Métier avancé : l'étudiant déclare la mission livrée (démarre le délai de confirmation du client)
        // P4 · avec une preuve de livraison : description obligatoire + fichier facultatif (PDF, image ou ZIP)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['livrer'])) {
            $this->verifierCsrf();
            $id = (int) filter_input(INPUT_POST, 'id_candidature', FILTER_VALIDATE_INT);
            $description = input($_POST, 'description_livraison');
            $longueur = mb_strlen($description);

            if ($longueur < 10 || $longueur > 1000) {
                $message = 'Décrivez ce que vous avez livré en 10 à 1000 caractères (lien, contenu du travail…).';
            } else {
                [$fichier, $nomOriginal, $erreurFichier] = Livrable::recevoirFichier($_FILES['fichier_livraison'] ?? null);
                if ($erreurFichier !== null) {
                    $message = $erreurFichier;
                } elseif (Candidature::livrer($id, (int) $user['id'])) {
                    if (!Livrable::enregistrer($id, $description, $fichier, $nomOriginal)) {
                        Livrable::supprimerFichier($fichier);      // base pas encore mise à jour : la livraison reste valable
                    }
                    $succes  = true;
                    $message = 'Mission déclarée livrée : le client a ' . TachesAuto::DELAI_CONFIRMATION_JOURS . ' jours pour confirmer et libérer votre paiement.';
                } else {
                    Livrable::supprimerFichier($fichier);
                    $message = 'Impossible : la mission doit être acceptée et payée (paiement bloqué chez Mahara).';
                }
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST'
            && isset($_POST['retirer'])) {
            $this->verifierCsrf();

            $id = filter_input(INPUT_POST, 'id_candidature', FILTER_VALIDATE_INT);

            if ($id && Candidature::retirer($id, (int) $user['id'])) {
                $succes  = true;
                $message = 'Candidature retirée avec succès.';
            } else {
                $message = 'Impossible de retirer cette candidature.';
            }
        }

        $candidatures = Candidature::mesCandidatures((int) $user['id']);

        // P4 · historique et livrable de chaque candidature (uniquement celles de l'étudiant connecté)
        $ids         = array_column($candidatures, 'id_candidature');
        $historiques = Historique::pourCandidatures($ids);
        $livrables   = Livrable::pourCandidatures($ids);

        $this->renderFront('mes-candidatures', compact(
            'candidatures',
            'message',
            'succes',
            'historiques',
            'livrables'
        ));
    }
}