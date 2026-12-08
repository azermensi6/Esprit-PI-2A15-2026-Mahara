USE mahara;
CREATE TABLE IF NOT EXISTS echec_connexion (
    id_echec BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    empreinte_email CHAR(64) NOT NULL,
    empreinte_source CHAR(64) NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_echec_email_date (empreinte_email,date_creation),
    KEY idx_echec_source_date (empreinte_source,date_creation),
    KEY idx_echec_date (date_creation)
) ENGINE=InnoDB;
