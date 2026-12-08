-- Protected deliverable uploads and explicit order delivery states.
USE mahara;

ALTER TABLE commande
    MODIFY COLUMN statut ENUM(
        'attente_paiement','paiement_test','paiement_confirme','fonds_reserves',
        'livraison_attente','validation_client','livraison_validee','fonds_liberes',
        'litige','remboursement'
    ) NOT NULL DEFAULT 'attente_paiement';

CREATE TABLE IF NOT EXISTS livrable (
    id_livrable INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_commande INT NOT NULL,
    nom_fichier VARCHAR(100) NOT NULL,
    description VARCHAR(1000) NOT NULL,
    date_soumission DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_livrable_fichier (nom_fichier),
    KEY idx_livrable_commande_date (id_commande, date_soumission),
    CONSTRAINT fk_livrable_commande FOREIGN KEY (id_commande)
        REFERENCES commande(id_commande) ON DELETE CASCADE
) ENGINE=InnoDB;
