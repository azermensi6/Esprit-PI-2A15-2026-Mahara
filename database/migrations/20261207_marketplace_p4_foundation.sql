-- Fondation Marketplace / P4. Additive only: no existing rows are deleted or rewritten.
-- Backup first: mysqldump --single-transaction mahara > database/backups/mahara.sql
USE mahara;

ALTER TABLE candidature
    MODIFY COLUMN statut ENUM('en_attente','acceptee','refusee','livree','annulee')
    NOT NULL DEFAULT 'en_attente';

CREATE TABLE IF NOT EXISTS parametre_commission (
    id_parametre INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_categorie INT NULL,
    taux DECIMAL(5,2) NOT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    date_modification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_commission_categorie FOREIGN KEY (id_categorie)
        REFERENCES categorie(id_categorie) ON DELETE CASCADE,
    UNIQUE KEY uq_commission_categorie (id_categorie),
    CONSTRAINT chk_commission_taux CHECK (taux >= 0 AND taux <= 100)
) ENGINE=InnoDB;

INSERT INTO parametre_commission (id_categorie, taux)
SELECT NULL, 20.00 WHERE NOT EXISTS (
    SELECT 1 FROM parametre_commission WHERE id_categorie IS NULL
);

CREATE TABLE IF NOT EXISTS historique_candidature (
    id_historique BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_candidature INT NOT NULL,
    ancien_statut VARCHAR(30) NULL,
    nouveau_statut VARCHAR(30) NOT NULL,
    date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_acteur INT NULL,
    raison VARCHAR(500) NULL,
    CONSTRAINT fk_historique_candidature FOREIGN KEY (id_candidature)
        REFERENCES candidature(id_candidature) ON DELETE CASCADE,
    CONSTRAINT fk_historique_acteur FOREIGN KEY (id_acteur)
        REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL,
    KEY idx_historique_candidature_date (id_candidature, date_action)
) ENGINE=InnoDB;

ALTER TABLE paiement
    ADD COLUMN IF NOT EXISTS prix_etudiant DECIMAL(10,2) NULL,
    ADD COLUMN IF NOT EXISTS taux_commission DECIMAL(5,2) NULL,
    ADD COLUMN IF NOT EXISTS montant_commission DECIMAL(10,2) NULL,
    ADD COLUMN IF NOT EXISTS montant_net_etudiant DECIMAL(10,2) NULL,
    ADD COLUMN IF NOT EXISTS reference_transaction VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS mode_test TINYINT(1) NOT NULL DEFAULT 1,
    ADD UNIQUE KEY IF NOT EXISTS uq_paiement_reference (reference_transaction);

