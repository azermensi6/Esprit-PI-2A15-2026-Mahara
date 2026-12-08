-- Migration additive pour aligner une base Mahara existante sur les modules integres.
-- Compatible MariaDB 10.11.16. Les colonnes ajoutees restent NULL pour ne pas
-- attribuer de valeurs inventees aux entreprises et offres deja presentes.
-- Aucune ligne existante n'est inseree, mise a jour ou supprimee par ce script.

USE mahara;

ALTER TABLE entreprise
    ADD COLUMN IF NOT EXISTS logo VARCHAR(255) NULL AFTER site_web;

ALTER TABLE entreprise
    ADD COLUMN IF NOT EXISTS statut ENUM('en_attente','verifiee','refusee') NULL DEFAULT NULL AFTER logo;

ALTER TABLE offre_emploi
    ADD COLUMN IF NOT EXISTS `accessible` TINYINT(1) NULL DEFAULT NULL AFTER salaire;

CREATE TABLE IF NOT EXISTS categorie_formation (
    id_categorie_formation INT AUTO_INCREMENT PRIMARY KEY,
    nom                    VARCHAR(80) NOT NULL UNIQUE,
    description            VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS formation (
    id_formation           INT AUTO_INCREMENT PRIMARY KEY,
    titre                  VARCHAR(150) NOT NULL,
    description            TEXT,
    niveau                 ENUM('debutant','intermediaire','avance') NOT NULL DEFAULT 'debutant',
    duree_heures           INT NOT NULL,
    mode                   ENUM('en_ligne','presentiel','hybride') NOT NULL DEFAULT 'en_ligne',
    prix                   DECIMAL(10,2) NOT NULL DEFAULT 0,
    date_debut             DATE,
    date_creation          DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_categorie_formation INT NOT NULL,
    FOREIGN KEY (id_categorie_formation)
        REFERENCES categorie_formation(id_categorie_formation)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reclamation (
    id_reclamation   INT AUTO_INCREMENT PRIMARY KEY,
    sujet            VARCHAR(150) NOT NULL,
    description      TEXT NOT NULL,
    type_probleme    ENUM('compte','portfolio','mission','recrutement','paiement','formation','autre')
                     NOT NULL DEFAULT 'autre',
    statut           ENUM('en_attente','en_cours','resolue','rejetee') NOT NULL DEFAULT 'en_attente',
    reponse          TEXT,
    date_reclamation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_traitement  DATETIME,
    id_utilisateur   INT NOT NULL,
    id_admin         INT NULL,
    FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    FOREIGN KEY (id_admin)
        REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS verification_etudiant (
    id_verification  INT AUTO_INCREMENT PRIMARY KEY,
    fichier          VARCHAR(255) NOT NULL,
    texte_ocr        TEXT,
    score            TINYINT UNSIGNED NOT NULL DEFAULT 0,
    details          VARCHAR(255),
    statut           ENUM('en_attente','verifiee','refusee') NOT NULL DEFAULT 'en_attente',
    validation_auto  TINYINT(1) NOT NULL DEFAULT 0,
    motif_refus      VARCHAR(255),
    date_envoi       DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_traitement  DATETIME,
    id_etudiant      INT NOT NULL UNIQUE,
    id_admin         INT NULL,
    FOREIGN KEY (id_etudiant)
        REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    FOREIGN KEY (id_admin)
        REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB;
