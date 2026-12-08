USE mahara;
CREATE TABLE IF NOT EXISTS message_commande (
    id_message BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_commande INT NOT NULL,
    id_expediteur INT NOT NULL,
    id_destinataire INT NOT NULL,
    contenu VARCHAR(4000) NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_lecture DATETIME NULL,
    KEY idx_message_commande_date (id_commande,date_creation),
    KEY idx_message_destinataire_lecture (id_destinataire,date_lecture),
    CONSTRAINT fk_message_commande_order FOREIGN KEY (id_commande) REFERENCES commande(id_commande) ON DELETE CASCADE,
    CONSTRAINT fk_message_commande_sender FOREIGN KEY (id_expediteur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    CONSTRAINT fk_message_commande_recipient FOREIGN KEY (id_destinataire) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;
