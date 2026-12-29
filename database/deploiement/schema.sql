-- Structure et listes de référence de Mahara (généré depuis la base locale, sans aucune donnée personnelle)
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE `avis` (
  `id_avis` int(11) NOT NULL AUTO_INCREMENT,
  `note` tinyint(3) unsigned NOT NULL,
  `commentaire` varchar(500) DEFAULT NULL,
  `date_avis` datetime DEFAULT current_timestamp(),
  `id_candidature` int(11) NOT NULL,
  PRIMARY KEY (`id_avis`),
  UNIQUE KEY `id_candidature` (`id_candidature`),
  CONSTRAINT `avis_ibfk_1` FOREIGN KEY (`id_candidature`) REFERENCES `candidature` (`id_candidature`) ON DELETE CASCADE,
  CONSTRAINT `chk_avis_note` CHECK (`note` between 1 and 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `candidature` (
  `id_candidature` int(11) NOT NULL AUTO_INCREMENT,
  `message` text DEFAULT NULL,
  `prix_propose` decimal(10,2) DEFAULT NULL,
  `statut` enum('en_attente','acceptee','refusee','livree','annulee') NOT NULL DEFAULT 'en_attente',
  `date_candidature` datetime DEFAULT current_timestamp(),
  `id_etudiant` int(11) NOT NULL,
  `id_mission` int(11) NOT NULL,
  `ville_etudiant` varchar(60) DEFAULT NULL,
  `date_acceptation` datetime DEFAULT NULL,
  `date_livraison` datetime DEFAULT NULL,
  `date_limite` datetime DEFAULT NULL,
  `rappel_echeance` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_candidature`),
  UNIQUE KEY `id_etudiant` (`id_etudiant`,`id_mission`),
  KEY `id_mission` (`id_mission`),
  CONSTRAINT `candidature_ibfk_1` FOREIGN KEY (`id_etudiant`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE,
  CONSTRAINT `candidature_ibfk_2` FOREIGN KEY (`id_mission`) REFERENCES `mission` (`id_mission`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `categorie` (
  `id_categorie` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(60) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_categorie`),
  UNIQUE KEY `nom` (`nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `categorie_competence` (
  `id_categorie` int(11) NOT NULL,
  `id_competence` int(11) NOT NULL,
  PRIMARY KEY (`id_categorie`,`id_competence`),
  KEY `id_competence` (`id_competence`),
  CONSTRAINT `categorie_competence_ibfk_1` FOREIGN KEY (`id_categorie`) REFERENCES `categorie` (`id_categorie`) ON DELETE CASCADE,
  CONSTRAINT `categorie_competence_ibfk_2` FOREIGN KEY (`id_competence`) REFERENCES `competence` (`id_competence`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `categorie_formation` (
  `id_categorie_formation` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(80) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_categorie_formation`),
  UNIQUE KEY `nom` (`nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `cle_acces` (
  `id_cle` int(11) NOT NULL AUTO_INCREMENT,
  `credential_id` varchar(255) NOT NULL,
  `cle_publique` text NOT NULL,
  `compteur` int(10) unsigned NOT NULL DEFAULT 0,
  `nom` varchar(60) NOT NULL DEFAULT 'Mon appareil',
  `date_creation` datetime DEFAULT current_timestamp(),
  `id_utilisateur` int(11) NOT NULL,
  PRIMARY KEY (`id_cle`),
  UNIQUE KEY `credential_id` (`credential_id`),
  KEY `id_utilisateur` (`id_utilisateur`),
  CONSTRAINT `cle_acces_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `commande` (
  `id_commande` int(11) NOT NULL AUTO_INCREMENT,
  `id_candidature` int(11) NOT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_limite` datetime NOT NULL,
  `date_livraison` datetime DEFAULT NULL,
  `statut` enum('attente_paiement','paiement_test','paiement_confirme','fonds_reserves','livraison_attente','validation_client','livraison_validee','fonds_liberes','litige','remboursement') NOT NULL DEFAULT 'attente_paiement',
  `rappel_echeance_envoye` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_commande`),
  UNIQUE KEY `uq_commande_candidature` (`id_candidature`),
  KEY `idx_commande_delai` (`statut`,`date_limite`,`date_livraison`),
  CONSTRAINT `fk_commande_candidature` FOREIGN KEY (`id_candidature`) REFERENCES `candidature` (`id_candidature`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `competence` (
  `id_competence` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(60) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_competence`),
  UNIQUE KEY `nom` (`nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `echec_connexion` (
  `id_echec` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empreinte_email` char(64) NOT NULL,
  `empreinte_source` char(64) NOT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_echec`),
  KEY `idx_echec_email_date` (`empreinte_email`,`date_creation`),
  KEY `idx_echec_source_date` (`empreinte_source`,`date_creation`),
  KEY `idx_echec_date` (`date_creation`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `entreprise` (
  `id_entreprise` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `secteur` varchar(60) DEFAULT NULL,
  `ville` varchar(60) DEFAULT NULL,
  `site_web` varchar(255) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `statut` enum('en_attente','verifiee','refusee') NOT NULL DEFAULT 'en_attente',
  `id_recruteur` int(11) NOT NULL,
  PRIMARY KEY (`id_entreprise`),
  KEY `id_recruteur` (`id_recruteur`),
  CONSTRAINT `entreprise_ibfk_1` FOREIGN KEY (`id_recruteur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `escrow_test` (
  `id_escrow` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_paiement` int(11) NOT NULL,
  `statut` enum('paiement_test','livraison_soumise','validation_client','liberation_simulee') NOT NULL DEFAULT 'paiement_test',
  `montant_test` decimal(10,2) NOT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_modification` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_escrow`),
  UNIQUE KEY `uq_escrow_test_paiement` (`id_paiement`),
  KEY `idx_escrow_test_statut_date` (`statut`,`date_modification`),
  CONSTRAINT `fk_escrow_test_paiement` FOREIGN KEY (`id_paiement`) REFERENCES `paiement` (`id_paiement`),
  CONSTRAINT `chk_escrow_test_montant` CHECK (`montant_test` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `evaluation` (
  `id_evaluation` int(11) NOT NULL AUTO_INCREMENT,
  `id_commande` int(11) NOT NULL,
  `id_client` int(11) NOT NULL,
  `id_etudiant` int(11) NOT NULL,
  `note` tinyint(3) unsigned NOT NULL,
  `commentaire` varchar(1000) DEFAULT NULL,
  `date_evaluation` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_evaluation`),
  UNIQUE KEY `uq_evaluation_commande` (`id_commande`),
  KEY `idx_evaluation_etudiant` (`id_etudiant`,`date_evaluation`),
  KEY `fk_evaluation_client` (`id_client`),
  CONSTRAINT `fk_evaluation_client` FOREIGN KEY (`id_client`) REFERENCES `utilisateur` (`id_utilisateur`),
  CONSTRAINT `fk_evaluation_commande` FOREIGN KEY (`id_commande`) REFERENCES `commande` (`id_commande`) ON DELETE CASCADE,
  CONSTRAINT `fk_evaluation_etudiant` FOREIGN KEY (`id_etudiant`) REFERENCES `utilisateur` (`id_utilisateur`),
  CONSTRAINT `chk_evaluation_note` CHECK (`note` between 1 and 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `evenement_securite` (
  `id_evenement` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_utilisateur` int(11) NOT NULL,
  `id_otp` bigint(20) unsigned DEFAULT NULL,
  `categorie` varchar(50) NOT NULL,
  `echecs_otp` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `detail` varchar(500) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `consentement_image` tinyint(1) NOT NULL DEFAULT 0,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_retention_fin` datetime NOT NULL,
  `date_image_recue` datetime DEFAULT NULL,
  `statut_traitement` enum('nouveau','traite') NOT NULL DEFAULT 'nouveau',
  `id_admin_traitement` int(11) DEFAULT NULL,
  `date_traitement` datetime DEFAULT NULL,
  PRIMARY KEY (`id_evenement`),
  KEY `idx_securite_date` (`date_creation`),
  KEY `idx_securite_user` (`id_utilisateur`,`date_creation`),
  KEY `fk_securite_otp` (`id_otp`),
  KEY `idx_securite_traitement` (`statut_traitement`,`date_image_recue`),
  KEY `fk_securite_admin_traitement` (`id_admin_traitement`),
  CONSTRAINT `fk_securite_admin_traitement` FOREIGN KEY (`id_admin_traitement`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL,
  CONSTRAINT `fk_securite_otp` FOREIGN KEY (`id_otp`) REFERENCES `verification_otp_paiement` (`id_otp`) ON DELETE SET NULL,
  CONSTRAINT `fk_securite_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `facture` (
  `id_facture` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_paiement` int(11) NOT NULL,
  `numero_facture` varchar(32) NOT NULL,
  `id_client` int(11) NOT NULL,
  `nom_client` varchar(50) NOT NULL,
  `prenom_client` varchar(50) NOT NULL,
  `nom_entreprise` varchar(150) DEFAULT NULL,
  `email_client` varchar(100) NOT NULL,
  `nom_etudiant` varchar(50) NOT NULL,
  `prenom_etudiant` varchar(50) NOT NULL,
  `email_etudiant` varchar(100) NOT NULL,
  `prestation` varchar(120) NOT NULL,
  `prix_etudiant` decimal(10,2) NOT NULL,
  `taux_commission` decimal(5,2) NOT NULL,
  `montant_commission` decimal(10,2) NOT NULL,
  `montant_final` decimal(10,2) NOT NULL,
  `date_paiement` datetime NOT NULL,
  `reference_transaction` varchar(100) NOT NULL,
  `id_prestataire` varchar(190) NOT NULL,
  `statut_paiement` varchar(30) NOT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_facture`),
  UNIQUE KEY `uq_facture_paiement` (`id_paiement`),
  UNIQUE KEY `uq_facture_numero` (`numero_facture`),
  KEY `idx_facture_client_date` (`id_client`,`date_paiement`),
  CONSTRAINT `fk_facture_client` FOREIGN KEY (`id_client`) REFERENCES `utilisateur` (`id_utilisateur`),
  CONSTRAINT `fk_facture_paiement` FOREIGN KEY (`id_paiement`) REFERENCES `paiement` (`id_paiement`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `formation` (
  `id_formation` int(11) NOT NULL AUTO_INCREMENT,
  `titre` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `niveau` enum('debutant','intermediaire','avance') NOT NULL DEFAULT 'debutant',
  `duree_heures` int(11) NOT NULL,
  `mode` enum('en_ligne','presentiel','hybride') NOT NULL DEFAULT 'en_ligne',
  `prix` decimal(10,2) NOT NULL DEFAULT 0.00,
  `date_debut` date DEFAULT NULL,
  `date_creation` datetime DEFAULT current_timestamp(),
  `id_categorie_formation` int(11) NOT NULL,
  PRIMARY KEY (`id_formation`),
  KEY `id_categorie_formation` (`id_categorie_formation`),
  CONSTRAINT `formation_ibfk_1` FOREIGN KEY (`id_categorie_formation`) REFERENCES `categorie_formation` (`id_categorie_formation`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `forum_message` (
  `id_forum` int(11) NOT NULL AUTO_INCREMENT,
  `contenu` text NOT NULL,
  `date_envoi` datetime DEFAULT current_timestamp(),
  `id_formation` int(11) NOT NULL,
  `id_utilisateur` int(11) NOT NULL,
  `id_parent` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_forum`),
  KEY `idx_forum_formation` (`id_formation`,`id_forum`),
  KEY `id_utilisateur` (`id_utilisateur`),
  KEY `id_parent` (`id_parent`),
  CONSTRAINT `forum_message_ibfk_1` FOREIGN KEY (`id_formation`) REFERENCES `formation` (`id_formation`) ON DELETE CASCADE,
  CONSTRAINT `forum_message_ibfk_2` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE,
  CONSTRAINT `forum_message_ibfk_3` FOREIGN KEY (`id_parent`) REFERENCES `forum_message` (`id_forum`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `historique_candidature` (
  `id_historique` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_candidature` int(11) NOT NULL,
  `ancien_statut` varchar(30) DEFAULT NULL,
  `nouveau_statut` varchar(30) NOT NULL,
  `date_action` datetime NOT NULL DEFAULT current_timestamp(),
  `id_acteur` int(11) DEFAULT NULL,
  `raison` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id_historique`),
  KEY `fk_historique_acteur` (`id_acteur`),
  KEY `idx_historique_candidature_date` (`id_candidature`,`date_action`),
  CONSTRAINT `fk_historique_acteur` FOREIGN KEY (`id_acteur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL,
  CONSTRAINT `fk_historique_candidature` FOREIGN KEY (`id_candidature`) REFERENCES `candidature` (`id_candidature`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `historique_escrow_test` (
  `id_historique` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_escrow` bigint(20) unsigned NOT NULL,
  `ancien_statut` varchar(32) DEFAULT NULL,
  `nouveau_statut` varchar(32) NOT NULL,
  `id_acteur` int(11) DEFAULT NULL,
  `raison` varchar(500) NOT NULL,
  `date_action` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_historique`),
  KEY `idx_historique_escrow_date` (`id_escrow`,`date_action`,`id_historique`),
  KEY `fk_historique_escrow_acteur` (`id_acteur`),
  CONSTRAINT `fk_historique_escrow` FOREIGN KEY (`id_escrow`) REFERENCES `escrow_test` (`id_escrow`),
  CONSTRAINT `fk_historique_escrow_acteur` FOREIGN KEY (`id_acteur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `historique_paiement` (
  `id_historique` int(11) NOT NULL AUTO_INCREMENT,
  `ancien_statut` varchar(20) DEFAULT NULL,
  `nouveau_statut` varchar(20) NOT NULL,
  `raison` varchar(500) DEFAULT NULL,
  `date_action` datetime DEFAULT current_timestamp(),
  `id_paiement` int(11) NOT NULL,
  `id_acteur` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_historique`),
  KEY `idx_historique_paiement` (`id_paiement`,`id_historique`),
  KEY `id_acteur` (`id_acteur`),
  CONSTRAINT `historique_paiement_ibfk_1` FOREIGN KEY (`id_paiement`) REFERENCES `paiement` (`id_paiement`) ON DELETE CASCADE,
  CONSTRAINT `historique_paiement_ibfk_2` FOREIGN KEY (`id_acteur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `historique_remboursement` (
  `id_historique` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_remboursement` int(11) NOT NULL,
  `ancien_statut` varchar(20) DEFAULT NULL,
  `nouveau_statut` varchar(20) NOT NULL,
  `id_acteur` int(11) DEFAULT NULL,
  `raison` varchar(1000) DEFAULT NULL,
  `date_action` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_historique`),
  KEY `idx_historique_remboursement` (`id_remboursement`,`date_action`),
  KEY `fk_historique_remboursement_acteur` (`id_acteur`),
  CONSTRAINT `fk_historique_remboursement` FOREIGN KEY (`id_remboursement`) REFERENCES `remboursement` (`id_remboursement`) ON DELETE CASCADE,
  CONSTRAINT `fk_historique_remboursement_acteur` FOREIGN KEY (`id_acteur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `inscription_formation` (
  `id_inscription` int(11) NOT NULL AUTO_INCREMENT,
  `statut` enum('en_cours','terminee') NOT NULL DEFAULT 'en_cours',
  `date_inscription` datetime DEFAULT current_timestamp(),
  `date_fin` datetime DEFAULT NULL,
  `code_certificat` char(12) DEFAULT NULL,
  `id_formation` int(11) NOT NULL,
  `id_etudiant` int(11) NOT NULL,
  PRIMARY KEY (`id_inscription`),
  UNIQUE KEY `id_formation` (`id_formation`,`id_etudiant`),
  UNIQUE KEY `code_certificat` (`code_certificat`),
  KEY `id_etudiant` (`id_etudiant`),
  CONSTRAINT `inscription_formation_ibfk_1` FOREIGN KEY (`id_formation`) REFERENCES `formation` (`id_formation`) ON DELETE CASCADE,
  CONSTRAINT `inscription_formation_ibfk_2` FOREIGN KEY (`id_etudiant`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `journal_securite` (
  `id_evenement` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(40) NOT NULL,
  `niveau` enum('info','alerte','critique') NOT NULL DEFAULT 'info',
  `details` varchar(500) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `date_evenement` datetime DEFAULT current_timestamp(),
  `id_utilisateur` int(11) DEFAULT NULL,
  `id_candidature` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_evenement`),
  KEY `idx_journal_date` (`date_evenement`),
  KEY `idx_journal_type` (`type`,`date_evenement`),
  KEY `id_utilisateur` (`id_utilisateur`),
  KEY `id_candidature` (`id_candidature`),
  CONSTRAINT `journal_securite_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL,
  CONSTRAINT `journal_securite_ibfk_2` FOREIGN KEY (`id_candidature`) REFERENCES `candidature` (`id_candidature`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `litige` (
  `id_litige` int(11) NOT NULL AUTO_INCREMENT,
  `motif` enum('retard_livraison','travail_non_conforme','travail_non_livre','paiement_non_libere','autre') NOT NULL,
  `description` text NOT NULL,
  `statut` enum('ouvert','en_faveur_etudiant','en_faveur_client') NOT NULL DEFAULT 'ouvert',
  `automatique` tinyint(1) NOT NULL DEFAULT 0,
  `decision` varchar(1000) DEFAULT NULL,
  `date_ouverture` datetime DEFAULT current_timestamp(),
  `date_decision` datetime DEFAULT NULL,
  `id_candidature` int(11) NOT NULL,
  `id_ouvert_par` int(11) DEFAULT NULL,
  `id_admin` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_litige`),
  UNIQUE KEY `id_candidature` (`id_candidature`),
  KEY `idx_litige_statut` (`statut`,`date_ouverture`),
  KEY `id_ouvert_par` (`id_ouvert_par`),
  KEY `id_admin` (`id_admin`),
  CONSTRAINT `litige_ibfk_1` FOREIGN KEY (`id_candidature`) REFERENCES `candidature` (`id_candidature`) ON DELETE CASCADE,
  CONSTRAINT `litige_ibfk_2` FOREIGN KEY (`id_ouvert_par`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL,
  CONSTRAINT `litige_ibfk_3` FOREIGN KEY (`id_admin`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `livrable` (
  `id_livrable` int(11) NOT NULL AUTO_INCREMENT,
  `description` varchar(1000) NOT NULL,
  `fichier` varchar(80) DEFAULT NULL,
  `nom_original` varchar(150) DEFAULT NULL,
  `date_depot` datetime DEFAULT current_timestamp(),
  `id_candidature` int(11) NOT NULL,
  PRIMARY KEY (`id_livrable`),
  UNIQUE KEY `id_candidature` (`id_candidature`),
  CONSTRAINT `livrable_ibfk_1` FOREIGN KEY (`id_candidature`) REFERENCES `candidature` (`id_candidature`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `livrable_commande` (
  `id_livrable` int(11) NOT NULL AUTO_INCREMENT,
  `id_commande` int(11) NOT NULL,
  `nom_fichier` varchar(100) NOT NULL,
  `description` varchar(1000) NOT NULL,
  `date_soumission` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_livrable`),
  UNIQUE KEY `uq_livrable_fichier` (`nom_fichier`),
  KEY `idx_livrable_commande_date` (`id_commande`,`date_soumission`),
  CONSTRAINT `fk_livrable_commande` FOREIGN KEY (`id_commande`) REFERENCES `commande` (`id_commande`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `message` (
  `id_message` int(11) NOT NULL AUTO_INCREMENT,
  `contenu` text NOT NULL,
  `lu` tinyint(1) NOT NULL DEFAULT 0,
  `date_envoi` datetime DEFAULT current_timestamp(),
  `id_candidature` int(11) NOT NULL,
  `id_expediteur` int(11) NOT NULL,
  PRIMARY KEY (`id_message`),
  KEY `idx_message_conv` (`id_candidature`,`id_message`),
  KEY `id_expediteur` (`id_expediteur`),
  CONSTRAINT `message_ibfk_1` FOREIGN KEY (`id_candidature`) REFERENCES `candidature` (`id_candidature`) ON DELETE CASCADE,
  CONSTRAINT `message_ibfk_2` FOREIGN KEY (`id_expediteur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `message_commande` (
  `id_message` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_commande` int(11) NOT NULL,
  `id_expediteur` int(11) NOT NULL,
  `id_destinataire` int(11) NOT NULL,
  `contenu` varchar(4000) NOT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_lecture` datetime DEFAULT NULL,
  PRIMARY KEY (`id_message`),
  KEY `idx_message_commande_date` (`id_commande`,`date_creation`),
  KEY `idx_message_destinataire_lecture` (`id_destinataire`,`date_lecture`),
  KEY `fk_message_commande_sender` (`id_expediteur`),
  CONSTRAINT `fk_message_commande_order` FOREIGN KEY (`id_commande`) REFERENCES `commande` (`id_commande`) ON DELETE CASCADE,
  CONSTRAINT `fk_message_commande_recipient` FOREIGN KEY (`id_destinataire`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE,
  CONSTRAINT `fk_message_commande_sender` FOREIGN KEY (`id_expediteur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `mission` (
  `id_mission` int(11) NOT NULL AUTO_INCREMENT,
  `titre` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `budget` decimal(10,2) NOT NULL,
  `delai_jours` int(11) NOT NULL,
  `ville` varchar(60) DEFAULT NULL,
  `statut` enum('ouverte','en_cours','terminee','annulee') NOT NULL DEFAULT 'ouverte',
  `date_publication` datetime DEFAULT current_timestamp(),
  `id_categorie` int(11) NOT NULL,
  `id_client` int(11) NOT NULL,
  `urgente` tinyint(1) NOT NULL DEFAULT 0,
  `type_mission` enum('standard','citoyenne') NOT NULL DEFAULT 'standard',
  `points` int(11) NOT NULL DEFAULT 0,
  `adresse` varchar(255) DEFAULT NULL,
  `latitude` decimal(9,6) DEFAULT NULL,
  `longitude` decimal(9,6) DEFAULT NULL,
  `formation_requise` varchar(120) DEFAULT NULL,
  `source_service_id` int(11) DEFAULT NULL,
  `service_order_key` char(64) DEFAULT NULL,
  PRIMARY KEY (`id_mission`),
  UNIQUE KEY `uq_mission_service_order_key` (`service_order_key`),
  KEY `id_categorie` (`id_categorie`),
  KEY `id_client` (`id_client`),
  KEY `idx_mission_service` (`source_service_id`),
  CONSTRAINT `fk_mission_service` FOREIGN KEY (`source_service_id`) REFERENCES `service_etudiant` (`id_service`) ON DELETE SET NULL,
  CONSTRAINT `mission_ibfk_1` FOREIGN KEY (`id_categorie`) REFERENCES `categorie` (`id_categorie`),
  CONSTRAINT `mission_ibfk_2` FOREIGN KEY (`id_client`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `notification` (
  `id_notification` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(30) NOT NULL DEFAULT 'info',
  `message` varchar(255) NOT NULL,
  `lien` varchar(255) DEFAULT NULL,
  `lu` tinyint(1) NOT NULL DEFAULT 0,
  `date_creation` datetime DEFAULT current_timestamp(),
  `id_utilisateur` int(11) NOT NULL,
  PRIMARY KEY (`id_notification`),
  KEY `idx_notification_user` (`id_utilisateur`,`lu`),
  CONSTRAINT `notification_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `notification_email_queue` (
  `id_email` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `email_destinataire` varchar(100) NOT NULL,
  `sujet` varchar(180) NOT NULL,
  `contenu` text NOT NULL,
  `statut` enum('en_attente','en_cours','envoye','echec') NOT NULL DEFAULT 'en_attente',
  `tentatives` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `prochaine_tentative` datetime NOT NULL DEFAULT current_timestamp(),
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_envoi` datetime DEFAULT NULL,
  `date_modification` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `derniere_erreur` varchar(120) DEFAULT NULL,
  PRIMARY KEY (`id_email`),
  KEY `idx_email_queue_pending` (`statut`,`prochaine_tentative`,`id_email`),
  KEY `idx_email_queue_retention` (`date_creation`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `offre_emploi` (
  `id_offre` int(11) NOT NULL AUTO_INCREMENT,
  `titre` varchar(120) NOT NULL,
  `type_offre` enum('stage','emploi') NOT NULL,
  `description` text DEFAULT NULL,
  `ville` varchar(60) DEFAULT NULL,
  `salaire` decimal(10,2) DEFAULT NULL,
  `accessible` tinyint(1) NOT NULL DEFAULT 0,
  `date_publication` date NOT NULL,
  `date_limite` date DEFAULT NULL,
  `id_entreprise` int(11) NOT NULL,
  PRIMARY KEY (`id_offre`),
  KEY `id_entreprise` (`id_entreprise`),
  CONSTRAINT `offre_emploi_ibfk_1` FOREIGN KEY (`id_entreprise`) REFERENCES `entreprise` (`id_entreprise`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `otp_paiement` (
  `id_otp` int(11) NOT NULL AUTO_INCREMENT,
  `code_hash` varchar(255) NOT NULL,
  `tentatives` tinyint(4) NOT NULL DEFAULT 0,
  `date_creation` datetime DEFAULT current_timestamp(),
  `date_expiration` datetime NOT NULL,
  `date_utilisation` datetime DEFAULT NULL,
  `invalide` tinyint(1) NOT NULL DEFAULT 0,
  `bloque_jusqua` datetime DEFAULT NULL,
  `id_utilisateur` int(11) NOT NULL,
  `id_candidature` int(11) NOT NULL,
  PRIMARY KEY (`id_otp`),
  KEY `idx_otp_utilisateur` (`id_utilisateur`,`date_creation`),
  KEY `idx_otp_candidature` (`id_candidature`,`id_otp`),
  CONSTRAINT `otp_paiement_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE,
  CONSTRAINT `otp_paiement_ibfk_2` FOREIGN KEY (`id_candidature`) REFERENCES `candidature` (`id_candidature`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `paiement` (
  `id_paiement` int(11) NOT NULL AUTO_INCREMENT,
  `montant` decimal(10,2) NOT NULL,
  `mode_paiement` enum('carte','virement','especes') NOT NULL,
  `statut` enum('bloque','libere','rembourse') NOT NULL DEFAULT 'bloque',
  `date_paiement` datetime DEFAULT current_timestamp(),
  `id_candidature` int(11) NOT NULL,
  `taux_commission` decimal(5,2) NOT NULL DEFAULT 0.00,
  `commission` decimal(10,2) NOT NULL DEFAULT 0.00,
  `frais_urgence` decimal(10,2) NOT NULL DEFAULT 0.00,
  `confirme_biometrie` tinyint(1) NOT NULL DEFAULT 0,
  `prix_etudiant` decimal(10,2) DEFAULT NULL,
  `montant_commission` decimal(10,2) DEFAULT NULL,
  `montant_net_etudiant` decimal(10,2) DEFAULT NULL,
  `reference_transaction` varchar(100) DEFAULT NULL,
  `mode_test` tinyint(1) NOT NULL DEFAULT 1,
  `id_prestataire` varchar(190) DEFAULT NULL,
  `cle_idempotence` char(64) DEFAULT NULL,
  `date_confirmation_fournisseur` datetime DEFAULT NULL,
  PRIMARY KEY (`id_paiement`),
  UNIQUE KEY `id_candidature` (`id_candidature`),
  UNIQUE KEY `uq_paiement_candidature` (`id_candidature`),
  UNIQUE KEY `uq_paiement_reference` (`reference_transaction`),
  UNIQUE KEY `uq_paiement_provider_id` (`id_prestataire`),
  UNIQUE KEY `uq_paiement_idempotency` (`cle_idempotence`),
  KEY `idx_paiement_confirmation` (`mode_test`,`date_confirmation_fournisseur`),
  CONSTRAINT `paiement_ibfk_1` FOREIGN KEY (`id_candidature`) REFERENCES `candidature` (`id_candidature`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `parametre` (
  `cle` varchar(50) NOT NULL,
  `valeur` varchar(255) NOT NULL,
  PRIMARY KEY (`cle`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `parametre_commission` (
  `id_parametre` int(11) NOT NULL AUTO_INCREMENT,
  `id_categorie` int(11) DEFAULT NULL,
  `taux` decimal(5,2) NOT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `date_modification` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_parametre`),
  UNIQUE KEY `uq_commission_categorie` (`id_categorie`),
  CONSTRAINT `fk_commission_categorie` FOREIGN KEY (`id_categorie`) REFERENCES `categorie` (`id_categorie`) ON DELETE CASCADE,
  CONSTRAINT `chk_commission_taux` CHECK (`taux` >= 0 and `taux` <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `pass_etudiant` (
  `id_etudiant` int(11) NOT NULL,
  `code` char(22) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `date_code` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_etudiant`),
  UNIQUE KEY `uq_pass_code` (`code`),
  CONSTRAINT `fk_pass_etudiant` FOREIGN KEY (`id_etudiant`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `realisation` (
  `id_realisation` int(11) NOT NULL AUTO_INCREMENT,
  `titre` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `lien` varchar(255) DEFAULT NULL,
  `date_realisation` date DEFAULT NULL,
  `id_competence` int(11) NOT NULL,
  `id_etudiant` int(11) NOT NULL,
  `image` varchar(80) DEFAULT NULL,
  `visible_accueil` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_realisation`),
  KEY `id_competence` (`id_competence`),
  KEY `id_etudiant` (`id_etudiant`),
  CONSTRAINT `realisation_ibfk_1` FOREIGN KEY (`id_competence`) REFERENCES `competence` (`id_competence`),
  CONSTRAINT `realisation_ibfk_2` FOREIGN KEY (`id_etudiant`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `reclamation` (
  `id_reclamation` int(11) NOT NULL AUTO_INCREMENT,
  `sujet` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `type_probleme` enum('compte','portfolio','mission','recrutement','paiement','formation','autre') NOT NULL DEFAULT 'autre',
  `id_element` int(11) DEFAULT NULL,
  `libelle_element` varchar(150) DEFAULT NULL,
  `statut` enum('en_attente','en_cours','resolue','rejetee') NOT NULL DEFAULT 'en_attente',
  `reponse` text DEFAULT NULL,
  `date_reclamation` datetime DEFAULT current_timestamp(),
  `date_traitement` datetime DEFAULT NULL,
  `id_utilisateur` int(11) NOT NULL,
  `id_admin` int(11) DEFAULT NULL,
  `automatique` tinyint(1) NOT NULL DEFAULT 0,
  `regle_auto` varchar(30) DEFAULT NULL,
  `id_candidature` int(11) DEFAULT NULL,
  `piece_jointe` varchar(80) DEFAULT NULL,
  `nom_piece_jointe` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id_reclamation`),
  UNIQUE KEY `uq_reclamation_auto` (`id_candidature`,`regle_auto`),
  KEY `id_utilisateur` (`id_utilisateur`),
  KEY `id_admin` (`id_admin`),
  CONSTRAINT `reclamation_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE,
  CONSTRAINT `reclamation_ibfk_2` FOREIGN KEY (`id_admin`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `reclamation_automatique` (
  `id_reclamation_automatique` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_commande` int(11) NOT NULL,
  `id_reclamation` int(11) NOT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_reclamation_automatique`),
  UNIQUE KEY `uq_retard_commande` (`id_commande`),
  UNIQUE KEY `uq_retard_reclamation` (`id_reclamation`),
  CONSTRAINT `fk_retard_commande` FOREIGN KEY (`id_commande`) REFERENCES `commande` (`id_commande`) ON DELETE CASCADE,
  CONSTRAINT `fk_retard_reclamation` FOREIGN KEY (`id_reclamation`) REFERENCES `reclamation` (`id_reclamation`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `regle_score_candidat` (
  `code_critere` varchar(40) NOT NULL,
  `libelle` varchar(100) NOT NULL,
  `poids` decimal(5,2) NOT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`code_critere`),
  CONSTRAINT `chk_score_poids` CHECK (`poids` >= 0 and `poids` <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `reinitialisation_mot_de_passe` (
  `id_reinitialisation` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_utilisateur` int(11) NOT NULL,
  `jeton_hash` char(64) NOT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_expiration` datetime NOT NULL,
  `date_utilisation` datetime DEFAULT NULL,
  PRIMARY KEY (`id_reinitialisation`),
  UNIQUE KEY `uq_reinitialisation_jeton` (`jeton_hash`),
  KEY `idx_reinitialisation_user` (`id_utilisateur`,`date_creation`),
  CONSTRAINT `fk_reinitialisation_user` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `remboursement` (
  `id_remboursement` int(11) NOT NULL AUTO_INCREMENT,
  `id_paiement` int(11) NOT NULL,
  `id_client` int(11) NOT NULL,
  `motif` enum('service_non_livre','service_non_conforme','mission_annulee','paiement_duplique','autre') NOT NULL,
  `explication` text NOT NULL,
  `justificatif` varchar(100) DEFAULT NULL,
  `statut` enum('demande','accepte','refuse') NOT NULL DEFAULT 'demande',
  `justification_admin` varchar(1000) DEFAULT NULL,
  `reference_remboursement_prestataire` varchar(150) DEFAULT NULL,
  `date_demande` datetime NOT NULL DEFAULT current_timestamp(),
  `date_traitement` datetime DEFAULT NULL,
  `reponse_admin` varchar(1000) DEFAULT NULL,
  `id_admin` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_remboursement`),
  UNIQUE KEY `uq_remboursement_paiement` (`id_paiement`),
  UNIQUE KEY `uq_remboursement_reference` (`reference_remboursement_prestataire`),
  KEY `idx_remboursement_statut_date` (`statut`,`date_demande`),
  KEY `fk_remboursement_client` (`id_client`),
  KEY `fk_remboursement_admin` (`id_admin`),
  CONSTRAINT `fk_remboursement_admin` FOREIGN KEY (`id_admin`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL,
  CONSTRAINT `fk_remboursement_client` FOREIGN KEY (`id_client`) REFERENCES `utilisateur` (`id_utilisateur`),
  CONSTRAINT `fk_remboursement_paiement` FOREIGN KEY (`id_paiement`) REFERENCES `paiement` (`id_paiement`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `service_competence` (
  `id_service` int(11) NOT NULL,
  `id_competence` int(11) NOT NULL,
  PRIMARY KEY (`id_service`,`id_competence`),
  KEY `idx_service_skill_skill` (`id_competence`,`id_service`),
  CONSTRAINT `fk_service_skill_competence` FOREIGN KEY (`id_competence`) REFERENCES `competence` (`id_competence`),
  CONSTRAINT `fk_service_skill_service` FOREIGN KEY (`id_service`) REFERENCES `service_etudiant` (`id_service`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `service_etudiant` (
  `id_service` int(11) NOT NULL AUTO_INCREMENT,
  `id_etudiant` int(11) NOT NULL,
  `id_categorie` int(11) NOT NULL,
  `titre` varchar(120) NOT NULL,
  `description` text NOT NULL,
  `prix` decimal(10,2) NOT NULL,
  `delai_jours` smallint(5) unsigned NOT NULL,
  `statut` enum('brouillon','publie','suspendu') NOT NULL DEFAULT 'brouillon',
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_modification` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_service`),
  KEY `idx_service_catalogue` (`statut`,`id_categorie`,`date_creation`),
  KEY `idx_service_student` (`id_etudiant`,`statut`),
  KEY `fk_service_category` (`id_categorie`),
  CONSTRAINT `fk_service_category` FOREIGN KEY (`id_categorie`) REFERENCES `categorie` (`id_categorie`),
  CONSTRAINT `fk_service_student` FOREIGN KEY (`id_etudiant`) REFERENCES `utilisateur` (`id_utilisateur`),
  CONSTRAINT `chk_service_prix` CHECK (`prix` > 0),
  CONSTRAINT `chk_service_delai` CHECK (`delai_jours` between 1 and 365)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `tentative_connexion` (
  `id_tentative` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(100) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `date_tentative` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_tentative`),
  KEY `idx_tentative_email` (`email`,`date_tentative`),
  KEY `idx_tentative_ip` (`ip`,`date_tentative`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `utilisateur` (
  `id_utilisateur` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) NOT NULL,
  `prenom` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `role` enum('etudiant','client','recruteur','admin') NOT NULL,
  `statut` enum('en_attente','actif','suspendu') NOT NULL DEFAULT 'en_attente',
  `date_inscription` datetime DEFAULT current_timestamp(),
  `ville` varchar(60) DEFAULT NULL,
  `totp_secret` varchar(64) DEFAULT NULL,
  `totp_actif` tinyint(1) NOT NULL DEFAULT 0,
  `organisme` enum('aucun','demande','verifie','refuse') NOT NULL DEFAULT 'aucun',
  `nom_organisme` varchar(120) DEFAULT NULL,
  `niveau_etude` varchar(120) DEFAULT NULL,
  `disponibilite` enum('immediate','partielle','indisponible') DEFAULT NULL,
  `email_verifie` tinyint(1) NOT NULL DEFAULT 0,
  `date_email_verifie` datetime DEFAULT NULL,
  `type_client` enum('particulier','entreprise') DEFAULT NULL,
  `nom_entreprise` varchar(150) DEFAULT NULL,
  `identifiant_fiscal` varchar(80) DEFAULT NULL,
  `photo` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`id_utilisateur`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `verification_email` (
  `id_verification` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_utilisateur` int(11) NOT NULL,
  `jeton_hash` char(64) NOT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_expiration` datetime NOT NULL,
  `date_utilisation` datetime DEFAULT NULL,
  PRIMARY KEY (`id_verification`),
  UNIQUE KEY `uq_verification_email_hash` (`jeton_hash`),
  KEY `idx_verification_email_user` (`id_utilisateur`,`date_creation`),
  CONSTRAINT `fk_verification_email_user` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `verification_etudiant` (
  `id_verification` int(11) NOT NULL AUTO_INCREMENT,
  `fichier` varchar(255) NOT NULL,
  `texte_ocr` text DEFAULT NULL,
  `score` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `details` varchar(255) DEFAULT NULL,
  `statut` enum('en_attente','verifiee','refusee') NOT NULL DEFAULT 'en_attente',
  `validation_auto` tinyint(1) NOT NULL DEFAULT 0,
  `motif_refus` varchar(255) DEFAULT NULL,
  `date_envoi` datetime DEFAULT current_timestamp(),
  `date_traitement` datetime DEFAULT NULL,
  `id_etudiant` int(11) NOT NULL,
  `id_admin` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_verification`),
  UNIQUE KEY `id_etudiant` (`id_etudiant`),
  KEY `id_admin` (`id_admin`),
  CONSTRAINT `verification_etudiant_ibfk_1` FOREIGN KEY (`id_etudiant`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE,
  CONSTRAINT `verification_etudiant_ibfk_2` FOREIGN KEY (`id_admin`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `verification_otp_paiement` (
  `id_otp` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_utilisateur` int(11) NOT NULL,
  `id_candidature` int(11) NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_expiration` datetime NOT NULL,
  `echecs_consecutifs` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `bloque_jusqua` datetime DEFAULT NULL,
  `date_utilisation` datetime DEFAULT NULL,
  `date_envoi` datetime NOT NULL DEFAULT current_timestamp(),
  `mode_paiement` varchar(20) DEFAULT NULL,
  `prix_etudiant` decimal(10,2) DEFAULT NULL,
  `taux_commission` decimal(5,2) DEFAULT NULL,
  `montant_commission` decimal(10,2) DEFAULT NULL,
  `montant_final` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id_otp`),
  KEY `idx_otp_user_time` (`id_utilisateur`,`date_creation`),
  KEY `idx_otp_candidature` (`id_candidature`,`date_creation`),
  CONSTRAINT `fk_otp_candidature` FOREIGN KEY (`id_candidature`) REFERENCES `candidature` (`id_candidature`) ON DELETE CASCADE,
  CONSTRAINT `fk_otp_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `visage` (
  `id_utilisateur` int(11) NOT NULL,
  `descripteur` text NOT NULL,
  `date_creation` datetime DEFAULT current_timestamp(),
  `derniere_utilisation` datetime DEFAULT NULL,
  PRIMARY KEY (`id_utilisateur`),
  CONSTRAINT `visage_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




INSERT INTO `categorie` (`id_categorie`, `nom`, `description`) VALUES (1,'Design','Logos, affiches, visuels'),
(2,'Développement web','Création et modification de sites'),
(3,'Réseaux sociaux','Pages Facebook et Instagram'),
(4,'Traduction','Documents et contenus');

INSERT INTO `competence` (`id_competence`, `nom`, `description`) VALUES (1,'Design graphique','Logos, affiches, identité visuelle'),
(2,'Développement web','Sites vitrines, HTML, CSS, PHP'),
(3,'Réseaux sociaux','Création et animation de pages'),
(4,'Traduction','Arabe, français, anglais');

INSERT INTO `categorie_competence` (`id_categorie`, `id_competence`) VALUES (1,1),
(2,2),
(3,3),
(4,4);

INSERT INTO `categorie_formation` (`id_categorie_formation`, `nom`, `description`) VALUES (1,'Design','Outils et bases du design graphique UX photoshop'),
(2,'Développement web','HTML, CSS, JavaScript, PHP'),
(3,'Marketing digital','Réseaux sociaux et communication'),
(4,'Langues','Anglais et français professionnels'),
(5,'Bureautique',NULL);

INSERT INTO `regle_score_candidat` (`code_critere`, `libelle`, `poids`, `actif`) VALUES ('compatibilite','Correspondance avec le texte de mission',15.00,1),
('competences','Compétences liées à la catégorie',15.00,1),
('disponibilite','Disponibilité déclarée',10.00,1),
('evaluations','Notes de commandes évaluées',15.00,1),
('experience_portfolio','Expérience visible dans le portfolio',10.00,1),
('formation','Formation requise par la mission',10.00,1),
('portfolio','Nombre et richesse des réalisations',10.00,1),
('prix','Prix proposé par rapport au budget',15.00,1);




INSERT INTO `formation` (`id_formation`, `titre`, `description`, `niveau`, `duree_heures`, `mode`, `prix`, `date_debut`, `date_creation`, `id_categorie_formation`) VALUES (1,'Initiation à Canva et Figma','Créer ses premiers visuels et maquettes','debutant',12,'en_ligne',0.00,'2026-12-01','2026-11-18 00:18:08',1),
(2,'PHP et MySQL pour débutants','Construire un site dynamique pas à pas','debutant',30,'hybride',60.00,'2026-12-05','2026-11-18 00:18:08',2),
(3,'JavaScript moderne','DOM, événements et requêtes fetch','intermediaire',24,'en_ligne',45.00,'2027-01-10','2026-11-18 00:18:08',2),
(4,'Gérer la page Facebook d\'un commerce','Calendrier éditorial et publicités','debutant',8,'presentiel',30.00,'2026-12-12','2026-11-18 00:18:08',3),
(5,'Anglais professionnel','Emails, entretiens et présentations','intermediaire',20,'en_ligne',40.00,'2027-01-15','2026-11-18 00:18:08',4),
(6,'Formation Anglais',NULL,'intermediaire',6,'en_ligne',200.00,'2026-12-08','2026-11-23 22:28:22',4);


SET FOREIGN_KEY_CHECKS = 1;
