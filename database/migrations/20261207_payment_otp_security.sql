-- OTP and optional, consent-based security evidence. Additive migration.
USE mahara;

ALTER TABLE utilisateur
    ADD COLUMN IF NOT EXISTS email_verifie TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS date_email_verifie DATETIME NULL;

CREATE TABLE IF NOT EXISTS verification_otp_paiement (
    id_otp BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur INT NOT NULL,
    id_candidature INT NOT NULL,
    code_hash VARCHAR(255) NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_expiration DATETIME NOT NULL,
    echecs_consecutifs TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloque_jusqua DATETIME NULL,
    date_utilisation DATETIME NULL,
    date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_otp_user_time (id_utilisateur, date_creation),
    KEY idx_otp_candidature (id_candidature, date_creation),
    CONSTRAINT fk_otp_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    CONSTRAINT fk_otp_candidature FOREIGN KEY (id_candidature) REFERENCES candidature(id_candidature) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS evenement_securite (
    id_evenement BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur INT NOT NULL,
    id_otp BIGINT UNSIGNED NULL,
    categorie VARCHAR(50) NOT NULL,
    echecs_otp TINYINT UNSIGNED NOT NULL DEFAULT 0,
    detail VARCHAR(500) NOT NULL,
    image_path VARCHAR(255) NULL,
    consentement_image TINYINT(1) NOT NULL DEFAULT 0,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_retention_fin DATETIME NOT NULL,
    KEY idx_securite_date (date_creation),
    KEY idx_securite_user (id_utilisateur, date_creation),
    CONSTRAINT fk_securite_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE RESTRICT,
    CONSTRAINT fk_securite_otp FOREIGN KEY (id_otp) REFERENCES verification_otp_paiement(id_otp) ON DELETE SET NULL
) ENGINE=InnoDB;
