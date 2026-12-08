<?php
/**
 * Table de routage : clé de page (index.php?page=...) => contrôleur à appeler.
 *   'NomController'          -> NomController::index()
 *   'NomController@methode'  -> NomController::methode()
 */
return [

    // ---------- Front office : pages publiques ----------
    'accueil'                 => 'PageController@accueil',
    'connexion'               => 'AuthController@connexion',
    'inscription'             => 'AuthController@inscription',
    'deconnexion'             => 'AuthController@deconnexion',
    'mot-de-passe-oublie'     => 'AuthController@motDePasseOublie',
    'reinitialiser-mot-de-passe' => 'AuthController@reinitialiserMotDePasse',

    // ---------- Front office : membres connectés (Commun) ----------
    'profil'                  => 'UtilisateurController@profil',
    'email-verification-demander' => 'EmailVerificationController@demander',
    'verifier-email'          => 'EmailVerificationController@confirmer',
    'mes-reclamations'        => 'ReclamationController@mesReclamations',
    'services'                => 'ServiceController@liste',
    'service-detail'          => 'ServiceController@detail',
    'mes-services'            => 'ServiceController@mesServices',
    'service-form'            => 'ServiceController@formulaire',
    'reclamation-form'        => 'ReclamationController@formulaire',
    'notifications'            => 'NotificationController@index',
    'mes-commandes'            => 'CommandeController@mesCommandes',
    'messages-commande'         => 'CommandeController@messages',
    'notifications-count'      => 'NotificationController@count',
    'remboursements'           => 'RemboursementController@index',
    'remboursement-document'   => 'RemboursementController@document',
    'commande-livrer'          => 'CommandeController@livrer',
    'commande-valider'         => 'CommandeController@valider',
    'commande-noter'           => 'CommandeController@noter',
    'commande-document'        => 'CommandeController@document',
    'security-camera'           => 'SecurityController@enregistrerPhoto',

    // ---------- P1 : Portfolio ----------
    'portfolio'               => 'PortfolioController@index',
    'ajouter-realisation'     => 'PortfolioController@formulaire',
    'verification-etudiant'   => 'VerificationController@formulaire',   // métier avancé : carte étudiante (OCR)
    'carte-etudiant'          => 'VerificationController@image',        // image protégée (propriétaire ou admin)

    // ---------- P2 : Missions ----------
    'missions'                => 'MissionController@liste',
    'publier-mission'         => 'MissionController@publier',
    'mes-missions'            => 'MissionController@mesMissions',

    // ---------- P3 · Recrutement ----------
    'offres'                  => 'OffreController@liste',
    'offre-detail'            => 'OffreController@detail',
    'entreprise'              => 'EntrepriseController@fiche',
    'mon-entreprise'          => 'EntrepriseController@monEntreprise',
    'publier-offre'           => 'OffreController@formulaire',

    // ---------- P4 : Candidatures et paiements ----------
    'postuler'                => 'PostulerController',
    'mes-candidatures'        => 'MesCandidaturesController',
    'candidatures-recues'     => 'CandidaturesRecuesController',
    'comparer-candidats'       => 'CandidaturesRecuesController@comparer',
    'payer'                   => 'PayerController',
    'facture'                 => 'FactureController',
    'facture-pdf'             => 'FactureController@pdf',
    'mes-factures'             => 'FactureController@liste',

    // ---------- P5 : Formations ----------
    'formations'              => 'FormationController@catalogue',
    'formation-detail'        => 'FormationController@detail',

    // ---------- Back office ----------
    'dashboard'               => 'AdminController@dashboard',
    'signin'                  => 'AuthController@signin',

    // ---------- Back office : Commun ----------
    'admin-utilisateurs'      => 'UtilisateurController@liste',
    'admin-utilisateur-form'  => 'UtilisateurController@formulaire',
    'admin-reclamations'      => 'ReclamationController@liste',
    'admin-reclamation-form'  => 'ReclamationController@traitement',

    // ---------- Back office : P1 ----------
    'admin-competences'       => 'AdminController@competences',
    'admin-competence-form'   => 'AdminController@competenceForm',
    'admin-realisations'      => 'AdminController@realisations',
    'admin-realisation-form'  => 'AdminController@realisationForm',
    'admin-verifications'     => 'VerificationController@liste',
    'admin-verification-form' => 'VerificationController@traitement',

    // ---------- Back office : P2 ----------
    'admin-categories'        => 'AdminController@categories',
    'admin-categorie-form'    => 'AdminController@categorieForm',
    'admin-missions'          => 'AdminController@missions',
    'admin-mission-form'      => 'AdminController@missionForm',

    // ---------- Back office · P3 ----------
    'admin-entreprises'       => 'EntrepriseController@liste',
    'admin-entreprise-form'   => 'EntrepriseController@formulaire',
    'admin-offres'            => 'OffreController@adminListe',
    'admin-offre-form'        => 'OffreController@adminFormulaire',
    'admin-statistiques-recrutement' => 'OffreController@statistiques',

    // ---------- Back office : P4 ----------
    'admin-paiements'         => 'AdminPaiementsController',
    'admin-historique-candidatures' => 'AdminController@historiqueCandidatures',
    'admin-paiement-form'     => 'AdminPaiementFormController',
    'admin-commandes'         => 'AdminCommandesController@index',
    'admin-remboursements'    => 'AdminRemboursementsController@index',
    'admin-factures'          => 'AdminFacturesController@index',
    'admin-facture-pdf'       => 'FactureController@adminPdf',
    'admin-commissions'       => 'AdminCommissionController@index',
    'admin-scores-candidats'  => 'AdminScoresController@index',
    'admin-services'          => 'AdminServicesController@index',
    'admin-securite'          => 'SecurityController@liste',
    'admin-securite-detail'   => 'SecurityController@detail',
    'admin-securite-image'    => 'SecurityController@image',
    'admin-securite-traiter'  => 'SecurityController@traiter',
    'admin-securite-supprimer-image' => 'SecurityController@supprimerImage',

    // ---------- Back office : P5 : Formations ----------
    'admin-categories-formation'     => 'CategorieFormationController@liste',
    'admin-categorie-formation-form' => 'CategorieFormationController@formulaire',
    'admin-formations'               => 'FormationController@liste',
    'admin-formation-form'           => 'FormationController@formulaire',
];
