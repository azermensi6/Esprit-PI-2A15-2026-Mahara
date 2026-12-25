-- =====================================================================
--  MAHARA · P4 Candidatures et paiements : compléments
--  À exécuter UNE FOIS, APRÈS metiers-avances.sql :
--    - soit depuis le back office : index.php?page=admin-migrations (bouton « Exécuter »)
--    - soit dans phpMyAdmin (base mahara, onglet SQL)
--  Le script peut être relancé sans danger : IF NOT EXISTS partout, aucune donnée supprimée.
-- =====================================================================

-- ---------------------------------------------------------------------
--  CANDIDATURE · Historique : chaque changement de statut (qui, quand, pourquoi)
--  candidature 1 ---- N historique_candidature
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS historique_candidature (
    id_historique   INT AUTO_INCREMENT PRIMARY KEY,
    ancien_statut   VARCHAR(20)  NULL,                      -- NULL = création de la candidature
    nouveau_statut  VARCHAR(20)  NOT NULL,
    raison          VARCHAR(500) NULL,                      -- ex : motif du refus
    date_action     DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_candidature  INT NOT NULL,
    id_acteur       INT NULL,                               -- étudiant, client ou admin (NULL = automatique)
    INDEX idx_historique_candidature (id_candidature, id_historique),
    FOREIGN KEY (id_candidature) REFERENCES candidature(id_candidature) ON DELETE CASCADE,
    FOREIGN KEY (id_acteur)      REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Candidatures déjà présentes : premier événement = dépôt de la candidature
INSERT INTO historique_candidature (ancien_statut, nouveau_statut, raison, date_action, id_candidature, id_acteur)
SELECT NULL, 'en_attente', 'Candidature envoyée', c.date_candidature, c.id_candidature, c.id_etudiant
FROM candidature c
WHERE NOT EXISTS (SELECT 1 FROM historique_candidature h WHERE h.id_candidature = c.id_candidature);

-- Candidatures déjà traitées : leur statut actuel est repris comme deuxième événement
INSERT INTO historique_candidature (ancien_statut, nouveau_statut, raison, date_action, id_candidature, id_acteur)
SELECT 'en_attente', c.statut, 'Statut repris lors de la mise à jour de la base',
       COALESCE(c.date_livraison, c.date_acceptation, c.date_candidature), c.id_candidature, NULL
FROM candidature c
WHERE c.statut <> 'en_attente'
  AND (SELECT COUNT(*) FROM historique_candidature h WHERE h.id_candidature = c.id_candidature) = 1;

-- ---------------------------------------------------------------------
--  CANDIDATURE · Livrable : preuve de livraison déposée par l'étudiant
--  candidature 1 ---- 0,1 livrable (description obligatoire + fichier facultatif)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS livrable (
    id_livrable     INT AUTO_INCREMENT PRIMARY KEY,
    description     VARCHAR(1000) NOT NULL,                 -- ce qui a été livré, lien éventuel
    fichier         VARCHAR(80)  NULL,                      -- nom aléatoire dans uploads/livrables (NULL = pas de fichier)
    nom_original    VARCHAR(150) NULL,                      -- nom proposé au téléchargement
    date_depot      DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_candidature  INT NOT NULL UNIQUE,
    FOREIGN KEY (id_candidature) REFERENCES candidature(id_candidature) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  PAIEMENT · Référence unique, prix de l'étudiant et part nette figés au moment du paiement
-- ---------------------------------------------------------------------
ALTER TABLE paiement
    ADD COLUMN IF NOT EXISTS reference_transaction VARCHAR(30)   NULL,   -- ex : PAY-20261211-000012
    ADD COLUMN IF NOT EXISTS prix_etudiant         DECIMAL(10,2) NULL,   -- prix proposé par l'étudiant
    ADD COLUMN IF NOT EXISTS montant_net_etudiant  DECIMAL(10,2) NULL;   -- prix - commission Mahara
ALTER TABLE paiement ADD UNIQUE INDEX IF NOT EXISTS uq_paiement_reference (reference_transaction);

-- Paiements déjà présents : on calcule leur référence et leurs montants
UPDATE paiement
SET reference_transaction = CONCAT('PAY-', DATE_FORMAT(COALESCE(date_paiement, NOW()), '%Y%m%d'), '-', LPAD(id_paiement, 6, '0'))
WHERE reference_transaction IS NULL;

UPDATE paiement p
JOIN candidature c ON c.id_candidature = p.id_candidature
SET p.prix_etudiant = c.prix_propose,
    p.montant_net_etudiant = c.prix_propose - p.commission
WHERE p.prix_etudiant IS NULL AND c.prix_propose IS NOT NULL;

-- ---------------------------------------------------------------------
--  PAIEMENT · Historique : bloqué → libéré / remboursé (qui, quand, pourquoi)
--  paiement 1 ---- N historique_paiement
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS historique_paiement (
    id_historique   INT AUTO_INCREMENT PRIMARY KEY,
    ancien_statut   VARCHAR(20)  NULL,                      -- NULL = création du paiement
    nouveau_statut  VARCHAR(20)  NOT NULL,
    raison          VARCHAR(500) NULL,
    date_action     DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_paiement     INT NOT NULL,
    id_acteur       INT NULL,
    INDEX idx_historique_paiement (id_paiement, id_historique),
    FOREIGN KEY (id_paiement) REFERENCES paiement(id_paiement) ON DELETE CASCADE,
    FOREIGN KEY (id_acteur)   REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Paiements déjà présents : leur statut actuel devient le premier événement
INSERT INTO historique_paiement (ancien_statut, nouveau_statut, raison, date_action, id_paiement, id_acteur)
SELECT NULL, p.statut, 'Paiement existant lors de la mise à jour de la base', COALESCE(p.date_paiement, NOW()), p.id_paiement, NULL
FROM paiement p
WHERE NOT EXISTS (SELECT 1 FROM historique_paiement h WHERE h.id_paiement = p.id_paiement);

-- ---------------------------------------------------------------------
--  PAIEMENT · Remboursement : demande du client, décision motivée de l'administrateur
--  paiement 1 ---- 0,1 remboursement (une seule demande par paiement)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS remboursement (
    id_remboursement INT AUTO_INCREMENT PRIMARY KEY,
    motif            ENUM('service_non_livre','service_non_conforme','mission_annulee','autre') NOT NULL,
    explication      TEXT NOT NULL,
    statut           ENUM('demande','accepte','refuse') NOT NULL DEFAULT 'demande',
    reponse_admin    VARCHAR(1000) NULL,                    -- obligatoire pour accepter ou refuser
    date_demande     DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_traitement  DATETIME NULL,
    id_paiement      INT NOT NULL UNIQUE,
    id_client        INT NOT NULL,
    id_admin         INT NULL,
    INDEX idx_remboursement_statut (statut, date_demande),
    FOREIGN KEY (id_paiement) REFERENCES paiement(id_paiement) ON DELETE CASCADE,
    FOREIGN KEY (id_client)   REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    FOREIGN KEY (id_admin)    REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB;
