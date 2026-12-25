-- =====================================================================
--  MAHARA · Métiers avancés (toutes les personnes)
--  À exécuter UNE FOIS sur une base « mahara » existante :
--    - soit depuis le back office : index.php?page=admin-migrations (bouton « Exécuter »)
--    - soit dans phpMyAdmin (base mahara, onglet SQL)
--  Le script peut être relancé sans danger : IF NOT EXISTS partout (MariaDB / XAMPP).
-- =====================================================================

-- ---------------------------------------------------------------------
--  COMMUN · Notifications en temps réel (cloche)
--  utilisateur 1 ---- N notification
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notification (
    id_notification INT AUTO_INCREMENT PRIMARY KEY,
    type            VARCHAR(30)  NOT NULL DEFAULT 'info',     -- mission, paiement, message, reclamation…
    message         VARCHAR(255) NOT NULL,
    lien            VARCHAR(255) NULL,                        -- lien interne (index.php?page=…)
    lu              TINYINT(1)   NOT NULL DEFAULT 0,
    date_creation   DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_utilisateur  INT NOT NULL,
    INDEX idx_notification_user (id_utilisateur, lu),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  COMMUN · Paramètres techniques (ex : dernière exécution des tâches automatiques)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS parametre (
    cle    VARCHAR(50)  PRIMARY KEY,
    valeur VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  UTILISATEUR · double authentification (TOTP), ville, statut « organisme »
-- ---------------------------------------------------------------------
ALTER TABLE utilisateur
    ADD COLUMN IF NOT EXISTS ville         VARCHAR(60)  NULL,                       -- sert au matching et à la distance
    ADD COLUMN IF NOT EXISTS totp_secret   VARCHAR(64)  NULL,                       -- clé Google Authenticator (base32)
    ADD COLUMN IF NOT EXISTS totp_actif    TINYINT(1)   NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS organisme     ENUM('aucun','demande','verifie','refuse') NOT NULL DEFAULT 'aucun',
    ADD COLUMN IF NOT EXISTS nom_organisme VARCHAR(120) NULL;                       -- municipalité ou association

-- Détecteur d'humain : tentatives de connexion échouées (limite anti force brute)
CREATE TABLE IF NOT EXISTS tentative_connexion (
    id_tentative   INT AUTO_INCREMENT PRIMARY KEY,
    email          VARCHAR(100) NOT NULL,
    ip             VARCHAR(45)  NOT NULL,
    date_tentative DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tentative_email (email, date_tentative),
    INDEX idx_tentative_ip (ip, date_tentative)
) ENGINE=InnoDB;
-- Base où la table existe déjà sans la colonne ip (ancien script parametres-securite.sql) : on l'ajoute
ALTER TABLE tentative_connexion
    ADD COLUMN IF NOT EXISTS ip VARCHAR(45) NOT NULL DEFAULT '' AFTER email,
    ADD INDEX IF NOT EXISTS idx_tentative_ip (ip, date_tentative);

-- Paiement par Face ID / empreinte : clés d'accès WebAuthn (seule la clé PUBLIQUE est stockée)
CREATE TABLE IF NOT EXISTS cle_acces (
    id_cle         INT AUTO_INCREMENT PRIMARY KEY,
    credential_id  VARCHAR(255) NOT NULL UNIQUE,                 -- identifiant de la clé (base64url)
    cle_publique   TEXT         NOT NULL,                        -- clé publique au format PEM
    compteur       INT UNSIGNED NOT NULL DEFAULT 0,              -- compteur de signatures (anti clonage)
    nom            VARCHAR(60)  NOT NULL DEFAULT 'Mon appareil',
    date_creation  DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_utilisateur INT NOT NULL,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  P2 · Missions urgentes et citoyennes, matching
-- ---------------------------------------------------------------------
ALTER TABLE mission
    ADD COLUMN IF NOT EXISTS urgente      TINYINT(1) NOT NULL DEFAULT 0,             -- délai de 3 jours au plus
    ADD COLUMN IF NOT EXISTS type_mission ENUM('standard','citoyenne') NOT NULL DEFAULT 'standard',
    ADD COLUMN IF NOT EXISTS points       INT NOT NULL DEFAULT 0;                    -- points gagnés (missions citoyennes)

-- Matching : quelles compétences du portfolio correspondent à quelle catégorie de mission
CREATE TABLE IF NOT EXISTS categorie_competence (
    id_categorie  INT NOT NULL,
    id_competence INT NOT NULL,
    PRIMARY KEY (id_categorie, id_competence),
    FOREIGN KEY (id_categorie)  REFERENCES categorie(id_categorie)   ON DELETE CASCADE,
    FOREIGN KEY (id_competence) REFERENCES competence(id_competence) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Correspondances de départ : noms identiques ou contenus l'un dans l'autre (« Design » ↔ « Design graphique »).
-- L'admin peut ensuite les ajuster depuis le back office (Catégories > compétences liées).
INSERT IGNORE INTO categorie_competence (id_categorie, id_competence)
SELECT c.id_categorie, k.id_competence
FROM categorie c JOIN competence k
  ON LOWER(k.nom) = LOWER(c.nom)
  OR LOWER(k.nom) LIKE CONCAT('%', LOWER(c.nom), '%')
  OR LOWER(c.nom) LIKE CONCAT('%', LOWER(k.nom), '%');

-- ---------------------------------------------------------------------
--  P4 · Candidatures : ville de l'étudiant, dates clés (réclamations automatiques)
-- ---------------------------------------------------------------------
ALTER TABLE candidature
    ADD COLUMN IF NOT EXISTS ville_etudiant   VARCHAR(60) NULL,                      -- ville indiquée en postulant (carte / distance)
    ADD COLUMN IF NOT EXISTS date_acceptation DATETIME NULL,                         -- début du délai de paiement
    ADD COLUMN IF NOT EXISTS date_livraison   DATETIME NULL;                         -- début du délai de confirmation

-- Paiement : marge de la plateforme, frais d'urgence, confirmation biométrique
ALTER TABLE paiement
    ADD COLUMN IF NOT EXISTS taux_commission    DECIMAL(5,2)  NOT NULL DEFAULT 0,    -- taux appliqué au moment du paiement (%)
    ADD COLUMN IF NOT EXISTS commission         DECIMAL(10,2) NOT NULL DEFAULT 0,    -- part de Mahara (TND)
    ADD COLUMN IF NOT EXISTS frais_urgence      DECIMAL(10,2) NOT NULL DEFAULT 0,    -- payés par le client si mission urgente
    ADD COLUMN IF NOT EXISTS confirme_biometrie TINYINT(1)    NOT NULL DEFAULT 0;    -- confirmé par Face ID / empreinte

-- Réclamations créées automatiquement (une seule par candidature et par règle)
ALTER TABLE reclamation
    ADD COLUMN IF NOT EXISTS automatique    TINYINT(1)  NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS regle_auto     VARCHAR(30) NULL,                        -- paiement_en_retard / livraison_non_confirmee
    ADD COLUMN IF NOT EXISTS id_candidature INT NULL;
ALTER TABLE reclamation ADD UNIQUE INDEX IF NOT EXISTS uq_reclamation_auto (id_candidature, regle_auto);

-- Messagerie intégrée client ↔ étudiant (une conversation par candidature)
CREATE TABLE IF NOT EXISTS message (
    id_message     INT AUTO_INCREMENT PRIMARY KEY,
    contenu        TEXT NOT NULL,
    lu             TINYINT(1) NOT NULL DEFAULT 0,
    date_envoi     DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_candidature INT NOT NULL,
    id_expediteur  INT NOT NULL,
    INDEX idx_message_conv (id_candidature, id_message),
    FOREIGN KEY (id_candidature) REFERENCES candidature(id_candidature) ON DELETE CASCADE,
    FOREIGN KEY (id_expediteur)  REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Avis du client sur l'étudiant (note de confiance) : un seul avis par mission payée
CREATE TABLE IF NOT EXISTS avis (
    id_avis        INT AUTO_INCREMENT PRIMARY KEY,
    note           TINYINT UNSIGNED NOT NULL,                    -- 1 à 5 étoiles
    commentaire    VARCHAR(500) NULL,
    date_avis      DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_candidature INT NOT NULL UNIQUE,
    FOREIGN KEY (id_candidature) REFERENCES candidature(id_candidature) ON DELETE CASCADE,
    CONSTRAINT chk_avis_note CHECK (note BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  P5 · Formations : inscriptions, forum, certificats
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS inscription_formation (
    id_inscription   INT AUTO_INCREMENT PRIMARY KEY,
    statut           ENUM('en_cours','terminee') NOT NULL DEFAULT 'en_cours',
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_fin         DATETIME NULL,
    code_certificat  CHAR(12) NULL UNIQUE,                       -- code de vérification imprimé sur le certificat
    id_formation     INT NOT NULL,
    id_etudiant      INT NOT NULL,
    UNIQUE (id_formation, id_etudiant),
    FOREIGN KEY (id_formation) REFERENCES formation(id_formation) ON DELETE CASCADE,
    FOREIGN KEY (id_etudiant)  REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS forum_message (
    id_forum       INT AUTO_INCREMENT PRIMARY KEY,
    contenu        TEXT NOT NULL,
    date_envoi     DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_formation   INT NOT NULL,
    id_utilisateur INT NOT NULL,
    id_parent      INT NULL,                                     -- réponse à un message (NULL = nouveau sujet)
    INDEX idx_forum_formation (id_formation, id_forum),
    FOREIGN KEY (id_formation)   REFERENCES formation(id_formation) ON DELETE CASCADE,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    FOREIGN KEY (id_parent)      REFERENCES forum_message(id_forum) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  FACE ID PAR CAMÉRA (sans Windows Hello) : empreinte numérique du visage
--  On ne garde JAMAIS de photo : seulement un vecteur de 128 nombres calculé par face-api dans le navigateur.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS visage (
    id_utilisateur INT PRIMARY KEY,
    descripteur    TEXT NOT NULL,                                -- JSON : moyenne de plusieurs captures (128 nombres)
    date_creation  DATETIME DEFAULT CURRENT_TIMESTAMP,
    derniere_utilisation DATETIME NULL,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  GOOGLE MAPS : lieu exact d'une mission « sur place » (NULL = mission à distance)
-- ---------------------------------------------------------------------
ALTER TABLE mission
    ADD COLUMN IF NOT EXISTS adresse   VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS latitude  DECIMAL(9,6) NULL,
    ADD COLUMN IF NOT EXISTS longitude DECIMAL(9,6) NULL;
