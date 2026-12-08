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
        $historiques = Candidature::historiquesPourCandidatures(
            array_column($candidatures, 'id_candidature')
        );
        $stmt=$this->db->prepare("SELECT COALESCE(SUM(CASE WHEN p.statut='libere' THEN p.montant_net_etudiant ELSE 0 END),0) AS verse,COALESCE(SUM(CASE WHEN p.statut='bloque' THEN p.montant_net_etudiant ELSE 0 END),0) AS attente,COALESCE(SUM(CASE WHEN p.statut IN ('bloque','libere') THEN p.montant_commission ELSE 0 END),0) AS commissions FROM paiement p JOIN candidature c ON c.id_candidature=p.id_candidature WHERE c.id_etudiant=:student AND p.mode_test=0");$stmt->execute(['student'=>$user['id']]);$revenus=$stmt->fetch(\PDO::FETCH_ASSOC);
        $flash = takeFlash();

        $this->renderFront('mes-candidatures', compact(
            'candidatures',
            'historiques',
            'revenus',
            'message',
            'flash'
        ));
    }
}
