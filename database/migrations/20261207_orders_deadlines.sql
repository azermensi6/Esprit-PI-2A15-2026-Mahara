-- Commandes et suivi de délais. Aucun historique de mission existant n'est converti en commande.
-- Les échéances des commandes créées après migration sont calculées depuis l'acceptation.
USE mahara;

CREATE TABLE IF NOT EXISTS commande (
    id_commande INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_candidature INT NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_limite DATETIME NOT NULL,
    date_livraison DATETIME NULL,
    statut ENUM(
        'attente_paiement','paiement_confirme','fonds_reserves','livraison_attente',
        'validation_client','fonds_liberes','litige','remboursement'
    ) NOT NULL DEFAULT 'attente_paiement',
    rappel_echeance_envoye TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY uq_commande_candidature (id_candidature),
    KEY idx_commande_delai (statut, date_limite, date_livraison),
    CONSTRAINT fk_commande_candidature FOREIGN KEY (id_candidature)
        REFERENCES candidature(id_candidature) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reclamation_automatique (
    id_reclamation_automatique BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_commande INT NOT NULL,
    id_reclamation INT NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_retard_commande (id_commande),
    UNIQUE KEY uq_retard_reclamation (id_reclamation),
    CONSTRAINT fk_retard_commande FOREIGN KEY (id_commande)
        REFERENCES commande(id_commande) ON DELETE CASCADE,
    CONSTRAINT fk_retard_reclamation FOREIGN KEY (id_reclamation)
        REFERENCES reclamation(id_reclamation) ON DELETE CASCADE
) ENGINE=InnoDB;
