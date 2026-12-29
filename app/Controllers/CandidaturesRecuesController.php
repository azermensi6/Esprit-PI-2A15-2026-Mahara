<?php

namespace App\Controllers;

use App\Models\Candidature;
use App\Models\ComparaisonCandidats;
use App\Models\Confiance;
use App\Models\Historique;
use App\Models\Livrable;
use App\Models\Matching;
use App\Models\TachesAuto;
use App\Models\Tunisie;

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

        $flash   = takeFlash();                           // message laissé par une redirection (ex : comparaison)
        $message = $flash['message'] ?? null;
        $succes  = ($flash['type'] ?? '') === 'success';
        TachesAuto::lancerSiNecessaire();                  // métier avancé : réclamations automatiques (délais dépassés)

        // Métiers avancés : confirmer une livraison, valider une participation citoyenne, laisser un avis
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_avancee']) && $user['role'] === 'client') {
            $this->verifierCsrf();
            $id = (int) filter_input(INPUT_POST, 'id_candidature', FILTER_VALIDATE_INT);
            $message = match (input($_POST, 'action_avancee')) {
                'confirmer' => ($succes = Candidature::confirmerLivraison($id, (int) $user['id']))
                    ? 'Livraison confirmée : le paiement a été versé à l\'étudiant. Vous pouvez maintenant laisser un avis.'
                    : 'Impossible de confirmer cette livraison.',
                'participation' => ($succes = Candidature::validerParticipation($id, (int) $user['id']))
                    ? 'Participation validée : l\'étudiant reçoit ses points citoyens.'
                    : 'Impossible de valider cette participation.',
                'avis' => ($succes = ($erreur = Confiance::noter($id, (int) $user['id'], (int) input($_POST, 'note'), input($_POST, 'commentaire'))) === null)
                    ? 'Merci ! Votre avis a été enregistré.'
                    : $erreur,
                default => 'Action inconnue.',
            };
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST'
            && isset($_POST['changer_statut'])) {
            $this->verifierCsrf();

            $id = filter_input(INPUT_POST, 'id_candidature', FILTER_VALIDATE_INT);
            $statut = $_POST['statut'] ?? '';
            $motif = input($_POST, 'motif');                // P4 · motif du refus (facultatif, 500 caractères maximum)

            if (mb_strlen($motif) > 500) {
                $message = 'Le motif ne doit pas dépasser 500 caractères.';
            } elseif ($id && $user['role'] === 'client'
                && Candidature::changerStatut($id, (int) $user['id'], $statut, $statut === 'refusee' ? $motif : null)) {
                $succes  = true;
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

        // Métiers avancés : note de confiance, score de matching et distance de chaque candidat
        $confiance = [];
        $matching  = [];
        $profilsMatching = [];
        foreach (array_unique(array_column($candidatures, 'id_etudiant')) as $idEtudiant) {
            $confiance[$idEtudiant] = Confiance::pour((int) $idEtudiant);
            $profilsMatching[$idEtudiant] = Matching::profil((int) $idEtudiant);
        }
        foreach ($candidatures as $c) {
            $p = $profilsMatching[$c['id_etudiant']];
            if ($c['ville_etudiant']) {
                $p['ville'] = $c['ville_etudiant'];           // ville indiquée en postulant
            }
            $matching[$c['id_candidature']] = Matching::score(
                ['id_categorie' => $c['id_categorie'], 'categorie' => $c['categorie'], 'ville' => $c['ville_mission'], 'urgente' => 0], $p);
        }
        $idClient = (int) $user['id'];

        // P4 · historique et preuve de livraison de chaque candidature reçue
        $ids         = array_column($candidatures, 'id_candidature');
        $historiques = Historique::pourCandidatures($ids);
        $livrables   = Livrable::pourCandidatures($ids);

        // P4 · comparaison : nombre de candidatures comparables (non refusées) par mission
        $comparables = [];
        foreach ($candidatures as $c) {
            if ($c['statut'] !== 'refusee') {
                $comparables[$c['id_mission']] = ($comparables[$c['id_mission']] ?? 0) + 1;
            }
        }

        $this->renderFront('candidatures-recues', compact(
            'comparables',
            'historiques',
            'livrables',
            'candidatures',
            'profils',
            'succes',
            'message',
            'confiance',
            'matching',
            'idClient'
        ));
    }

    /**
     * P4 · Comparaison automatique des candidats d'une mission (index.php?page=comparer-candidats&id_mission=5).
     * Score pondéré par critère ; le client peut ajuster les poids (gardés en session).
     */
    public function comparer(): void
    {
        $idMission = (int) filter_input(INPUT_GET, 'id_mission', FILTER_VALIDATE_INT);
        $this->requireFrontRole(['client'], 'comparer-candidats', $idMission > 0 ? ['id_mission' => $idMission] : []);
        $idClient = (int) $_SESSION['user_id'];

        // Uniquement les candidatures des missions du client connecté (la requête filtre sur m.id_client)
        $candidatures = array_values(array_filter(
            Candidature::candidaturesRecues($idClient),
            fn($c) => (int) $c['id_mission'] === $idMission && $c['statut'] !== 'refusee'
        ));
        if ($candidatures === []) {
            setFlash('danger', 'Aucune candidature à comparer pour cette mission.');
            $this->redirect('candidatures-recues');
        }

        $erreurPoids = null;
        if (isset($_GET['reinitialiser'])) {
            unset($_SESSION['poids_comparaison']);
        } elseif (isset($_GET['poids_adequation'])) {
            $poids = ComparaisonCandidats::lirePoids($_GET);
            if ($poids === null) {
                $erreurPoids = 'Chaque poids doit être un nombre entier entre 0 et 100, et au moins un critère doit compter.';
            } else {
                $_SESSION['poids_comparaison'] = $poids;
            }
        }
        $poids = $_SESSION['poids_comparaison'] ?? ComparaisonCandidats::poidsParDefaut();

        $classement = ComparaisonCandidats::comparer($candidatures, $poids);

        $this->renderFront('comparaison-candidats', [
            'mission'     => $candidatures[0],
            'classement'  => $classement,
            'poids'       => $poids,
            'criteres'    => ComparaisonCandidats::CRITERES,
            'erreurPoids' => $erreurPoids,
        ]);
    }
}