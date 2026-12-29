-- =====================================================================
--  MAHARA · P4 Candidatures et paiements : métiers avancés (paiement sécurisé)
--  À exécuter UNE FOIS, APRÈS p4-candidatures-paiements.sql :
--    - soit depuis le back office : index.php?page=admin-migrations (bouton « Exécuter »)
--    - soit dans phpMyAdmin (base mahara, onglet SQL)
--  Le script peut être relancé sans danger : IF NOT EXISTS partout, aucune donnée supprimée.
--
--  1. otp_paiement        : code à 6 chiffres envoyé par email avant chaque paiement
--  2. journal_securite    : événements de sécurité (codes envoyés, erreurs, blocages, doublons)
--  3. paiement            : clé d'idempotence (un même formulaire envoyé deux fois = un seul paiement)
--  4. candidature         : date limite de livraison + rappel 24 h avant
--  5. litige              : désaccord client ↔ étudiant sur un paiement bloqué (séquestre), tranché par l'admin
-- =====================================================================

-- ---------------------------------------------------------------------
--  1. OTP de paiement : le code n'est JAMAIS stocké en clair (password_hash)
--  utilisateur 1 ---- N otp_paiement N ---- 1 candidature
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS otp_paiement (
    id_otp            INT AUTO_INCREMENT PRIMARY KEY,
    code_hash         VARCHAR(255) NOT NULL,                -- password_hash() du code à 6 chiffres
    tentatives        TINYINT NOT NULL DEFAULT 0,           -- codes faux saisis pour ce défi
    date_creation     DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_expiration   DATETIME NOT NULL,                    -- 5 minutes après l'envoi
    date_utilisation  DATETIME NULL,                        -- rempli quand le paiement est validé (un code ne sert qu'une fois)
    invalide          TINYINT(1) NOT NULL DEFAULT 0,        -- remplacé, expiré ou trop d'erreurs
    bloque_jusqua     DATETIME NULL,                        -- blocage temporaire après 2 erreurs
    id_utilisateur    INT NOT NULL,
    id_candidature    INT NOT NULL,
    INDEX idx_otp_utilisateur (id_utilisateur, date_creation),
    INDEX idx_otp_candidature (id_candidature, id_otp),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    FOREIGN KEY (id_candidature) REFERENCES candidature(id_candidature) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  2. Journal des événements de sécurité (consultable au back office)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS journal_securite (
    id_evenement    INT AUTO_INCREMENT PRIMARY KEY,
    type            VARCHAR(40)  NOT NULL,                  -- otp_envoye, otp_echec, otp_blocage, paiement_double…
    niveau          ENUM('info','alerte','critique') NOT NULL DEFAULT 'info',
    details         VARCHAR(500) NULL,                      -- jamais de code ni de mot de passe
    ip              VARCHAR(45)  NULL,
    date_evenement  DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_utilisateur  INT NULL,
    id_candidature  INT NULL,
    INDEX idx_journal_date (date_evenement),
    INDEX idx_journal_type (type, date_evenement),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL,
    FOREIGN KEY (id_candidature) REFERENCES candidature(id_candidature) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  3. Paiements en double : une candidature = un paiement (UNIQUE id_candidature, déjà dans mahara.sql)
--     + clé d'idempotence : le même formulaire renvoyé (double clic, F5, deux onglets) retrouve le paiement existant
-- ---------------------------------------------------------------------
ALTER TABLE paiement ADD COLUMN IF NOT EXISTS cle_idempotence CHAR(64) NULL;
ALTER TABLE paiement ADD UNIQUE INDEX IF NOT EXISTS uq_paiement_idempotency (cle_idempotence);

-- ---------------------------------------------------------------------
--  4. Retards de livraison : la date limite part du paiement (l'argent est en séquestre, le travail commence)
--     date_limite = date du paiement + délai de la mission (mission.delai_jours)
-- ---------------------------------------------------------------------
ALTER TABLE candidature
    ADD COLUMN IF NOT EXISTS date_limite     DATETIME   NULL,
    ADD COLUMN IF NOT EXISTS rappel_echeance TINYINT(1) NOT NULL DEFAULT 0;   -- rappel « 24 h avant » déjà envoyé

-- Missions déjà payées et pas encore livrées : on calcule leur date limite.
-- Jamais dans le passé : une mission payée avant cette mise à jour reçoit au moins 24 h de délai de grâce
-- (rappel d'abord, litige ensuite) au lieu d'un litige automatique immédiat que personne n'a vu venir.
UPDATE candidature c
JOIN mission  m ON m.id_mission = c.id_mission
JOIN paiement p ON p.id_candidature = c.id_candidature
SET c.date_limite = GREATEST(COALESCE(p.date_paiement, NOW()) + INTERVAL m.delai_jours DAY, NOW() + INTERVAL 1 DAY)
WHERE c.date_limite IS NULL AND c.statut = 'acceptee' AND p.statut = 'bloque';

-- ---------------------------------------------------------------------
--  5. Litige (séquestre) : le paiement reste bloqué tant que l'administrateur n'a pas tranché
--  candidature 1 ---- 0,1 litige
--     en_faveur_etudiant : paiement libéré à l'étudiant
--     en_faveur_client   : paiement remboursé au client, mission annulée
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS litige (
    id_litige       INT AUTO_INCREMENT PRIMARY KEY,
    motif           ENUM('retard_livraison','travail_non_conforme','travail_non_livre','paiement_non_libere','autre') NOT NULL,
    description     TEXT NOT NULL,
    statut          ENUM('ouvert','en_faveur_etudiant','en_faveur_client') NOT NULL DEFAULT 'ouvert',
    automatique     TINYINT(1) NOT NULL DEFAULT 0,          -- ouvert par Mahara (délai dépassé)
    decision        VARCHAR(1000) NULL,                     -- explication de l'admin (obligatoire pour trancher)
    date_ouverture  DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_decision   DATETIME NULL,
    id_candidature  INT NOT NULL UNIQUE,
    id_ouvert_par   INT NULL,                               -- client ou étudiant (NULL = automatique)
    id_admin        INT NULL,
    INDEX idx_litige_statut (statut, date_ouverture),
    FOREIGN KEY (id_candidature) REFERENCES candidature(id_candidature) ON DELETE CASCADE,
    FOREIGN KEY (id_ouvert_par)  REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL,
    FOREIGN KEY (id_admin)       REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  6. Compatibilité : table remboursement créée par une autre version du projet
--     (colonnes justification_admin, statut « examen » / « rembourse », sans id_admin ni reponse_admin).
--     Le back office « Remboursements » a besoin de reponse_admin et id_admin : on les ajoute sans rien supprimer.
--     Sur une base créée par p4-candidatures-paiements.sql, ces instructions ne changent rien.
-- ---------------------------------------------------------------------
ALTER TABLE remboursement
    ADD COLUMN IF NOT EXISTS reponse_admin VARCHAR(1000) NULL,
    ADD COLUMN IF NOT EXISTS id_admin      INT NULL;
ALTER TABLE remboursement ADD CONSTRAINT fk_remboursement_admin FOREIGN KEY IF NOT EXISTS (id_admin)
    REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL;

-- Ancienne réponse de l'admin (justification_admin) recopiée si cette colonne existe (SQL dynamique : pas d'erreur sinon)
SET @copie = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'remboursement' AND COLUMN_NAME = 'justification_admin') > 0,
    'UPDATE remboursement SET reponse_admin = justification_admin WHERE reponse_admin IS NULL AND justification_admin IS NOT NULL',
    'DO 0');
PREPARE copie_reponse FROM @copie;
EXECUTE copie_reponse;
DEALLOCATE PREPARE copie_reponse;

-- Motifs : on garde l'ancien « paiement_duplique » (anciennes demandes) en plus des motifs actuels
ALTER TABLE remboursement MODIFY motif ENUM('service_non_livre','service_non_conforme','mission_annulee','paiement_duplique','autre') NOT NULL;
-- Statuts : élargis le temps de convertir (examen = toujours en cours ; rembourse = accepté), puis ramenés aux 3 statuts du circuit
ALTER TABLE remboursement MODIFY statut ENUM('demande','examen','accepte','refuse','rembourse') NOT NULL DEFAULT 'demande';
UPDATE remboursement SET statut = 'demande' WHERE statut = 'examen';
UPDATE remboursement SET statut = 'accepte' WHERE statut = 'rembourse';
ALTER TABLE remboursement MODIFY statut ENUM('demande','accepte','refuse') NOT NULL DEFAULT 'demande';

-- ---------------------------------------------------------------------
--  7. Compatibilité : table livrable créée par une autre version du projet (liée à « commande », sans id_candidature).
--     Elle est renommée livrable_commande (rien n'est supprimé), puis la table du circuit actuel est créée.
--     Sur une base créée par p4-candidatures-paiements.sql, ces instructions ne changent rien.
-- ---------------------------------------------------------------------
SET @renomme = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                     AND TABLE_NAME = 'livrable' AND COLUMN_NAME = 'id_commande') > 0,
    'RENAME TABLE livrable TO livrable_commande',
    'DO 0');
PREPARE renomme_livrable FROM @renomme;
EXECUTE renomme_livrable;
DEALLOCATE PREPARE renomme_livrable;

CREATE TABLE IF NOT EXISTS livrable (
    id_livrable     INT AUTO_INCREMENT PRIMARY KEY,
    description     VARCHAR(1000) NOT NULL,
    fichier         VARCHAR(80)  NULL,
    nom_original    VARCHAR(150) NULL,
    date_depot      DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_candidature  INT NOT NULL UNIQUE,
    FOREIGN KEY (id_candidature) REFERENCES candidature(id_candidature) ON DELETE CASCADE
) ENGINE=InnoDB;
