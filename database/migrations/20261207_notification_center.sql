-- Notifications personnelles, additives et indexées pour le centre de notification.
-- Sauvegarder la base avant exécution; ce script ne supprime aucune donnée existante.
USE mahara;

CREATE TABLE IF NOT EXISTS notification (
    id_notification BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_destinataire INT NOT NULL,
    id_acteur INT NULL,
    categorie VARCHAR(40) NOT NULL,
    titre VARCHAR(160) NOT NULL,
    message VARCHAR(500) NOT NULL,
    page_cible VARCHAR(80) NULL,
    id_cible BIGINT UNSIGNED NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_lecture DATETIME NULL,
    CONSTRAINT fk_notification_destinataire FOREIGN KEY (id_destinataire)
        REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    CONSTRAINT fk_notification_acteur FOREIGN KEY (id_acteur)
        REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL,
    KEY idx_notification_inbox (id_destinataire, date_lecture, date_creation),
    KEY idx_notification_cible (page_cible, id_cible)
) ENGINE=InnoDB;
