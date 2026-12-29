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
    'confidentialite'         => 'PageController@confidentialite',     // politique de confidentialité et cookies
    'deconnexion'             => 'AuthController@deconnexion',
    'mot-de-passe-oublie'     => 'AuthController@motDePasseOublie',
    'reinitialiser-mot-de-passe' => 'AuthController@reinitialiserMotDePasse',

    // ---------- Front office : membres connectés (Commun) ----------
    'profil'                  => 'UtilisateurController@profil',
    'mes-reclamations'        => 'ReclamationController@mesReclamations',
    'reclamation-form'        => 'ReclamationController@formulaire',
    'reclamation-piece'       => 'ReclamationController@piece',        // pièce jointe protégée (auteur ou admin)

    // ---------- Métiers avancés communs ----------
    'parametres'              => 'ParametresController',               // accessibilité, thème, langue, devise, sécurité
    'langue'                  => 'ParametresController@langue',        // bilingue français / anglais
    'mes-notifications'       => 'NotificationController@liste',
    'notifications-live'      => 'NotificationController@live',        // JSON : cloche en temps réel
    'notifications-lues'      => 'NotificationController@marquerLues', // JSON (POST)
    'captcha'                 => 'AuthController@captcha',             // détecteur d'humain (image)
    'double-authentification' => 'AuthController@doubleAuthentification',
    'cle-acces-options'       => 'CleAccesController@options',         // Face ID / empreinte (WebAuthn)
    'cle-acces-enregistrer'   => 'CleAccesController@enregistrer',
    'biometrie-options'       => 'CleAccesController@optionsVerification',
    'biometrie-verifier'      => 'CleAccesController@verifier',
    'visage-enregistrer'      => 'VisageController@enregistrer',     // Face ID par caméra (face-api)
    'visage-defi'             => 'VisageController@defi',
    'visage-verifier'         => 'VisageController@verifier',
    'messages'                => 'MessagerieController@liste',         // messagerie client ↔ étudiant
    'conversation'            => 'MessagerieController@fil',
    'messages-live'           => 'MessagerieController@live',          // JSON
    'message-envoyer'         => 'MessagerieController@envoyer',       // JSON (POST)
    'talents'                 => 'TalentController@annuaire',          // note de confiance des freelances
    'profil-etudiant'         => 'TalentController@profil',
    'assistant-message'       => 'AssistantController@message',        // JSON (POST) : chatbot
    'assistant-cv'            => 'AssistantController@cv',             // JSON (POST) : amélioration du CV
    'assistant-brouillon'     => 'AssistantController@brouillon',      // JSON (POST) : CV à partir du portfolio

    // ---------- P1 : Portfolio ----------
    'portfolio'               => 'PortfolioController@index',
    'ajouter-realisation'     => 'PortfolioController@formulaire',
    'verification-etudiant'   => 'VerificationController@formulaire',   // métier avancé : carte étudiante (OCR)
    'carte-etudiant'          => 'VerificationController@image',        // image protégée (propriétaire ou admin)

    // ---------- P2 : Missions ----------
    'missions'                => 'MissionController@liste',
    'publier-mission'         => 'MissionController@publier',
    'mes-missions'            => 'MissionController@mesMissions',
    'mahara-pass'             => 'MaharaPassController',             // passeport de compétences (chapeau de la navbar, QR code, NFC)
    'mahara-pass-reglage'     => 'MaharaPassController@reglage',     // activer, désactiver, changer le code
    'fichier-public'          => 'FichierPublicController',          // en ligne : images publiques rangées dans la base
    'missions-live'           => 'PageController@missionsLive',      // JSON : missions en direct (hero de l'accueil)
    'mission-lieu'            => 'MissionLieuController@voir',       // Google Maps : lieu de la mission + ma position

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
    'payer'                   => 'PayerController',
    'facture'                 => 'FactureController',
    'mes-paiements'           => 'MesPaiementsController',          // factures + demande de remboursement (client)
    'livrable'                => 'LivrableController@telecharger',  // preuve de livraison protégée
    'facture-pdf'             => 'FactureController@pdf',           // facture PDF téléchargeable
    'comparer-candidats'      => 'CandidaturesRecuesController@comparer', // comparaison pondérée des candidats d'une mission

    // ---------- P5 : Formations ----------
    'formations'              => 'FormationController@catalogue',
    'formation-detail'        => 'FormationController@detail',
    'formation-action'        => 'FormationAvanceeController@action',  // inscription, fin, forum (POST)
    'forum-fragment'          => 'FormationAvanceeController@fragment',
    'certificat'              => 'FormationAvanceeController@certificat',
    'verifier-certificat'     => 'FormationAvanceeController@verifier', // public : anti-fraude

    // ---------- Back office ----------
    'dashboard'               => 'AdminController@dashboard',
    'admin-live'              => 'AdminLiveController',                // métier avancé : tableau de bord en direct
    'admin-live-data'         => 'AdminLiveController@donnees',        // JSON
    'signin'                  => 'AuthController@signin',
    'admin-migrations'        => 'MigrationController',                // mise à jour de la base (métiers avancés)
    'admin-parametres'        => 'AdminParametresController@index',  // clé API Google Maps
    'admin-affichage'         => 'ParametresController@admin',       // thème, taille du texte, accessibilité (mêmes réglages que la page « parametres »)
    'admin-recherche'         => 'RechercheController',              // recherche globale (barre de l'en-tête)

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
    'admin-organismes'        => 'OrganismeController@liste',          // métier avancé : missions citoyennes
    'admin-mission-form'      => 'AdminController@missionForm',

    // ---------- Back office · P3 ----------
    'admin-entreprises'       => 'EntrepriseController@liste',
    'admin-entreprise-form'   => 'EntrepriseController@formulaire',
    'admin-offres'            => 'OffreController@adminListe',
    'admin-offre-form'        => 'OffreController@adminFormulaire',
    'admin-statistiques-recrutement' => 'OffreController@statistiques',

    // ---------- Back office : P4 ----------
    'admin-candidatures'      => 'AdminCandidaturesController',     // candidatures + leur paiement (jointure)
    'admin-paiements'         => 'AdminPaiementsController',
    'admin-paiement-form'     => 'AdminPaiementFormController',
    'admin-historique-candidatures' => 'AdminHistoriqueCandidaturesController',   // qui a changé quel statut, quand, pourquoi
    'admin-remboursements'    => 'AdminRemboursementsController',   // demandes des clients : accepter / refuser
    'admin-journal-securite'  => 'AdminLitigesController@journal',  // OTP, blocages, paiements en double évités

    // ---------- Back office : P5 : Formations ----------
    'admin-categories-formation'     => 'CategorieFormationController@liste',
    'admin-categorie-formation-form' => 'CategorieFormationController@formulaire',
    'admin-formations'               => 'FormationController@liste',
    'admin-formation-form'           => 'FormationController@formulaire',
];
