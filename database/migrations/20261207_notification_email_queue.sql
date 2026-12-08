USE mahara;
CREATE TABLE IF NOT EXISTS notification_email_queue (
    id_email BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_notification BIGINT UNSIGNED NOT NULL,
    email_destinataire VARCHAR(100) NOT NULL,
    sujet VARCHAR(180) NOT NULL,
    contenu TEXT NOT NULL,
    statut ENUM('en_attente','en_cours','envoye','echec') NOT NULL DEFAULT 'en_attente',
    tentatives TINYINT UNSIGNED NOT NULL DEFAULT 0,
    prochaine_tentative DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_envoi DATETIME NULL,
    date_modification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    derniere_erreur VARCHAR(120) NULL,
    UNIQUE KEY uq_notification_email (id_notification),
    KEY idx_email_queue_pending (statut,prochaine_tentative,id_email),
    KEY idx_email_queue_retention (date_creation),
    CONSTRAINT fk_notification_email_notification FOREIGN KEY (id_notification)
        REFERENCES notification(id_notification) ON DELETE CASCADE
) ENGINE=InnoDB;
