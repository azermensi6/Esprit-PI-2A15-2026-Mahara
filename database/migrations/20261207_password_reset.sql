USE mahara;
CREATE TABLE IF NOT EXISTS reinitialisation_mot_de_passe (
    id_reinitialisation BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur INT NOT NULL,
    jeton_hash CHAR(64) NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_expiration DATETIME NOT NULL,
    date_utilisation DATETIME NULL,
    UNIQUE KEY uq_reinitialisation_jeton (jeton_hash),
    KEY idx_reinitialisation_user (id_utilisateur,date_creation),
    CONSTRAINT fk_reinitialisation_user FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;
