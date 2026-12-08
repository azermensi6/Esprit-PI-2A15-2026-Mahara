-- Refund request and review workflow. Completion requires a provider reference.
USE mahara;

CREATE TABLE IF NOT EXISTS remboursement (
    id_remboursement INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_paiement INT NOT NULL,
    id_client INT NOT NULL,
    motif ENUM('service_non_livre','service_non_conforme','paiement_duplique','autre') NOT NULL,
    explication TEXT NOT NULL,
    justificatif VARCHAR(100) NULL,
    statut ENUM('demande','examen','accepte','refuse','rembourse') NOT NULL DEFAULT 'demande',
    justification_admin VARCHAR(1000) NULL,
    reference_remboursement_prestataire VARCHAR(150) NULL,
    date_demande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_traitement DATETIME NULL,
    UNIQUE KEY uq_remboursement_paiement (id_paiement),
    UNIQUE KEY uq_remboursement_reference (reference_remboursement_prestataire),
    KEY idx_remboursement_statut_date (statut, date_demande),
    CONSTRAINT fk_remboursement_paiement FOREIGN KEY (id_paiement)
        REFERENCES paiement(id_paiement) ON DELETE RESTRICT,
    CONSTRAINT fk_remboursement_client FOREIGN KEY (id_client)
        REFERENCES utilisateur(id_utilisateur) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS historique_remboursement (
    id_historique BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_remboursement INT NOT NULL,
    ancien_statut VARCHAR(20) NULL,
    nouveau_statut VARCHAR(20) NOT NULL,
    id_acteur INT NULL,
    raison VARCHAR(1000) NULL,
    date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_historique_remboursement (id_remboursement, date_action),
    CONSTRAINT fk_historique_remboursement FOREIGN KEY (id_remboursement)
        REFERENCES remboursement(id_remboursement) ON DELETE CASCADE,
    CONSTRAINT fk_historique_remboursement_acteur FOREIGN KEY (id_acteur)
        REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB;
