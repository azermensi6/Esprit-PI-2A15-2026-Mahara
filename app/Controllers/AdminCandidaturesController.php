<?php

namespace App\Controllers;

use App\Models\Candidature;
use App\Models\Livrable;
use App\Models\Paiement;

/**
 * Back office · P4 : liste des candidatures et de leur paiement.
 * Jointure du module : candidature 1 ---- 0,1 paiement (paiement.id_candidature -> candidature).
 * Une candidature acceptée sans paiement peut être payée depuis cette page (lien vers le formulaire).
 */
class AdminCandidaturesController extends Controller
{
    /** Filtres proposés : statuts de candidature + « acceptées sans paiement » */
    public const FILTRES = Candidature::STATUTS + ['sans_paiement' => 'Acceptées, sans paiement'];

    public function index(): void
    {
        $this->requireAdmin();
        $this->page  = 'admin-candidatures';
        $this->title = 'Candidatures | Mahara Admin';

        $filtre = input($_GET, 'filtre');
        $filtre = isset(self::FILTRES[$filtre]) ? $filtre : '';

        $candidatures = Candidature::allWithPaiement($filtre);

        $this->render('candidatures', [
            'candidatures'     => $candidatures,
            'livrables'        => Livrable::pourCandidatures(array_column($candidatures, 'id_candidature')),   // P4 · preuves de livraison
            'compteurs'        => Candidature::compteurs(),
            'filtres'          => self::FILTRES,
            'filtre'           => $filtre,
            'statuts'          => Candidature::STATUTS,
            'statutsPaiement'  => Paiement::STATUTS,
            'flash'            => takeFlash(),
        ]);
    }
}
