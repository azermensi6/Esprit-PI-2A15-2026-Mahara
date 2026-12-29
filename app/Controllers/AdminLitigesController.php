<?php

namespace App\Controllers;

use App\Models\JournalSecurite;
use App\Models\Litige;
use App\Models\Livrable;

/**
 * Back office · P4 : séquestre (escrow).
 *   - admin-litiges          : litiges client ↔ étudiant ; l'admin libère le paiement ou rembourse le client (décision motivée).
 *   - admin-journal-securite : journal des événements de sécurité du paiement (OTP, blocages, doublons).
 */
class AdminLitigesController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $this->page  = 'admin-litiges';
        $this->title = 'Litiges (séquestre) | Mahara Admin';

        $statut = input($_GET, 'statut');
        $statut = isset(Litige::STATUTS[$statut]) ? $statut : '';

        $erreur = null;
        $idEnErreur = 0;
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['decision'])) {
            $this->verifierCsrf();
            $idEnErreur = (int) filter_input(INPUT_POST, 'id_litige', FILTER_VALIDATE_INT);
            $decision   = input($_POST, 'decision');
            $erreur = Litige::trancher($idEnErreur, (int) $_SESSION['user_id'], $decision, input($_POST, 'explication'));
            if ($erreur === null) {
                setFlash('success', $decision === 'en_faveur_etudiant'
                    ? 'Litige tranché : le paiement a été libéré à l\'étudiant.'
                    : 'Litige tranché : le client est remboursé et la mission annulée.');
                $this->redirect('admin-litiges', $statut !== '' ? ['statut' => $statut] : []);
            }
        }

        $litiges = Litige::adminListe($statut);
        $livrables = Livrable::pourCandidatures(array_column($litiges ?? [], 'id_candidature'));   // preuve de livraison à examiner

        $this->render('litiges', [
            'litiges'          => $litiges ?? [],
            'livrables'        => $livrables,
            'tableAbsente'     => $litiges === null,
            'compteurs'        => Litige::compteurs(),
            'statuts'          => Litige::STATUTS,
            'motifs'           => Litige::MOTIFS,
            'statut'           => $statut,
            'erreur'           => $erreur,
            'idEnErreur'       => $erreur !== null ? $idEnErreur : 0,
            'explicationSaisie'=> $erreur !== null ? input($_POST, 'explication') : '',
            'flash'            => takeFlash(),
        ]);
    }

    public function journal(): void
    {
        $this->requireAdmin();
        $this->page  = 'admin-journal-securite';
        $this->title = 'Journal de sécurité | Mahara Admin';

        $niveau = input($_GET, 'niveau');
        $type   = input($_GET, 'type');
        $evenements = JournalSecurite::liste($niveau, $type);

        $this->render('journal-securite', [
            'evenements'   => $evenements ?? [],
            'tableAbsente' => $evenements === null,
            'compteurs'    => JournalSecurite::compteurs24h(),
            'niveaux'      => JournalSecurite::NIVEAUX,
            'types'        => JournalSecurite::TYPES,
            'niveau'       => isset(JournalSecurite::NIVEAUX[$niveau]) ? $niveau : '',
            'type'         => isset(JournalSecurite::TYPES[$type]) ? $type : '',
        ]);
    }
}
